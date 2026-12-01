<?php

namespace Elgg\Database;

use Elgg\IntegrationTestCase;

class ApiUsersTableIntegrationTest extends IntegrationTestCase {

	protected ?ApiUsersTable $service = null;
	
	protected ?\StdClass $api_user = null;
	
	public function up() {
		$this->service = _elgg_services()->apiUsersTable;
		
		$api_user = $this->service->createApiUser();
		$this->assertNotFalse($api_user);
		
		$this->api_user = $api_user;
	}
	
	public function down() {
		if (isset($this->api_user) && isset($this->service)) {
			$this->service->removeApiUser($this->api_user->api_key);
		}
	}
	
	public function testCreateApiUser() {
		$this->assertNotEmpty($this->api_user->api_key);
		$this->assertNotEmpty($this->api_user->secret);
		$this->assertNotEmpty($this->api_user->time_created);
	}
	
	public function testGetApiUser() {
		$this->assertEquals($this->api_user, $this->service->getApiUser($this->api_user->api_key));
	}
	
	public function testRemoveApiUser() {
		$this->assertNotEmpty($this->service->removeApiUser($this->api_user->api_key));
		$this->assertEmpty($this->service->getApiUser($this->api_user->api_key));
	}
	
	public function testDisableEnableApiUser() {
		// disable
		$this->assertTrue($this->service->disableAPIUser($this->api_user->api_key));
		$this->assertFalse($this->service->getApiUser($this->api_user->api_key));
		$this->assertNotEmpty($this->service->getApiUser($this->api_user->api_key, false));
		
		// (re)enable
		$this->assertTrue($this->service->enableAPIUser($this->api_user->api_key));
		$this->assertEquals($this->service->getApiUser($this->api_user->api_key), $this->api_user);
	}
}
