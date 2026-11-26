<?php
/**
 * Translations bundled with the plugin.
 *
 * WordPress loads translations just in time from wp-content/languages/plugins/.
 * When no language pack is installed there, the copy shipped in languages/ is
 * used instead, so the plugin is translated out of the box. A language pack
 * from translate.wordpress.org, once installed, always takes precedence.
 *
 * @package mizan-tools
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
function mizan_tools_lang_dir( $path, $domain, $locale ) {
	if ( 'mizan-tools' !== $domain || $path ) {
		return $path;
	}

	$bundled = MIZAN_TOOLS_DIR . 'languages/';

	return is_readable( $bundled . 'mizan-tools-' . $locale . '.mo' ) ? $bundled : $path;
}
add_filter( 'lang_dir_for_domain', 'mizan_tools_lang_dir', 10, 3 );

/**
 * Loads the bundled JavaScript translations for a script handle.
 *
 * @param string $handle Registered script handle.
 * @return void
 */
function mizan_tools_set_script_translations( $handle ) {
	wp_set_script_translations( $handle, 'mizan-tools', MIZAN_TOOLS_DIR . 'languages' );
}
