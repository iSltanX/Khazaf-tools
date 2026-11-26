<?php
/**
 * The new Saudi riyal symbol, off by default.
 *
 * The plugin bundles no image or font of the symbol. It prints the Unicode
 * character U+20C1 (SAUDI RIYAL SIGN, Unicode 17.0), and the visitor's own
 * fonts draw it; a device whose fonts lack the character shows a box.
 *
 * - Inside price markup built by wc_price(), the character sits in a span
 *   with role="img" and aria-label="Riyal", so screen readers announce a
 *   word instead of a character they may not know. Both attributes survive
 *   wp_kses_post(); the plugin needs no stylesheet for the symbol.
 * - Everywhere else on the storefront (the block cart, checkout and mini-cart
 *   read the symbol as plain text), it is the bare character, which screen
 *   readers name only when their speech data knows Unicode 17.0.
 * - Emails and the dashboard keep the WooCommerce symbol.
 *
 * @package mizan-tools
 * @author Sultan <https://bysltan.com/themes>
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the store owner turned the new symbol on.
 *
 * @return bool
 */
function mizan_tools_riyal_is_enabled() {
	return 'yes' === mizan_tools_get_setting( 'riyal_symbol', 'no' );
}

/**
 * Tracks where the symbol is being requested from.
 *
 * @param string $context 'price' while wc_price() builds markup, 'email' while an email is built.
 * @param int    $change  1 on entering the context, -1 on leaving it, 0 to read.
 * @return int Depth of the context; 0 when outside it.
 */
function mizan_tools_riyal_context( $context, $change = 0 ) {
	static $depth = array(
		'price' => 0,
		'email' => 0,
	);

	if ( $change ) {
		$depth[ $context ] = max( 0, $depth[ $context ] + $change );
	}

	return $depth[ $context ];
}

/**
 * Whether the current request is a dashboard screen, or an AJAX or REST call
 * made from one (order screens, WooCommerce Analytics and the product editor
 * read prices over REST).
 *
 * @return bool
 */
function mizan_tools_is_dashboard_request() {
	$is_rest = function_exists( 'wp_is_serving_rest_request' ) ? wp_is_serving_rest_request() : ( defined( 'REST_REQUEST' ) && REST_REQUEST );

	if ( is_admin() && ! wp_doing_ajax() ) {
		return true;
	}

	if ( ! wp_doing_ajax() && ! $is_rest ) {
		return false;
	}

	return str_starts_with( (string) wp_get_raw_referer(), admin_url() );
}

/**
 * Markup for the symbol inside a price: the character, named “Riyal” for
 * assistive technology. The name is an attribute, so code that strips the
 * tags from a price (WooCommerce does for the mini-cart subtotal and the
 * price filter) keeps the bare character rather than a stray word.
 *
 * @return string
 */
function mizan_tools_riyal_markup() {
	return '<span class="mizan-tools-riyal" role="img" aria-label="' . esc_attr__( 'Riyal', 'mizan-tools' ) . '">' . "\u{20C1}" . '</span>';
}

/**
 * Replaces the Saudi riyal symbol.
 *
 * @param string $symbol   Currency symbol.
 * @param string $currency Currency code.
 * @return string
 */
function mizan_tools_currency_symbol( $symbol, $currency ) {
	if ( 'SAR' !== $currency || ! mizan_tools_riyal_is_enabled() ) {
		return $symbol;
	}

	$replace = ! mizan_tools_riyal_context( 'email' ) && ! mizan_tools_is_dashboard_request();

	/**
	 * Filters whether the new riyal symbol replaces the WooCommerce one here.
	 *
	 * Lets code that renders prices elsewhere (PDF invoices, exports) keep
	 * the WooCommerce symbol.
	 *
	 * @since 0.1.0
	 *
	 * @param bool   $replace Whether to use the new symbol.
	 * @param string $symbol  The WooCommerce symbol.
	 */
	if ( ! apply_filters( 'mizan_tools_replace_riyal_symbol', $replace, $symbol ) ) {
		return $symbol;
	}

	if ( mizan_tools_riyal_context( 'price' ) ) {
		return mizan_tools_riyal_markup();
	}

	return "\u{20C1}";
}
add_filter( 'woocommerce_currency_symbol', 'mizan_tools_currency_symbol', 10, 2 );

/**
 * Marks the start of price markup. Prices built without a span are plain
 * text, so they keep the character.
 *
 * @param array $args wc_price() arguments.
 * @return array
 */
function mizan_tools_riyal_price_start( $args ) {
	if ( ! empty( $args['in_span'] ) ) {
		mizan_tools_riyal_context( 'price', 1 );
	}

	return $args;
}
add_filter( 'wc_price_args', 'mizan_tools_riyal_price_start', PHP_INT_MAX );

/**
 * Marks the end of price markup.
 *
 * @param string $html  Price markup.
 * @param string $price Formatted price.
 * @param array  $args  wc_price() arguments.
 * @return string
 */
function mizan_tools_riyal_price_end( $html, $price = '', $args = array() ) {
	if ( ! empty( $args['in_span'] ) ) {
		mizan_tools_riyal_context( 'price', -1 );
	}

	return $html;
}
add_filter( 'wc_price', 'mizan_tools_riyal_price_end', 0, 3 );

/**
 * Marks the start of an email. WooCommerce asks this filter before it builds
 * any email, whether or not the email switches locale.
 *
 * @param bool $allow Whether to switch the locale.
 * @return bool
 */
function mizan_tools_riyal_email_start( $allow ) {
	mizan_tools_riyal_context( 'email', 1 );

	return $allow;
}
add_filter( 'woocommerce_allow_switching_email_locale', 'mizan_tools_riyal_email_start', PHP_INT_MAX );

/**
 * Marks the end of an email.
 *
 * @param bool $allow Whether to restore the locale.
 * @return bool
 */
function mizan_tools_riyal_email_end( $allow ) {
	mizan_tools_riyal_context( 'email', -1 );

	return $allow;
}
add_filter( 'woocommerce_allow_restoring_email_locale', 'mizan_tools_riyal_email_end', PHP_INT_MAX );
