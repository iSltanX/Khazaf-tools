<?php
/**
 * Translations bundled with the plugin.
 *
 * WordPress loads translations just in time from wp-content/languages/plugins/.
 * When no language pack is installed there, the copy shipped in languages/ is
 * used instead, so the plugin is translated out of the box. A language pack
 * from translate.wordpress.org, once installed, always takes precedence.
 *
 * @package khazaf-tools
 * @author Sultan <https://bysltan.com/themes>
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Points WordPress at the bundled languages/ folder when no language pack exists.
 *
 * @param string|false $path   Languages directory WordPress found, or false.
 * @param string       $domain Text domain being loaded.
 * @param string       $locale Locale being loaded.
 * @return string|false
 */
function khazaf_tools_lang_dir( $path, $domain, $locale ) {
	if ( 'khazaf-tools' !== $domain || $path ) {
		return $path;
	}

	$bundled = KHAZAF_TOOLS_DIR . 'languages/';

	return is_readable( $bundled . 'khazaf-tools-' . $locale . '.mo' ) ? $bundled : $path;
}
add_filter( 'lang_dir_for_domain', 'khazaf_tools_lang_dir', 10, 3 );

/**
 * Loads the JavaScript translations for a script handle.
 *
 * No path is passed: WordPress then asks the text domain registry, which
 * answers with wp-content/languages/plugins/ when a language pack is
 * installed, and with the bundled languages/ folder (through
 * khazaf_tools_lang_dir()) when none is. A path passed here would be searched
 * before the language pack.
 *
 * @param string $handle Registered script handle.
 * @return void
 */
function khazaf_tools_set_script_translations( $handle ) {
	wp_set_script_translations( $handle, 'khazaf-tools' );
}
