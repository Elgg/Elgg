<?php
/**
 * View for an comment entity returned in a search
 * @uses $vars['entity'] Entity returned in a search
 */
$entity = elgg_extract('entity', $vars);
if (!$entity instanceof \ElggComment) {
	return;
}

// prepare comment specific data
$container = $entity->getContainerEntity();
if ($container instanceof \ElggEntity) {
	$title = $container->getDisplayName();
	
	if (!$title) {
		$title = elgg_echo_first([
			"item:{$container->type}:{$container->subtype}",
			"item:{$container->subtype}",
			'untitled',
		]);
	}
		
	$entity->setVolatileData('search_matched_title', elgg_echo('search:comment_on', [$title]));
}

echo elgg_view('search/entity/default', $vars);
