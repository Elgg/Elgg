<?php

namespace Elgg\WebServices\PAM\API;

use Elgg\Exceptions\Http\BadRequestException;
use Elgg\Exceptions\Http\UnauthorizedException;
use Elgg\Exceptions\HttpException;

/**
 * Validate an API call with API keys
 * Used for the 'api' policy
 *
 * @internal
 * @since 4.3
 */
class APIKey {
	
	/**
	 * Confirm that the call includes a valid API key
	 *
	 * @return bool|null
	 * @throws HttpException
	 */
	public function __invoke(): ?bool {
		if (!elgg_get_plugin_setting('auth_allow_key', 'web_services')) {
			// this method is not allowed
			return null;
		}
		
		// check that an API key is present
		$api_key = get_input('api_key');
		if (!isset($api_key)) {
			return null;
		}
		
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
		
		// can be used for keeping stats
		// plugin can also return false to fail this authentication method
		return elgg_trigger_deprecated_event_results('api_key', 'use', ['apikey' => $api_key], true, '', '7.2');
	}
}
