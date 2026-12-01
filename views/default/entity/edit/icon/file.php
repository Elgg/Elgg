<?php
/**
 * Input for new icon upload
 *
 * @uses $vars['name']     name of the input/file (default: icon)
 * @uses $vars['required'] is icon upload required (default: false)
 */

$icon_type = (string) elgg_extract('icon_type', $vars, 'icon');

echo elgg_view_field([
	'#type' => 'file',
	'#label' => elgg_echo_first([
		"entity:edit:{$icon_type}:file:label",
		'entity:edit:icon:file:label',
	]),
	'#help' => elgg_echo_first([
		"entity:edit:{$icon_type}:file:help",
		'entity:edit:icon:file:help',
	]),
	'#class' => 'elgg-entity-edit-icon-file',
	'name' => elgg_extract('name', $vars, 'icon'),
	'accept' => 'image/*',
	'required' => (bool) elgg_extract('required', $vars, false),
]);
