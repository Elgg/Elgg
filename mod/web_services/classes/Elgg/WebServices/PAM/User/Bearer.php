<?php

namespace Elgg\WebServices\PAM\User;

/**
 * Check the Authorization header for a user token
 * Used for the 'api:user' policy
 *
 * @internal
 * @since 7.2
 */
class Bearer {
	
	use ValidateTokenTrait;
	
	/**
	 * This examines whether an authentication token is present in the Authorization header
	 * and returns true if it is present and is valid.
	 *
	 * The user also gets logged in.
	 *
	 * @return bool|null
	 */
	public function __invoke(): ?bool {
		if (!elgg_get_plugin_setting('auth_allow_user_bearer', 'web_services')) {
			return null;
		}
		
		$request = _elgg_services()->request;
		
		$bearer = $request->headers->get('Authorization');
		if (empty($bearer) || !str_starts_with($bearer, 'Bearer ')) {
			return null;
		}
		
		$token = str_replace('Bearer ', '', $bearer);
		
		return $this->loginUserFromToken($token);
	}
}
