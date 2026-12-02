<?php

namespace Elgg\WebServices\PAM\User;

use Elgg\Http\Request;
use Elgg\Plugins\IntegrationTestCase;
use Elgg\WebServices\RestServiceController;

class BearerIntegrationTest extends IntegrationTestCase {
	
	protected ?bool $plugin_setting = null;
	
	public function up() {
		$plugin = elgg_get_plugin_from_id('web_services');
		$this->plugin_setting = (bool) $plugin->getSetting('auth_allow_user_bearer');
		$plugin->setSetting('auth_allow_user_bearer', true);
	}
	
	public function down() {
		$plugin = elgg_get_plugin_from_id('web_services');
		$plugin->setSetting('auth_allow_user_bearer', $this->plugin_setting);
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
		
		$pam = new Bearer();
		
		$this->assertNull($pam());
		$this->assertFalse(elgg_is_logged_in());
	}
	
	public function testExpiredToken() {
		$user = $this->createUser();
		
		$token = _elgg_services()->usersApiSessionsTable->createToken($user->guid, -60);
		
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		$request->headers->set('Authorization', "Bearer {$token}");
		
		$this->createService($request);
		
		$pam = new Bearer();
		
		$this->assertNull($pam());
		$this->assertFalse(elgg_is_logged_in());
	}
	
	public function testInvalidHeader() {
		$user = $this->createUser();
		
		$token = _elgg_services()->usersApiSessionsTable->createToken($user->guid, -60);
		
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		$request->headers->set('Authorization', $token);
		
		$this->createService($request);
		
		$pam = new Bearer();
		
		$this->assertNull($pam());
		$this->assertFalse(elgg_is_logged_in());
	}
	
	public function testInvalidToken() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		$request->headers->set('Authorization', "Bearer dummy token");
		
		$this->createService($request);
		
		$pam = new Bearer();
		
		$this->assertNull($pam());
		$this->assertFalse(elgg_is_logged_in());
	}
	
	public function testBannedUserValidToken() {
		$user = $this->createUser([
			'banned' => true,
		]);
		
		$token = _elgg_services()->usersApiSessionsTable->createToken($user->guid);
		
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		$request->headers->set('Authorization', "Bearer {$token}");
		
		$this->createService($request);
		
		$pam = new Bearer();
		
		$this->assertFalse($pam());
		$this->assertFalse(elgg_is_logged_in());
	}
	
	public function testValidToken() {
		$user = $this->createUser();
		
		$token = _elgg_services()->usersApiSessionsTable->createToken($user->guid);
		
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		$request->headers->set('Authorization', "Bearer {$token}");
		
		$this->createService($request);
		
		$pam = new Bearer();
		
		$this->assertTrue($pam());
		$this->assertTrue(elgg_is_logged_in());
		$this->assertEquals($user->guid, elgg_get_logged_in_user_guid());
	}
	
	public function testValidTokenPluginSettingDisabled() {
		$user = $this->createUser();
		
		$token = _elgg_services()->usersApiSessionsTable->createToken($user->guid);
		
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		$request->headers->set('Authorization', "Bearer {$token}");
		
		$this->createService($request);
		
		$plugin = elgg_get_plugin_from_id('web_services');
		$plugin->setSetting('auth_allow_user_bearer', false);
		
		$pam = new Bearer();
		
		$this->assertNull($pam());
		$this->assertFalse(elgg_is_logged_in());
	}
}
