<?php
/**
 * Free-shipping progress: the threshold comes from the store's real shipping
 * settings, never from a number typed into the block.
 *
 * The rule is the “Free shipping” method of the shipping zone that matches the
 * customer's shipping address (or the store's base address before the
 * customer gives one), when that method is enabled and requires a minimum
 * order amount. The cart total is measured the way WooCommerce measures it
 * when it decides whether free shipping is available.
 *
 * Free shipping can also come before the threshold: a free-shipping coupon,
 * or another “Free shipping” method in the same zone with other conditions.
 * So before counting what is left, the plugin asks WooCommerce itself whether
 * one of its free shipping methods is available for the cart, and when one
 * is, the bar says the order qualifies.
 *
 * @package khazaf-tools
 * @author Sultan <https://bysltan.com/themes>
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds the free-shipping rule that applies to the current customer.
 *
 * @param bool $refresh Whether to read the shipping settings again instead of
 *                      using what this request already found. The tests in
 *                      tools/run-tests.php change the settings between cases.
 * @return array|null { min_amount: float, requires: string, ignore_discounts: bool, zone: string } or null when no rule applies.
 */
function khazaf_tools_free_shipping_rule( $refresh = false ) {
	static $rule = false;

	if ( false !== $rule && ! $refresh ) {
		return $rule;
	}

	$rule = null;

	if ( ! class_exists( 'WC_Shipping_Zones' ) || ! function_exists( 'wc_shipping_enabled' ) || ! wc_shipping_enabled() ) {
		return $rule;
	}

	$base        = wc_get_base_location();
	$destination = array(
		'country'  => $base['country'],
		'state'    => $base['state'],
		'postcode' => '',
		'city'     => '',
		'address'  => '',
	);

	if ( function_exists( 'WC' ) && WC()->customer && WC()->customer->get_shipping_country() ) {
		$destination['country']  = WC()->customer->get_shipping_country();
		$destination['state']    = WC()->customer->get_shipping_state();
		$destination['postcode'] = WC()->customer->get_shipping_postcode();
		$destination['city']     = WC()->customer->get_shipping_city();
	}

	$zone = WC_Shipping_Zones::get_zone_matching_package( array( 'destination' => $destination ) );

	$candidate = null;

	foreach ( $zone->get_shipping_methods( true ) as $method ) {
		if ( 'free_shipping' !== $method->id ) {
			continue;
		}

		// Free shipping without conditions: every order already ships free, so there is nothing to count toward.
		if ( '' === (string) $method->requires ) {
			return $rule;
		}

		if ( ! in_array( $method->requires, array( 'min_amount', 'either' ), true ) ) {
			continue;
		}

		$min_amount = (float) wc_format_decimal( $method->min_amount );
		if ( $min_amount <= 0 ) {
			continue;
		}

		if ( null === $candidate || $min_amount < $candidate['min_amount'] ) {
			$candidate = array(
				'min_amount'       => $min_amount,
				'requires'         => $method->requires,
				'ignore_discounts' => 'yes' === $method->ignore_discounts,
				'zone'             => $zone->get_zone_name(),
			);
		}
	}

	$rule = $candidate;

	return $rule;
}

/**
 * Asks WooCommerce whether it offers free shipping for the cart as it stands,
 * whatever its “Free shipping” methods require: a minimum amount, a coupon,
 * either or both. Each package the cart ships in is checked against the
 * methods of its own zone, with the package WooCommerce itself builds.
 *
 * @return bool True when every package has a free shipping method available.
 */
function khazaf_tools_free_shipping_offered() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart || ! class_exists( 'WC_Shipping_Zones' ) ) {
		return false;
	}

	$packages = WC()->cart->get_shipping_packages();

	foreach ( $packages as $package ) {
		$offered = false;

		foreach ( WC_Shipping_Zones::get_zone_matching_package( $package )->get_shipping_methods( true ) as $method ) {
			if ( 'free_shipping' === $method->id && $method->is_available( $package ) ) {
				$offered = true;
				break;
			}
		}

		if ( ! $offered ) {
			return false;
		}
	}

	return ! empty( $packages );
}

/**
 * Measures the cart against the free-shipping rule.
 *
 * @return array|null Progress state, or null when no rule applies.
 */
function khazaf_tools_free_shipping_state() {
	$rule = khazaf_tools_free_shipping_rule();
	if ( ! $rule ) {
		return null;
	}

	$cart        = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart : null;
	$count       = 0;
	$total       = 0.0;
	$offered     = false;
	$needs_items = true;

	if ( $cart ) {
		$count = $cart->get_cart_contents_count();
		$total = (float) $cart->get_displayed_subtotal();

		if ( ! $rule['ignore_discounts'] ) {
			$total -= (float) $cart->get_discount_total();
			if ( $cart->display_prices_including_tax() ) {
				$total -= (float) $cart->get_discount_tax();
			}
		}

		$total = round( $total, wc_get_price_decimals() );

		$needs_items = 0 === $count || $cart->needs_shipping();

		// A coupon, or another free shipping method, may already give free
		// shipping before the threshold: WooCommerce's own answer comes first.
		$offered = $count > 0 && $needs_items && khazaf_tools_free_shipping_offered();
	}

	$threshold = $rule['min_amount'];
	$remaining = max( 0, $threshold - $total );

	// A threshold may carry more decimals than prices show. What is left is
	// rounded up to the smallest amount the store can charge, never down:
	// "Add 0.00" would tell a shopper who has not qualified that nothing is missing.
	if ( $remaining > 0 ) {
		$unit      = pow( 10, wc_get_price_decimals() );
		$remaining = ceil( round( $remaining * $unit, 6 ) ) / $unit;
	}

	if ( ! $needs_items ) {
		$status = 'not-needed';
	} elseif ( 0 === $count ) {
		$status = 'empty';
	} elseif ( $offered || $remaining <= 0 ) {
		$status = 'reached';
	} else {
		$status = 'progress';
	}

	// The bar is full only once the order qualifies. Before that, the share is
	// rounded down, so a cart 0.01 short does not show a full bar.
	$percent = 100;
	if ( 'reached' !== $status ) {
		$percent = min( 99.9, max( 0, floor( round( $total / $threshold * 1000, 6 ) ) / 10 ) );
	}

	return array(
		'status'    => $status,
		'threshold' => $threshold,
		'total'     => $total,
		'remaining' => $remaining,
		'percent'   => $percent,
	);
}

/**
 * Price as plain text, for attributes read by screen readers. With the new
 * riyal symbol on, the price is said as it is spoken: the number, then the
 * word; the symbol's name lives in an attribute of its markup and would be
 * lost with the tags.
 *
 * @param float $amount Amount.
 * @return string
 */
function khazaf_tools_plain_price( $amount ) {
	$text = html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' );

	return trim( khazaf_tools_riyal_say( $text ) );
}

/**
 * The tags allowed in a free-shipping message.
 *
 * @return array
 */
function khazaf_tools_free_shipping_allowed_html() {
	return array(
		'strong' => array(),
		'span'   => array(
			'class'       => true,
			'aria-hidden' => true,
			'translate'   => true,
			'dir'         => true,
			'role'        => true,
			'aria-label'  => true,
		),
		'bdi'    => array(),
	);
}

/**
 * Builds what the block shows for a progress state.
 *
 * @param array $state Result of khazaf_tools_free_shipping_state().
 * @return array { message: string, now: float, max: float, valuetext: string, percent: float }
 */
function khazaf_tools_free_shipping_view( $state ) {
	switch ( $state['status'] ) {
		case 'reached':
			$message = __( 'Your order qualifies for <strong>free shipping</strong>.', 'khazaf-tools' );
			break;
		case 'progress':
			/* translators: %s: amount left to reach free shipping, with currency. */
			$message = sprintf( __( 'Add %s to get <strong>free shipping</strong>.', 'khazaf-tools' ), wc_price( $state['remaining'] ) );
			break;
		case 'empty':
			/* translators: %s: minimum order amount for free shipping, with currency. */
			$message = sprintf( __( 'Free shipping on orders of %s or more.', 'khazaf-tools' ), wc_price( $state['threshold'] ) );
			break;
		default:
			$message = '';
	}

	if ( 'reached' === $state['status'] ) {
		// A full bar, which a screen reader hears as the message itself: a
		// coupon can qualify a cart far below the threshold, and "47.83 of
		// 300" would then contradict what the bar shows.
		$now       = $state['threshold'];
		$valuetext = trim( html_entity_decode( wp_strip_all_tags( $message ), ENT_QUOTES, 'UTF-8' ) );
	} else {
		$now = min( $state['total'], $state['threshold'] );
		/* translators: 1: cart total counted toward free shipping. 2: minimum order amount for free shipping. Both include the currency. */
		$valuetext = sprintf( __( '%1$s of %2$s', 'khazaf-tools' ), khazaf_tools_plain_price( $now ), khazaf_tools_plain_price( $state['threshold'] ) );
	}

	return array(
		'status'    => $state['status'],
		'message'   => wp_kses( $message, khazaf_tools_free_shipping_allowed_html() ),
		'now'       => $now,
		'max'       => $state['threshold'],
		'percent'   => $state['percent'],
		'valuetext' => $valuetext,
	);
}

/**
 * Registers the read-only route the block calls after the cart changes.
 *
 * It returns only the current visitor's own progress, built from their
 * session cart, and sends nothing outside the site.
 *
 * @return void
 */
function khazaf_tools_register_free_shipping_route() {
	register_rest_route(
		'khazaf-tools/v1',
		'/free-shipping',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'khazaf_tools_free_shipping_route',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'khazaf_tools_register_free_shipping_route' );

/**
 * Responds with the visitor's free-shipping progress.
 *
 * @return WP_REST_Response
 */
function khazaf_tools_free_shipping_route() {
	if ( function_exists( 'wc_load_cart' ) && function_exists( 'WC' ) && null === WC()->cart ) {
		wc_load_cart();
	}

	if ( function_exists( 'WC' ) && WC()->cart ) {
		WC()->cart->get_cart();
	}

	$state    = khazaf_tools_free_shipping_state();
	$response = new WP_REST_Response( $state ? khazaf_tools_free_shipping_view( $state ) : array( 'status' => 'none' ) );
	$response->header( 'Cache-Control', 'no-store, private' );

	return $response;
}
