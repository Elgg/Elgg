<?php
/**
 * File renderer
 *
 * @uses $vars['entity'] ElggFile to show
 */

$entity = elgg_extract('entity', $vars, false);
if (!$entity instanceof \ElggFile) {
	return;
}

if (elgg_extract('full_view', $vars) && !elgg_in_context('gallery')) {
	$mime = $entity->getMimeType() ?: '';
	$base_type = substr($mime, 0, strpos($mime, '/'));
	
	$params = [
		'show_summary' => true,
		'icon_entity' => $entity->getOwnerEntity(),
		'body' => elgg_view('output/longtext', ['value' => $entity->description]),
		'attachments' => elgg_view_first([
			"file/specialcontent/{$mime}",
			"file/specialcontent/{$base_type}/default",
		], $vars),
		'show_navigation' => true,
	];
	$params = $params + $vars;
	
	echo elgg_view('object/elements/full', $params);
} elseif (elgg_in_context('gallery')) {
	$title = elgg_format_element('div', ['class' => 'elgg-listing-summary-title'], $entity->getDisplayName());
	$icon = elgg_view_entity_icon($entity, 'large');

	echo elgg_format_element('div', ['class' => 'file-gallery-item'], $title . $icon);
} else {
	// brief view
	$params = [
		'content' => elgg_get_excerpt((string) $entity->description),
		'icon_entity' => $entity->getOwnerEntity(),
	];
	$params = $params + $vars;
	echo elgg_view('object/elements/summary', $params);
}
