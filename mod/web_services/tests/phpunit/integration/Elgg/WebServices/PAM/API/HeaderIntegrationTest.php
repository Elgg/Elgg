<?php

namespace Elgg\WebServices\PAM\API;

use Elgg\Exceptions\Http\BadRequestException;
use Elgg\Exceptions\Http\UnauthorizedException;
use Elgg\Http\Request;
use Elgg\Plugins\IntegrationTestCase;
use Elgg\WebServices\RestServiceController;
use PHPUnit\Framework\Attributes\DataProvider;

class HeaderIntegrationTest extends IntegrationTestCase {
	
	protected ?bool $plugin_setting = null;
	
	protected ?\stdClass $key = null;
	
	public function up() {
		$plugin = elgg_get_plugin_from_id('web_services');
		$this->plugin_setting = (bool) $plugin->getSetting('auth_allow_header');
		$plugin->setSetting('auth_allow_header', true);
	}
	
	public function down() {
		$plugin = elgg_get_plugin_from_id('web_services');
		$plugin->setSetting('auth_allow_header', $this->plugin_setting);
		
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
		
		$pam = new Header();
		
		$this->assertNull($pam());
	}
	
	public function testEmptyToken() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		$request->headers->set('X-Elgg-apikey', '');
		
		$this->createService($request);
		
		$pam = new Header();
		
		$this->expectException(BadRequestException::class);
		$pam();
	}
	
	public function testInvalidToken() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		$request->headers->set('X-Elgg-apikey', 'dummy');
		
		$this->createService($request);
		
		$pam = new Header();
		
		$this->expectException(UnauthorizedException::class);
		$pam();
	}
	
	public function testDisabledToken() {
		$this->key = _elgg_services()->apiUsersTable->createApiUser();
		$this->assertNotFalse($this->key);
		
		_elgg_services()->apiUsersTable->disableAPIUser($this->key->api_key);
		
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		$request->headers->set('X-Elgg-apikey', $this->key->api_key);
		
		$this->createService($request);
		
		$pam = new Header();
		
		$this->expectException(UnauthorizedException::class);
		$pam();
	}
	
	public function testValidToken() {
		$this->key = _elgg_services()->apiUsersTable->createApiUser();
		$this->assertNotFalse($this->key);
		
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		$request->headers->set('X-Elgg-apikey', $this->key->api_key);
		
		$this->createService($request);
		
		$pam = new Header();
		
		$this->assertTrue($pam());
	}
	
	#[DataProvider('hmacHeaderProvider')]
	public function testValidTokenAlsoOtherHMACHeader(string $hmac_header) {
		$this->key = _elgg_services()->apiUsersTable->createApiUser();
		$this->assertNotFalse($this->key);
		
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		$request->headers->set('X-Elgg-apikey', $this->key->api_key);
		$request->headers->set($hmac_header, 'dummy');
		
		$this->createService($request);
		
		$pam = new Header();
		
		$this->assertNull($pam());
	}
	
	public static function hmacHeaderProvider(): array {
		return [
			['X-Elgg-hmac'],
			['X-Elgg-hmac-algo'],
			['X-Elgg-time'],
			['X-Elgg-nonce'],
		];
	}
	
	public function testValidTokenPluginSettingDisabled() {
		$this->key = _elgg_services()->apiUsersTable->createApiUser();
		$this->assertNotFalse($this->key);
		
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		$request->headers->set('X-Elgg-apikey', $this->key->api_key);
		
		$this->createService($request);
		
		$plugin = elgg_get_plugin_from_id('web_services');
		$plugin->setSetting('auth_allow_header', false);
		
		$pam = new Header();
		
		$this->assertNull($pam());
	}
}
