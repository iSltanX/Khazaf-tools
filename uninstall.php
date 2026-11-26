<?php
/**
 * Removes the plugin's only option when the plugin is deleted.
 *
 * On a multisite network the option is removed from every site, since the
 * plugin may have been active on any of them.
 *
 * Blocks already placed in posts and templates stay in the content; without
 * the plugin they simply render nothing.
 *
 * @package mizan-tools
 * @author Sultan <https://bysltan.com/themes>
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( is_multisite() ) {
	$mizan_tools_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $mizan_tools_site_ids as $mizan_tools_site_id ) {
		switch_to_blog( $mizan_tools_site_id );
		delete_option( 'mizan_tools_settings' );
		restore_current_blog();
	}
} else {
	delete_option( 'mizan_tools_settings' );
}
