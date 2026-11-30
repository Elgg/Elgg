<?php
/**
 * Item view for generating HTML of an entity in an input/autocomplete (or input/entitypicker)
 *
 * @uses $vars['entity'] the selected entity
 * @uses $vars['input_name'] name of the returned data array
 */

$entity = elgg_extract('entity', $vars);
if (!$entity instanceof \ElggEntity) {
	return;
}

$type = $entity->getType();
$subtype = $entity->getSubtype();

$result = elgg_view_first([
	"input/autocomplete/{$type}/{$subtype}",
	"input/autocomplete/{$type}/default",
	'input/autocomplete/default',
], $vars);

if ($result === null) {
	elgg_log("No autocomplete item view could be found for {$entity->guid}", \Psr\Log\LogLevel::WARNING);
	return;
}

echo $result;
