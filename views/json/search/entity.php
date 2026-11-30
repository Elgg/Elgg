<?php

$entity = elgg_extract('entity', $vars);
if (!$entity instanceof \ElggEntity) {
	return;
}

$result = elgg_view_first([
	"search/{$entity->getType()}/{$entity->getSubtype()}",
	"search/{$entity->getType()}/default",
], $vars);

echo $result ?? json_encode($entity->toObject());
