<?php
/**
 * Short summary of the action that occurred
 *
 * @vars['item'] ElggRiverItem
 */

$item = elgg_extract('item', $vars);
if (!$item instanceof \ElggRiverItem) {
	return;
}

$subject = $item->getSubjectEntity();
if (!$subject instanceof \ElggEntity) {
	return;
}

$object = $item->getObjectEntity();
if (!$object instanceof \ElggEntity) {
	return;
}

$action = $item->action_type;
$type = $item->type;
$subtype = $item->subtype;

$output_elements = [];

// check summary translation keys
$keys = [
	"river:{$type}:{$subtype}:{$action}",
	"river:{$type}:{$subtype}:default",
	"river:{$type}:{$action}",
	"river:{$type}:default",
];
foreach ($keys as $key) {
	if (elgg_language_key_exists($key)) {
		$subject_link = elgg_view_entity_url($subject, ['class' => 'elgg-river-subject']);

		$object_link = elgg_view('output/url', [
			'href' => $object->getURL(),
			'text' => elgg_get_excerpt($object->getDisplayName(), 100),
			'class' => 'elgg-river-object',
			'is_trusted' => true,
		]);
		
		$output_elements[] = elgg_echo($key, [$subject_link, $object_link]);
		break;
	}
}

// if activity happened in a group
$container = $object->getContainerEntity();
if ($container instanceof \ElggGroup && $container->guid != elgg_get_page_owner_guid()) {
	$output_elements[] = elgg_echo('river:ingroup', [elgg_view_entity_url($container)]);
}

echo implode(' ', $output_elements);
