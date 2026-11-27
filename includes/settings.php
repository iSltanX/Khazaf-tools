<?php
/**
 * The plugin's only option, `khazaf_tools_settings`, and its field in
 * WooCommerce → Settings → General → Currency options.
 *
 * The plugin adds no admin page, menu or notice of its own.
 *
 * @package khazaf-tools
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
 * @param mixed  $fallback Value used when the setting was never saved.
 * @return mixed
 */
function khazaf_tools_get_setting( $key, $fallback = null ) {
	$settings = get_option( 'khazaf_tools_settings', array() );

	return ( is_array( $settings ) && isset( $settings[ $key ] ) ) ? $settings[ $key ] : $fallback;
}

/**
 * Adds the riyal symbol checkbox right after the currency field.
 *
 * WooCommerce saves an id written as `option[key]` into that key of one
 * array option, so every plugin setting lives in `khazaf_tools_settings`.
 *
 * @param array $settings General settings fields.
 * @return array
 */
function khazaf_tools_general_settings( $settings ) {
	$symbols = get_woocommerce_currency_symbols();
	$legacy  = isset( $symbols['SAR'] ) ? html_entity_decode( $symbols['SAR'], ENT_QUOTES, 'UTF-8' ) : 'SAR';

	$field = array(
		'title'             => __( 'Saudi riyal symbol', 'khazaf-tools' ),
		/* translators: %s: the symbol WooCommerce shows for the Saudi riyal by default. */
		'desc'              => sprintf( __( 'Show the new Saudi riyal symbol instead of %s on the storefront', 'khazaf-tools' ), $legacy ),
		'desc_tip'          => __( 'Applies only when the store currency is Saudi riyal (SAR). The symbol is the Unicode character U+20C1, drawn by the visitor’s own fonts: a device whose fonts lack it shows a box. It sits to the left of the number with a space, whatever the currency position. On product cards and pages, screen readers hear “Riyal”; in the cart, checkout and mini-cart they get the character itself. The dashboard, emails and the REST API keep the WooCommerce symbol.', 'khazaf-tools' ),
		'id'                => 'khazaf_tools_settings[riyal_symbol]',
		'type'              => 'checkbox',
		'default'           => 'no',
		// Without this, WooCommerce's installer saves the default under the
		// id itself, as a stray option named "khazaf_tools_settings[riyal_symbol]".
		'skip_initial_save' => true,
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
add_filter( 'woocommerce_general_settings', 'khazaf_tools_general_settings' );

/**
 * Adds the plugin's product options at the end of Products > General.
 *
 * @param array  $settings Settings fields.
 * @param string $section  Section id; empty for General.
 * @return array
 */
function khazaf_tools_product_settings( $settings, $section = '' ) {
	if ( '' !== (string) $section ) {
		return $settings;
	}

	$settings[] = array(
		'title' => __( 'Khazaf Tools', 'khazaf-tools' ),
		'type'  => 'title',
		'desc'  => __( 'Both options are off until you turn them on.', 'khazaf-tools' ),
		'id'    => 'khazaf_tools_product_options',
	);

	$settings[] = array(
		'title'             => __( 'Arabic search', 'khazaf-tools' ),
		'desc'              => __( 'Find products whatever the diacritics and letter forms', 'khazaf-tools' ),
		'desc_tip'          => __( 'A shopper who types «دلة» finds «دلّة». The storefront search ignores diacritics and the tatweel, and reads أ إ آ as ا, ى as ي, and ة as ه. Every product is compared on every search, which suits a catalog of a few thousand products.', 'khazaf-tools' ),
		'id'                => 'khazaf_tools_settings[arabic_search]',
		'type'              => 'checkbox',
		'default'           => 'no',
		'skip_initial_save' => true,
	);

	$settings[] = array(
		'title'             => __( 'Discounts on products with options', 'khazaf-tools' ),
		'desc'              => __( 'Show the cheapest option with its price before the discount', 'khazaf-tools' ),
		'desc_tip'          => __( 'WooCommerce shows a price range for a product with options, without the price before the discount. With this on, the product shows “From” and the price of its cheapest option, with that option’s regular price struck through. When the cheapest option is not discounted, the range stays.', 'khazaf-tools' ),
		'id'                => 'khazaf_tools_settings[variable_discount]',
		'type'              => 'checkbox',
		'default'           => 'no',
		'skip_initial_save' => true,
	);

	$settings[] = array(
		'type' => 'sectionend',
		'id'   => 'khazaf_tools_product_options',
	);

	return $settings;
}
add_filter( 'woocommerce_get_settings_products', 'khazaf_tools_product_settings', 10, 2 );
