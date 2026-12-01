<?php
/**
 * Default entity restore action
 */

$guid = (int) get_input('guid');
$entity = elgg_call(ELGG_SHOW_DISABLED_ENTITIES | ELGG_SHOW_DELETED_ENTITIES, function() use ($guid) {
	return get_entity($guid);
});
if (!$entity instanceof \ElggEntity || !$entity->isDeleted()) {
	return elgg_error_response(elgg_echo('entity:restore:item_not_found'));
}

if (!$entity->canEdit()) {
	return elgg_error_response(elgg_echo('entity:restore:permission_denied'));
}

// determine what name to show on success
$display_name = $entity->getDisplayName() ?: elgg_echo('entity:restore:item');

if (!$entity->restore()) {
	return elgg_error_response(elgg_echo('entity:restore:fail', [$display_name]));
}

$message = '';
if (get_input('show_success', true)) {
	$message = elgg_echo_first([
		"entity:restore:{$entity->type}:{$entity->subtype}:success",
		"entity:restore:{$entity->type}:success",
		'entity:restore:success',
	], [$display_name]);
}

return elgg_ok_response('', $message);
