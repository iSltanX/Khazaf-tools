<?php
/**
 * Discounts on products with options, off by default.
 *
 * For a product with options, WooCommerce prints a price range: “68.00 –
 * 221.00”. When some options are discounted, the range says nothing about
 * the price before the discount, so a “Save 15%” badge beside it claims a
 * discount the shopper cannot check.
 *
 * With the option on, such a product shows its cheapest option that can be
 * bought (in stock, or taking backorders) the way a simple product on sale is
 * shown: “From 68.00”, with that same option's regular price struck through
 * beside it. When that option is not discounted, or no option can be bought,
 * the price stays as WooCommerce prints it.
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
 * The option a product with options is shown at, with the option on.
 *
 * @param WC_Product $product Product.
 * @return array|null { variation: int, price: float, regular: float, from: bool },
 *                    with prices as the store displays them, or null when
 *                    WooCommerce's own price stays.
 */
function khazaf_tools_variable_discount_shown( $product ) {
	if ( ! khazaf_tools_variable_discount_is_enabled() || ! $product instanceof WC_Product_Variable || ! $product->is_on_sale() ) {
		return null;
	}

	$prices = $product->get_variation_prices( true );
	if ( empty( $prices['price'] ) || empty( $prices['regular_price'] ) ) {
		return null;
	}

	// Every option the same price and the same price before the discount:
	// WooCommerce already prints the two numbers.
	if ( (float) min( $prices['price'] ) === (float) max( $prices['price'] ) && (float) min( $prices['regular_price'] ) === (float) max( $prices['regular_price'] ) ) {
		return null;
	}

	// The cheapest option a shopper can buy now; among options at the same
	// price, the one with the lowest price before the discount, the modest claim.
	$shown = null;

	foreach ( $prices['price'] as $variation_id => $price ) {
		if ( ! isset( $prices['regular_price'][ $variation_id ] ) ) {
			continue;
		}

		$variation = wc_get_product( $variation_id );
		if ( ! $variation || ! $variation->is_purchasable() || ! $variation->is_in_stock() ) {
			continue;
		}

		$price   = (float) $price;
		$regular = (float) $prices['regular_price'][ $variation_id ];

		if ( null === $shown || $price < $shown['price'] || ( $price === $shown['price'] && $regular < $shown['regular'] ) ) {
			$shown = array(
				'variation' => (int) $variation_id,
				'price'     => $price,
				'regular'   => $regular,
			);
		}
	}

	if ( null === $shown || $shown['regular'] <= $shown['price'] ) {
		return null;
	}

	// "From" when another option costs more.
	$shown['from'] = (float) max( $prices['price'] ) > $shown['price'];

	return $shown;
}

/**
 * Shows the cheapest option with its own price before the discount.
 *
 * @param string     $price_html The price WooCommerce built.
 * @param WC_Product $product    Product.
 * @return string
 */
function khazaf_tools_variable_price_html( $price_html, $product ) {
	$shown = khazaf_tools_variable_discount_shown( $product );
	if ( ! $shown ) {
		return $price_html;
	}

	// "From" belongs to the price asked now, so it sits with it, after the
	// struck-through one: a screen reader hears "Original price was 420.
	// Current price is from 365", not "from" before a price nobody pays.
	$current = $shown['price'];

	if ( $shown['from'] ) {
		/* translators: %s: the price of a product's cheapest option. */
		$label = sprintf( __( 'From %s', 'khazaf-tools' ), '{price}' );

		// "From" stays on the line of its price: on a narrow card the two
		// would otherwise part, the word ending one line and the number
		// starting the next.
		$current = str_replace( array( ' ', '{price}' ), array( '&nbsp;', wc_price( $shown['price'] ) ), $label );
	}

	return wc_format_sale_price( $shown['regular'], $current ) . $product->get_price_suffix();
}
add_filter( 'woocommerce_variable_price_html', 'khazaf_tools_variable_price_html', 10, 2 );
