<?php
/**
 * Plugin settings for the WebServices plugin
 *
 * @uses $vars['entity'] the plugin entity
 */

/** @var ElggPlugin $plugin */
$plugin = elgg_extract('entity', $vars);

$authentication = elgg_view('output/longtext', [
	'value' => elgg_echo('web_services:settings:authentication:description'),
]);

$authentication .= elgg_view_field([
	'#type' => 'fieldset',
	'legend' => elgg_echo('web_services:settings:authentication:api'),
	'fields' => [
		[
			'#type' => 'switch',
			'#label' => elgg_echo('web_services:settings:authentication:allow_key'),
			'#help' => elgg_echo('web_services:settings:authentication:allow_key:help'),
			'name' => 'params[auth_allow_key]',
			'value' => $plugin->auth_allow_key,
		],
		[
			'#type' => 'switch',
			'#label' => elgg_echo('web_services:settings:authentication:allow_header'),
			'#help' => elgg_echo('web_services:settings:authentication:allow_header:help'),
			'name' => 'params[auth_allow_header]',
			'value' => $plugin->auth_allow_header,
		],
		[
			'#type' => 'switch',
			'#label' => elgg_echo('web_services:settings:authentication:allow_hmac'),
			'#help' => elgg_echo('web_services:settings:authentication:allow_hmac:help'),
			'name' => 'params[auth_allow_hmac]',
			'value' => $plugin->auth_allow_hmac,
		]
	],
]);

$authentication .= elgg_view_field([
	'#type' => 'fieldset',
	'legend' => elgg_echo('web_services:settings:authentication:user'),
	'fields' => [
		[
			'#type' => 'switch',
			'#label' => elgg_echo('web_services:settings:authentication:user:token'),
			'#help' => elgg_echo('web_services:settings:authentication:user:token:help'),
			'name' => 'params[auth_allow_user_token]',
			'value' => $plugin->auth_allow_user_token,
		],
		[
			'#type' => 'switch',
			'#label' => elgg_echo('web_services:settings:authentication:user:bearer'),
			'#help' => elgg_echo('web_services:settings:authentication:user:bearer:help'),
			'name' => 'params[auth_allow_user_bearer]',
			'value' => $plugin->auth_allow_user_bearer,
		]
	],
]);

echo elgg_view_module('info', elgg_echo('web_services:settings:authentication'), $authentication);
