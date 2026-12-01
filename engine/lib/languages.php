<?php
/**
 * Elgg language module
 * Functions to manage language and translations.
 */

/**
 * Given a message key, returns an appropriately translated full-text string
 *
 * @param string $message_key The short message code
 * @param array  $args        An array of arguments to pass through vsprintf().
 * @param string $language    Optionally, the standard language code
 *                            (defaults to site/user default, then English)
 *
 * @return string Either the translated string, the English string or the original language string.
 */
function elgg_echo(string $message_key, array $args = [], string $language = ''): string {
	return _elgg_services()->translator->translate($message_key, $args, $language);
}

/**
 * Given a set of message keys, returns an appropriately translated full-text string for the first key that exists
 *
 * @param array  $message_keys An array of message codes
 * @param array  $args         An array of arguments to pass through vsprintf().
 * @param string $language     Optionally, the standard language code
 *                             (defaults to site/user default, then English)
 *
 * @return string Either the translated string, the English string or the original language string.
 *
 * @since 7.2
 */
function elgg_echo_first(array $message_keys, array $args = [], string $language = ''): string {
	return _elgg_services()->translator->translateFirst($message_keys, $args, $language);
}

/**
 * Get the current system/user language or 'en'.
 *
 * @return string
 * @since 4.3
 */
function elgg_get_current_language(): string {
	return _elgg_services()->translator->getCurrentLanguage();
}

/**
 * Check if a given language key exists.
 *
 * @note Translators should, whenever creating a "dynamically" named language key, always create an
 *       English (fallback) translation as well.
 *
 * @param string $key      The translation key
 * @param string $language The language. Provided an English translation exists for all created keys, then
 *                         devs can generally use the default "en", regardless of the site/user language.
 *
 * @return bool
 * @since 1.11
 */
function elgg_language_key_exists(string $key, string $language = 'en'): bool {
	return _elgg_services()->translator->languageKeyExists($key, $language);
}
