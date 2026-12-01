<?php
/**
 * Handle unsubscribing to an entity
 */

$entity_guid = (int) get_input('guid');
$user_guid = (int) get_input('user_guid', elgg_get_logged_in_user_guid());
$methods = (array) get_input('methods', []);
$all_subscriptions = (bool) get_input('all');
$type = get_input('type');
$subtype = get_input('subtype');
$action = get_input('action');

$entity = get_entity($entity_guid);
if (!$entity instanceof \ElggEntity) {
	return elgg_error_response(elgg_echo('error:missing_data'));
}

$user = get_user($user_guid);
if (!$user instanceof \ElggUser || !$user->canEdit()) {
	return elgg_error_response(elgg_echo('actionunauthorized'));
}

$display_name = $entity->getDisplayName() ?: elgg_echo('item');

if ($all_subscriptions) {
	if (!$entity->removeSubscriptions($user->guid)) {
		return elgg_error_response(elgg_echo('entity:unsubscribe:fail', [$display_name]));
	}
} else {
	if (!$entity->removeSubscription($user->guid, $methods, $type, $subtype, $action)) {
		return elgg_error_response(elgg_echo('entity:unsubscribe:fail', [$display_name]));
	}
}

$message = '';
if (get_input('show_success', true)) {
	$message = elgg_echo_first([
		"entity:unsubscribe:{$entity->type}:{$entity->subtype}:success",
		"entity:unsubscribe:{$entity->type}:success",
		'entity:unsubscribe:success',
	], [$display_name]);
}

return elgg_ok_response('', $message, get_input('forward_url'));
