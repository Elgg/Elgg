<?php
/**
 * Handle muting notifications about an entity
 */

$entity_guid = (int) get_input('guid');
$user_guid = (int) get_input('user_guid', elgg_get_logged_in_user_guid());

$entity = get_entity($entity_guid);
if (!$entity instanceof \ElggEntity) {
	return elgg_error_response(elgg_echo('error:missing_data'));
}

$user = get_user($user_guid);
if (!$user instanceof \ElggUser || !$user->canEdit()) {
	return elgg_error_response(elgg_echo('actionunauthorized'));
}

$display_name = $entity->getDisplayName() ?: elgg_echo('item');

if (!$entity->muteNotifications($user->guid)) {
	return elgg_error_response(elgg_echo('entity:mute:fail', [$display_name]));
}

$message = '';
if (get_input('show_success', true)) {
	$message = elgg_echo_first([
		"entity:mute:{$entity->type}:{$entity->subtype}:success",
		"entity:mute:{$entity->type}:success",
		'entity:mute:success',
	], [$display_name]);
}

return elgg_ok_response('', $message, get_input('forward_url'));
