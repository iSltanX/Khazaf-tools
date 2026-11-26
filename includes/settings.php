<?php
/**
 * The plugin's only option, `mizan_tools_settings`, and its field in
 * WooCommerce → Settings → General → Currency options.
 *
 * The plugin adds no admin page, menu or notice of its own.
 *
 * @package mizan-tools
 * @author Sultan <https://bysltan.com/themes>
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns one plugin setting.
 *
 * @param string $key     Setting key.
 * @param mixed  $default Value used when the setting was never saved.
 * @return mixed
 */
function mizan_tools_get_setting( $key, $default = null ) {
	$settings = get_option( 'mizan_tools_settings', array() );

	return ( is_array( $settings ) && isset( $settings[ $key ] ) ) ? $settings[ $key ] : $default;
}

/**
 * Adds the riyal symbol checkbox right after the currency field.
 *
 * WooCommerce saves an id written as `option[key]` into that key of one
 * array option, so every plugin setting lives in `mizan_tools_settings`.
 *
 * @param array $settings General settings fields.
 * @return array
 */
function mizan_tools_general_settings( $settings ) {
	$symbols = get_woocommerce_currency_symbols();
	$legacy  = isset( $symbols['SAR'] ) ? html_entity_decode( $symbols['SAR'], ENT_QUOTES, 'UTF-8' ) : 'SAR';

	$field = array(
		'title'    => __( 'Saudi riyal symbol', 'mizan-tools' ),
		/* translators: %s: the symbol WooCommerce shows for the Saudi riyal by default. */
		'desc'     => sprintf( __( 'Show the new Saudi riyal symbol instead of %s on the storefront', 'mizan-tools' ), $legacy ),
		'desc_tip' => __( 'Applies only when the store currency is Saudi riyal (SAR). The storefront shows the Unicode character U+20C1 in the visitor’s own fonts, so devices whose fonts lack it show a box instead. In prices, screen readers announce it as “Riyal”. Emails and the dashboard keep the WooCommerce symbol.', 'mizan-tools' ),
		'id'       => 'mizan_tools_settings[riyal_symbol]',
		'type'     => 'checkbox',
		'default'  => 'no',
	);

	$result = array();
	foreach ( $settings as $setting ) {
		$result[] = $setting;
		if ( isset( $setting['id'] ) && 'woocommerce_currency' === $setting['id'] ) {
			$result[] = $field;
			$field    = null;
		}
	}

	if ( $field ) {
		$result[] = $field;
	}

	return $result;
}
add_filter( 'woocommerce_general_settings', 'mizan_tools_general_settings' );
