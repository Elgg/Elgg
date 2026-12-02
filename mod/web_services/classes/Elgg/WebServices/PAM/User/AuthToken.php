<?php

namespace Elgg\WebServices\PAM\User;

/**
 * Check the user token for API user authentication
 * Used for the 'api:user' policy
 *
 * @internal
 * @since 4.3
 */
class AuthToken {
	
	use ValidateTokenTrait;
	
	/**
	 * This examines whether an authentication token is present in the GET/POST variables
	 * and returns true if it is present and is valid.
	 *
	 * The user also gets logged in.
	 *
	 * @return bool|null
	 */
	public function __invoke(): ?bool {
		if (!elgg_get_plugin_setting('auth_allow_user_token', 'web_services')) {
			return null;
		}
		
		$token = get_input('auth_token');
		if (empty($token)) {
			return null;
		}
		
		return $this->loginUserFromToken($token);
	}
}
