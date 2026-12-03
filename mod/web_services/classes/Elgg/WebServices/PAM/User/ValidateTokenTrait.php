<?php

namespace Elgg\WebServices\PAM\User;

/**
 * Validate a user API token and log the user in when valid
 *
 * @since 7.2
 * @internal
 */
trait ValidateTokenTrait {
	
	/**
	 * Login user from API user token
	 *
	 * @param string $token user API token
	 *
	 * @return bool|null
	 */
	protected function loginUserFromToken(string $token): ?bool {
		$user = $this->getUserFromToken($token);
		if (!$user instanceof \ElggUser) {
			return null;
		}
		
		// User is banned
		if ($user->isBanned()) {
			return false;
		}
		
		// elgg_login() throws on failure, which is handled by the Authentication service
		elgg_login($user);
		
		return true;
	}
	
	/**
	 * Get a user from an API user token
	 *
	 * @param string $token user API token
	 *
	 * @return \ElggUser|null
	 */
	protected function getUserFromToken(string $token): ?\ElggUser {
		$validated_userid = _elgg_services()->usersApiSessionsTable->validateToken($token);
		if (empty($validated_userid)) {
			return null;
		}
		
		return get_user($validated_userid);
	}
}
