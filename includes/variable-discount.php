<?php
/**
 * An honest discount on products with options, off by default.
 *
 * For a product with options, WooCommerce prints a price range: “68.00 –
 * 221.00”. When some options are discounted, the range says nothing about
 * the price before the discount, so a “Save 15%” badge beside it claims a
 * discount the shopper cannot check.
 *
 * With the option on, such a product shows its cheapest option the way a
 * simple product on sale is shown: “From 68.00”, with that same option's
 * regular price struck through beside it. Both numbers belong to one option
 * the shopper can buy. When the cheapest option is not the discounted one,
 * the range stays as WooCommerce prints it.
 *
 * @package khazaf-tools
 * @author Sultan <https://bysltan.com/themes>
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the store owner turned the option on.
 *
 * @return bool
 */
function khazaf_tools_variable_discount_is_enabled() {
	return 'yes' === khazaf_tools_get_setting( 'variable_discount', 'no' );
}

/**
 * Shows the cheapest option with its own price before the discount.
 *
 * @param string     $price_html The price WooCommerce built.
 * @param WC_Product $product    Product.
 * @return string
 */
function khazaf_tools_variable_price_html( $price_html, $product ) {
	if ( ! khazaf_tools_variable_discount_is_enabled() || ! $product instanceof WC_Product_Variable || ! $product->is_on_sale() ) {
		return $price_html;
	}

	$prices = $product->get_variation_prices( true );
	if ( empty( $prices['price'] ) || empty( $prices['regular_price'] ) ) {
		return $price_html;
	}

	// Prices come sorted from the lowest, keyed by variation.
	reset( $prices['price'] );
	$cheapest = key( $prices['price'] );
	$lowest   = (float) current( $prices['price'] );
	$highest  = (float) end( $prices['price'] );

	if ( $lowest === $highest ) {
		// Every option costs the same now. WooCommerce prints the price before
		// the discount itself when that is one number too; when the options had
		// different regular prices, the lowest of them is the modest claim.
		$regular = (float) min( $prices['regular_price'] );
		$from    = false;

		if ( (float) max( $prices['regular_price'] ) === $regular ) {
			return $price_html;
		}
	} else {
		$regular = isset( $prices['regular_price'][ $cheapest ] ) ? (float) $prices['regular_price'][ $cheapest ] : 0.0;
		$from    = true;
	}

	if ( $regular <= $lowest ) {
		return $price_html;
	}

	// "From" belongs to the price asked now, so it sits with it, after the
	// struck-through one: a screen reader hears "Original price was 420.
	// Current price is from 365", not "from" before a price nobody pays.
	$current = $lowest;

	if ( $from ) {
		/* translators: %s: the price of a product's cheapest option. */
		$label = sprintf( __( 'From %s', 'khazaf-tools' ), '{price}' );

		// "From" stays on the line of its price: on a narrow card the two
		// would otherwise part, the word ending one line and the number
		// starting the next.
		$current = str_replace( array( ' ', '{price}' ), array( '&nbsp;', wc_price( $lowest ) ), $label );
	}

	return wc_format_sale_price( $regular, $current ) . $product->get_price_suffix();
}
add_filter( 'woocommerce_variable_price_html', 'khazaf_tools_variable_price_html', 10, 2 );
