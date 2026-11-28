<?php
/**
 * Removes what the plugin saved when the plugin is deleted.
 *
 * On a multisite network it is removed from every site, since the plugin
 * may have been active on any of them.
 *
 * Blocks already placed in posts and templates stay in the content; without
 * the plugin they simply render nothing.
 *
 * @package khazaf-tools
 * @author Sultan <https://bysltan.com/themes>
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Deletes what the plugin saved on the current site.
 *
 * Besides the plugin's one option, versions before 1.0.0 let WooCommerce's
 * installer save each setting's default under the id of its field, as stray
 * options named "khazaf_tools_settings[…]". They are removed here too.
 *
 * @return void
 */
function khazaf_tools_uninstall_site() {
	delete_option( 'khazaf_tools_settings' );

	foreach ( array( 'riyal_symbol', 'arabic_search', 'variable_discount' ) as $khazaf_tools_key ) {
		delete_option( 'khazaf_tools_settings[' . $khazaf_tools_key . ']' );
	}

	// Where the site's Dark Mode Toggle was found in its templates.
	delete_transient( 'khazaf_tools_site_toggle' );
}

if ( is_multisite() ) {
	$khazaf_tools_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $khazaf_tools_site_ids as $khazaf_tools_site_id ) {
		switch_to_blog( $khazaf_tools_site_id );
		khazaf_tools_uninstall_site();
		restore_current_blog();
	}
} else {
	khazaf_tools_uninstall_site();
}
