<?php
/**
 * No results view
 *
 * @uses $vars['no_results'] Message to display if no results (string|Closure|true)
 */

$no_results = elgg_extract('no_results', $vars);
if (empty($no_results)) {
	return;
}

if ($no_results instanceof Closure) {
	echo $no_results();
	return;
}

if ($no_results === true) {
	$type = (string) elgg_extract('type', $vars);
	$subtype = (string) elgg_extract('subtype', $vars);
	$annotation_name = (string) elgg_extract('annotation_name', $vars);
	
	$no_results = elgg_echo_first([
		"list:{$type}:{$subtype}:no_results",
		"list:annotation:{$annotation_name}:no_results",
		'notfound',
	]);
}

echo elgg_format_element('p', ['class' => ['elgg-no-results']], $no_results);
