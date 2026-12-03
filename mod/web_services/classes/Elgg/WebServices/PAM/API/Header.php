<?php

namespace Elgg\WebServices\PAM\API;

use Elgg\Exceptions\Http\BadRequestException;
use Elgg\Exceptions\Http\UnauthorizedException;
use Elgg\Exceptions\HttpException;

/**
 * Validate an API call with API keys provided in the header
 * Used for the 'api' policy
 *
 * @internal
 * @since 7.2
 */
class Header {
	
	/**
	 * Confirm that the call includes a valid API key
	 *
	 * @return bool|null
	 * @throws HttpException
	 */
	public function __invoke(): ?bool {
		if (!elgg_get_plugin_setting('auth_allow_header', 'web_services')) {
			// this method is not allowed
			return null;
		}
		
		$headers = _elgg_services()->request->headers;
		
		// check that an API key is present
		$api_key = $headers->get('X-Elgg-apikey');
		if (!isset($api_key)) {
			return null;
		}
		
		// check that none of the other HMAC headers are set, because we assume that you want to do HMAC validation
		$hmac_header_keys = [
			'X-Elgg-hmac',
			'X-Elgg-hmac-algo',
			'X-Elgg-time',
			'X-Elgg-nonce',
		];
		
		foreach ($hmac_header_keys as $key) {
			$value = $headers->get($key);
			if (isset($value)) {
				return null;
			}
		}
		
		// now validate the key
		$api_key = (string) $api_key;
		if (elgg_is_empty($api_key)) {
			throw new BadRequestException(elgg_echo('APIException:MissingAPIKey'));
		}
		
		// check that it is active
		$api_user = _elgg_services()->apiUsersTable->getApiUser($api_key);
		if (!$api_user) {
			// key is not active or does not exist
			throw new UnauthorizedException(elgg_echo('APIException:BadAPIKey'));
		}
		
		return true;
	}
}
