<?php

namespace Elgg\WebServices\PAM\API;

use Elgg\Exceptions\Http\BadRequestException;
use Elgg\Exceptions\Http\UnauthorizedException;
use Elgg\Http\Request;
use Elgg\Plugins\IntegrationTestCase;
use Elgg\WebServices\RestServiceController;

class APIKeyIntegrationTest extends IntegrationTestCase {
	
	protected ?bool $plugin_setting = null;
	
	protected ?\stdClass $key = null;
	
	public function up() {
		$plugin = elgg_get_plugin_from_id('web_services');
		$this->plugin_setting = (bool) $plugin->getSetting('auth_allow_key');
		$plugin->setSetting('auth_allow_key', true);
	}
	
	public function down() {
		$plugin = elgg_get_plugin_from_id('web_services');
		$plugin->setSetting('auth_allow_key', $this->plugin_setting);
		
		if (isset($this->key)) {
			_elgg_services()->apiUsersTable->removeApiUser($this->key->api_key);
		}
	}
	
	/**
	 * Create a testing service with the correct api call
	 *
	 * @param Request $request prepared request
	 *
	 * @return void
	 */
	protected function createService(Request $request): void {
		$app = self::createApplication([
			'isolate' => true,
			'request' => $request,
		]);
		
		// keep this inline with the route declaration in elgg-plugin.php
		$app->internal_services->routes->register('default:services:rest', [
			'path' => '/services/api/rest/{view}',
			'controller' => RestServiceController::class,
			'defaults' => [
				'view' => 'json',
			],
			'walled' => false,
		]);
	}
	
	public function testNoToken() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		
		$this->createService($request);
		
		$pam = new APIKey();
		
		$this->assertNull($pam());
		$this->assertFalse(elgg_is_logged_in());
	}
	
	public function testEmptyToken() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy', 'GET', [
			'api_key' => '',
		]);
		
		$this->createService($request);
		
		$pam = new APIKey();
		
		$this->expectException(BadRequestException::class);
		$pam();
	}
	
	public function testInvalidToken() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy', 'GET', [
			'api_key' => 'dummy token',
		]);
		
		$this->createService($request);
		
		$pam = new APIKey();
		
		$this->expectException(UnauthorizedException::class);
		$pam();
	}
	
	public function testDisabledToken() {
		$this->key = _elgg_services()->apiUsersTable->createApiUser();
		$this->assertNotFalse($this->key);
		
		_elgg_services()->apiUsersTable->disableAPIUser($this->key->api_key);
		
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy', 'GET', [
			'api_key' => $this->key->api_key,
		]);
		
		$this->createService($request);
		
		$pam = new APIKey();
		
		$this->expectException(UnauthorizedException::class);
		$pam();
	}
	
	public function testValidToken() {
		$this->key = _elgg_services()->apiUsersTable->createApiUser();
		$this->assertNotFalse($this->key);
		
		
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy', 'GET', [
			'api_key' => $this->key->api_key,
		]);
		
		$this->createService($request);
		
		$pam = new APIKey();
		
		$this->assertTrue($pam());
	}
	
	public function testValidTokenPluginSettingDisabled() {
		$this->key = _elgg_services()->apiUsersTable->createApiUser();
		$this->assertNotFalse($this->key);
		
		
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy', 'GET', [
			'api_key' => $this->key->api_key,
		]);
		
		$this->createService($request);
		
		$plugin = elgg_get_plugin_from_id('web_services');
		$plugin->setSetting('auth_allow_key', false);
		
		$pam = new APIKey();
		
		$this->assertNull($pam());
	}
}
