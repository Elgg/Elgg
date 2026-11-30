<?php
/**
 * Entity view of an item in the trash
 *
 * @uses $vars['entity'] the entity
 */

$entity = elgg_extract('entity', $vars);
if (!$entity instanceof \ElggEntity) {
	return;
}

echo elgg_view_first([
	"trash/{$entity->getType()}/{$entity->getSubtype()}",
	"trash/{$entity->getType()}/default",
	'trash/entity/default',
], $vars);
