<?php

namespace Elgg\WebServices\PAM\API;

use Elgg\Exceptions\Http\BadRequestException;
use Elgg\Exceptions\Http\MethodNotAllowedException;
use Elgg\Exceptions\Http\UnauthorizedException;
use Elgg\Exceptions\SecurityException;
use Elgg\Http\Request;
use Elgg\Plugins\IntegrationTestCase;
use Elgg\Values;
use Elgg\WebServices\RestServiceController;
use PHPUnit\Framework\Attributes\DataProvider;

class HmacIntegrationTest extends IntegrationTestCase {
	
	protected ?bool $plugin_setting = null;
	
	protected ?\stdClass $key = null;
	
	public function up() {
		$plugin = elgg_get_plugin_from_id('web_services');
		$this->plugin_setting = (bool) $plugin->getSetting('auth_allow_hmac');
		$plugin->setSetting('auth_allow_hmac', true);
	}
	
	public function down() {
		$plugin = elgg_get_plugin_from_id('web_services');
		$plugin->setSetting('auth_allow_hmac', $this->plugin_setting);
		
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
	
	protected function setHmacHeader(Request $request): Request {
		$key = _elgg_services()->apiUsersTable->createApiUser();
		$this->assertNotFalse($key);
		
		$this->key = $key;
		
		// add headers
		$api_header = new \stdClass();
		$api_header->algo = 'sha256';
		$api_header->time = time();
		$api_header->nounce = md5(rand());
		$api_header->posthash = '';
		
		if ($request->getMethod() === 'POST') {
			$api_header->posthash_algo = 'sha256';
			$api_header->posthash = elgg_ws_calculate_posthash($request->getContent(), $api_header->posthash_algo);
			$request->server->set('HTTP_X_ELGG_POSTHASH', $api_header->posthash);
			$request->server->set('HTTP_X_ELGG_POSTHASH_ALGO', $api_header->posthash_algo);
		}
		
		$hmac = elgg_ws_calculate_hmac(
			$api_header->algo,
			$api_header->time,
			$api_header->nounce,
			$key->api_key,
			$key->secret,
			$request->server->get('QUERY_STRING', ''),
			$api_header->posthash
		);
		
		$request->server->set('HTTP_X_ELGG_APIKEY', $key->api_key);
		$request->server->set('HTTP_X_ELGG_HMAC', $hmac);
		$request->server->set('HTTP_X_ELGG_HMAC_ALGO', $api_header->algo);
		$request->server->set('HTTP_X_ELGG_TIME', $api_header->time);
		$request->server->set('HTTP_X_ELGG_NONCE', $api_header->nounce);
		
		return $request;
	}
	
	public function testNoHeaders() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		
		$this->createService($request);
		
		$pam = new Hmac();
		
		$this->assertNull($pam());
	}
	
	public function testInvalidMethod() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy', 'HEAD');
		
		$request = $this->setHmacHeader($request);
		
		$this->createService($request);
		
		$pam = new Hmac();
		
		$this->expectException(MethodNotAllowedException::class);
		$pam();
	}
	
	#[DataProvider('missingHeaderProvider')]
	public function testMissingHeader(string $missing_header) {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		
		$request = $this->setHmacHeader($request);
		$request->server->remove($missing_header);
		
		$this->createService($request);
		
		$pam = new Hmac();
		
		$this->assertNull($pam());
	}
	
	public static function missingHeaderProvider(): array {
		return [
			['HTTP_X_ELGG_APIKEY'],
			['HTTP_X_ELGG_HMAC'],
			['HTTP_X_ELGG_HMAC_ALGO'],
			['HTTP_X_ELGG_TIME'],
			['HTTP_X_ELGG_NONCE'],
		];
	}
	
	public function testEmptyAPIKey() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		
		$request = $this->setHmacHeader($request);
		$request->server->set('HTTP_X_ELGG_APIKEY', '');
		
		$this->createService($request);
		
		$pam = new Hmac();
		
		$this->expectException(BadRequestException::class);
		$this->expectExceptionMessage(elgg_echo('APIException:MissingAPIKey'));
		$pam();
	}
	
	public function testEmptyHMAC() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		
		$request = $this->setHmacHeader($request);
		$request->server->set('HTTP_X_ELGG_HMAC', '');
		
		$this->createService($request);
		
		$pam = new Hmac();
		
		$this->expectException(BadRequestException::class);
		$this->expectExceptionMessage(elgg_echo('APIException:MissingHmac'));
		$pam();
	}
	
	public function testEmptyHMACAlgorithm() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		
		$request = $this->setHmacHeader($request);
		$request->server->set('HTTP_X_ELGG_HMAC_ALGO', '');
		
		$this->createService($request);
		
		$pam = new Hmac();
		
		$this->expectException(BadRequestException::class);
		$this->expectExceptionMessage(elgg_echo('APIException:MissingHmacAlgo'));
		$pam();
	}
	
	public function testEmptyTime() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		
		$request = $this->setHmacHeader($request);
		$request->server->set('HTTP_X_ELGG_TIME', '');
		
		$this->createService($request);
		
		$pam = new Hmac();
		
		$this->expectException(BadRequestException::class);
		$this->expectExceptionMessage(elgg_echo('APIException:MissingTime'));
		$pam();
	}
	
	public function testTimeDriftDown() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		
		$request = $this->setHmacHeader($request);
		$request->server->set('HTTP_X_ELGG_TIME', Values::normalizeTimestamp('-26 hours'));
		
		$this->createService($request);
		
		$pam = new Hmac();
		
		$this->expectException(BadRequestException::class);
		$this->expectExceptionMessage(elgg_echo('APIException:TemporalDrift'));
		$pam();
	}
	
	public function testTimeDriftUp() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		
		$request = $this->setHmacHeader($request);
		$request->server->set('HTTP_X_ELGG_TIME', Values::normalizeTimestamp('+26 hours'));
		
		$this->createService($request);
		
		$pam = new Hmac();
		
		$this->expectException(BadRequestException::class);
		$this->expectExceptionMessage(elgg_echo('APIException:TemporalDrift'));
		$pam();
	}
	
	public function testEmptyNonce() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		
		$request = $this->setHmacHeader($request);
		$request->server->set('HTTP_X_ELGG_NONCE', '');
		
		$this->createService($request);
		
		$pam = new Hmac();
		
		$this->expectException(BadRequestException::class);
		$this->expectExceptionMessage(elgg_echo('APIException:MissingNonce'));
		$pam();
	}
	
	public function testEmptyPostHash() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy', 'POST', [
			'dummy' => 1,
		]);
		
		$request = $this->setHmacHeader($request);
		$request->server->remove('HTTP_X_ELGG_POSTHASH');
		
		$this->createService($request);
		
		$pam = new Hmac();
		
		$this->expectException(BadRequestException::class);
		$this->expectExceptionMessage(elgg_echo('APIException:MissingPOSTHash'));
		$pam();
	}
	
	public function testEmptyPostHashAlgorithm() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy', 'POST', [
			'dummy' => 1,
		]);
		
		$request = $this->setHmacHeader($request);
		$request->server->remove('HTTP_X_ELGG_POSTHASH_ALGO');
		
		$this->createService($request);
		
		$pam = new Hmac();
		
		$this->expectException(BadRequestException::class);
		$this->expectExceptionMessage(elgg_echo('APIException:MissingPOSTAlgo'));
		$pam();
	}
	
	public function testEmptyPostContentType() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy', 'POST', [
			'dummy' => 1,
		]);
		
		$request = $this->setHmacHeader($request);
		$request->server->remove('CONTENT_TYPE');
		
		$this->createService($request);
		
		$pam = new Hmac();
		
		$this->expectException(BadRequestException::class);
		$this->expectExceptionMessage(elgg_echo('APIException:MissingContentType'));
		$pam();
	}
	
	public function testInvalidApiKey() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		
		$request = $this->setHmacHeader($request);
		$request->server->set('HTTP_X_ELGG_APIKEY', 'dummy');
		
		$this->createService($request);
		
		$pam = new Hmac();
		
		$this->expectException(SecurityException::class);
		$this->expectExceptionMessage(elgg_echo('SecurityException:InvalidAPIKey'));
		$pam();
	}
	
	public function testInvalidHmac() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		
		$request = $this->setHmacHeader($request);
		$request->server->set('HTTP_X_ELGG_HMAC', 'dummy');
		
		$this->createService($request);
		
		$pam = new Hmac();
		
		$this->expectException(SecurityException::class);
		$this->expectExceptionMessageMatches('/^HMAC is invalid./');
		$pam();
	}
	
	public function testHmacReplay() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		
		$request = $this->setHmacHeader($request);
		
		$this->createService($request);
		
		$pam = new Hmac();
		
		$this->assertTrue($pam());
		
		$this->expectException(SecurityException::class);
		$this->expectExceptionMessage(elgg_echo('SecurityException:DupePacket'));
		$pam();
	}
	
	public function testValidHmacGET() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy', 'GET', [
			'dummy' => 1,
		]);
		
		$request = $this->setHmacHeader($request);
		
		$this->createService($request);
		
		$pam = new Hmac();
		
		$this->assertTrue($pam());
	}
	
	public function testManipulatedGETRequest() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy', 'GET', [
			'dummy' => 1,
		]);
		
		$request = $this->setHmacHeader($request);
		
		$query = $request->getQueryString();
		$request->server->set('QUERY_STRING', elgg_http_add_url_query_elements($query, [
			'dummy2' => 2,
		]));
		
		$this->createService($request);
		
		$pam = new Hmac();
		
		$this->expectException(SecurityException::class);
		$this->expectExceptionMessageMatches('/^HMAC is invalid./');
		$pam();
	}
	
	public function testValidHmacPOST() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy', 'POST', [
			'dummy' => 1,
		]);
		
		$request = $this->setHmacHeader($request);
		
		$this->createService($request);
		
		$pam = new Hmac();
		
		$this->assertTrue($pam());
	}
	
	public function testManipulatedPOSTRequest() {
		$this->markTestIncomplete("Don't know how to manipulate the POST data for the validation to fail");
	}
	
	public function testHmacDisabled() {
		$request = $this->prepareHttpRequest('/services/api/rest/json/dummy');
		
		$request = $this->setHmacHeader($request);
		
		$this->createService($request);
		
		$plugin = elgg_get_plugin_from_id('web_services');
		$plugin->setSetting('auth_allow_hmac', false);
		
		$pam = new Hmac();
		
		$this->assertNull($pam());
	}
}
