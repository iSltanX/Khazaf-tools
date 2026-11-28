<?php
/**
 * Free-shipping progress: the threshold comes from the store's real shipping
 * settings, never from a number typed into the block.
 *
 * The rules are the “Free shipping” methods of the shipping zone that matches
 * the customer's shipping address (or WooCommerce's default customer location
 * before the customer gives one) that ask for a minimum order amount. A zone
 * may have more than one, and each may count the cart differently: before or
 * after coupon discounts. So the cart is measured against each method the way
 * WooCommerce measures it when it decides whether that method is available,
 * and the bar follows the method the shopper reaches with the smallest amount
 * added to the order.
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
 * Finds the “Free shipping” methods that count toward a minimum order amount
 * for the current customer.
 *
 * A method that requires a minimum amount and a coupon is listed too: the
 * cart's amount reaches it once a free-shipping coupon is applied, which only
 * the cart can tell (see khazaf_tools_free_shipping_state()).
 *
 * @param bool $refresh Whether to read the shipping settings again instead of
 *                      using what this request already found. The tests in
 *                      tools/run-tests.php change the settings between cases.
 * @return array[] Each { min_amount: float, requires: string, ignore_discounts: bool, zone: string },
 *                 smallest minimum first. Empty when no method counts toward an amount, or when the
 *                 zone also ships free with no condition.
 */
function khazaf_tools_free_shipping_rules( $refresh = false ) {
	static $rules = null;

	if ( null !== $rules && ! $refresh ) {
		return $rules;
	}

	$rules = array();

	if ( ! class_exists( 'WC_Shipping_Zones' ) || ! function_exists( 'wc_shipping_enabled' ) || ! wc_shipping_enabled() ) {
		return $rules;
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

	foreach ( $zone->get_shipping_methods( true ) as $method ) {
		if ( 'free_shipping' !== $method->id ) {
			continue;
		}

		// Free shipping without conditions: every order already ships free, so there is nothing to count toward.
		if ( '' === (string) $method->requires ) {
			$rules = array();
			return $rules;
		}

		if ( ! in_array( $method->requires, array( 'min_amount', 'either', 'both' ), true ) ) {
			continue;
		}

		$min_amount = (float) wc_format_decimal( $method->min_amount );
		if ( $min_amount <= 0 ) {
			continue;
		}

		$rules[] = array(
			'min_amount'       => $min_amount,
			'requires'         => $method->requires,
			'ignore_discounts' => 'yes' === $method->ignore_discounts,
			'zone'             => $zone->get_zone_name(),
		);
	}

	usort(
		$rules,
		static function ( $a, $b ) {
			return $a['min_amount'] <=> $b['min_amount'];
		}
	);

	return $rules;
}

/**
 * The rule with the smallest minimum among those the amount alone can reach,
 * for places that have no cart to measure, such as the block in the editor.
 *
 * @param bool $refresh Whether to read the shipping settings again.
 * @return array|null { min_amount: float, requires: string, ignore_discounts: bool, zone: string } or null when no rule applies.
 */
function khazaf_tools_free_shipping_rule( $refresh = false ) {
	foreach ( khazaf_tools_free_shipping_rules( $refresh ) as $rule ) {
		if ( 'both' !== $rule['requires'] ) {
			return $rule;
		}
	}

	return null;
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
 * Whether the cart holds a valid coupon that grants free shipping, as
 * WooCommerce checks it for “Free shipping” methods that require a coupon.
 *
 * @param WC_Cart $cart Cart.
 * @return bool
 */
function khazaf_tools_free_shipping_coupon_applied( $cart ) {
	foreach ( $cart->get_coupons() as $coupon ) {
		if ( $coupon->is_valid() && $coupon->get_free_shipping() ) {
			return true;
		}
	}

	return false;
}

/**
 * The cart total a “Free shipping” method compares with its minimum, counted
 * as WooCommerce counts it in WC_Shipping_Free_Shipping::is_available(): the
 * displayed subtotal, less coupon discounts (and their tax, when prices show
 * with tax) unless the method applies its minimum before discounts, rounded
 * to the store's price decimals.
 *
 * @param WC_Cart $cart             Cart.
 * @param bool    $ignore_discounts Whether the method applies its minimum before coupon discounts.
 * @return float
 */
function khazaf_tools_free_shipping_counted_total( $cart, $ignore_discounts ) {
	$total = (float) $cart->get_displayed_subtotal();

	if ( ! $ignore_discounts ) {
		$total -= (float) $cart->get_discount_total();
		if ( $cart->display_prices_including_tax() ) {
			$total -= (float) $cart->get_discount_tax();
		}
	}

	return round( $total, wc_get_price_decimals() );
}

/**
 * How an amount added to the cart counts after the coupons in it, for a
 * "Free shipping" method that applies its minimum after discounts.
 *
 * - A percentage coupon takes its share of what is added too, so 10 more in
 *   a cart with a 10% coupon counts as 9.
 * - A fixed cart coupon larger than the cart is not used up yet: the next
 *   amounts added go to the rest of it first, and count only after that.
 *   Once used up, it takes nothing from what is added.
 * - A fixed discount per item, or a coupon limited to some products, takes
 *   from an addition according to what the shopper adds, so no amount to add
 *   can be promised: the bar then says what is left after discounts.
 *
 * @param WC_Cart $cart Cart.
 * @return array { share: float, used_first: float, certain: bool }
 */
function khazaf_tools_free_shipping_additions( $cart ) {
	$sequential = 'yes' === get_option( 'woocommerce_calc_discounts_sequentially', 'no' );
	$ex_tax     = ! $cart->display_prices_including_tax();
	$share      = 1.0;
	$taken      = 0.0;
	$used_first = 0.0;
	$certain    = true;

	foreach ( $cart->get_coupons() as $code => $coupon ) {
		$amount = (float) $coupon->get_amount();
		if ( $amount <= 0 ) {
			continue;
		}

		$limited = $coupon->get_product_ids() || $coupon->get_product_categories()
			|| $coupon->get_excluded_product_ids() || $coupon->get_excluded_product_categories()
			|| $coupon->get_exclude_sale_items() || $coupon->get_limit_usage_to_x_items()
			|| (float) $coupon->get_maximum_amount() > 0;

		if ( $coupon->is_type( 'percent' ) && ! $limited ) {
			$rate = min( 100, $amount ) / 100;
			if ( $sequential ) {
				$share *= 1 - $rate;
			} else {
				$taken += $rate;
			}
			continue;
		}

		if ( $coupon->is_type( 'fixed_cart' ) ) {
			$left = max( 0.0, $amount - (float) $cart->get_coupon_discount_amount( $code, $ex_tax ) );
			if ( $left <= 0 ) {
				continue;
			}
			if ( ! $limited ) {
				$used_first += $left;
				continue;
			}
		}

		$certain = false;
	}

	if ( ! $sequential ) {
		$share = 1 - $taken;
	}

	return array(
		'share'      => max( 0.0, min( 1.0, $share ) ),
		'used_first' => $used_first,
		'certain'    => $certain,
	);
}

/**
 * The smallest amount, in the store's smallest currency unit, that brings a
 * counted total to a minimum: WooCommerce compares the total rounded to the
 * price decimals; part of what is added may first use up the rest of a fixed
 * cart coupon; and only a share of the remainder may count.
 *
 * @param float $counted    Total the method counts now.
 * @param float $threshold  The method's minimum order amount.
 * @param float $share      Share of an added amount that counts (0 < share <= 1).
 * @param float $used_first Amount the first additions use up before any of them counts.
 * @return float Amount to add, never less than the smallest unit while the minimum is not met.
 */
function khazaf_tools_free_shipping_amount_to_add( $counted, $threshold, $share, $used_first = 0.0 ) {
	$decimals = wc_get_price_decimals();
	$unit     = pow( 10, $decimals );

	if ( round( $counted, $decimals ) >= $threshold ) {
		return 0.0;
	}

	$counts = static function ( $added ) use ( $counted, $share, $used_first, $decimals ) {
		return round( $counted + max( 0.0, $added * $share - $used_first ), $decimals );
	};

	// A threshold may carry more decimals than prices show. What is left is
	// rounded up to the smallest amount the store can charge, never down:
	// "Add 0.00" would tell a shopper who has not qualified that nothing is missing.
	$units = max( 1, (int) ceil( round( ( $threshold - $counted + $used_first ) / $share * $unit, 6 ) ) );

	// WooCommerce rounds the counted total before it compares, so with a
	// partial share one unit less may already be enough.
	while ( $units > 1 && $counts( ( $units - 1 ) / $unit ) >= $threshold ) {
		--$units;
	}

	return $units / $unit;
}

/**
 * Rounds an amount up to the smallest unit the store charges.
 *
 * @param float $amount Amount.
 * @return float
 */
function khazaf_tools_free_shipping_round_up( $amount ) {
	if ( $amount <= 0 ) {
		return 0.0;
	}

	$unit = pow( 10, wc_get_price_decimals() );

	return max( 1, ceil( round( $amount * $unit, 6 ) ) ) / $unit;
}

/**
 * Measures the cart against the free-shipping rules, and keeps the one the
 * shopper is closest to.
 *
 * For each rule, "closest" is the amount to add when the coupons in the cart
 * let it be known. When they do not (a fixed discount per item, a coupon
 * limited to some products), what is left after discounts is the most that
 * can be said, and it is also the least that must be added, since discounts
 * only take from what is added. The bar follows the rule with the smallest of
 * these, and on a tie the one it can give an amount to add for.
 *
 * @return array|null Progress state, or null when no rule applies.
 */
function khazaf_tools_free_shipping_state() {
	$rules = khazaf_tools_free_shipping_rules();
	if ( ! $rules ) {
		return null;
	}

	$cart        = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart : null;
	$count       = 0;
	$offered     = false;
	$needs_items = true;
	$coupon      = false;
	$additions   = array(
		'share'      => 1.0,
		'used_first' => 0.0,
		'certain'    => true,
	);

	if ( $cart ) {
		$count       = $cart->get_cart_contents_count();
		$needs_items = 0 === $count || $cart->needs_shipping();
		$coupon      = khazaf_tools_free_shipping_coupon_applied( $cart );
		$additions   = khazaf_tools_free_shipping_additions( $cart );

		// A coupon, or another free shipping method, may already give free
		// shipping before the threshold: WooCommerce's own answer comes first.
		$offered = $count > 0 && $needs_items && khazaf_tools_free_shipping_offered();
	}

	$chosen = null;

	foreach ( $rules as $rule ) {
		// A minimum that also needs a coupon is reachable by the amount only once a free-shipping coupon is applied.
		if ( 'both' === $rule['requires'] && ! $coupon ) {
			continue;
		}

		$total = $cart ? khazaf_tools_free_shipping_counted_total( $cart, $rule['ignore_discounts'] ) : 0.0;

		if ( $rule['ignore_discounts'] ) {
			$certain   = true;
			$remaining = khazaf_tools_free_shipping_amount_to_add( $total, $rule['min_amount'], 1.0 );
		} elseif ( ! $additions['certain'] ) {
			$certain   = false;
			$remaining = khazaf_tools_free_shipping_round_up( $rule['min_amount'] - $total );
		} elseif ( $additions['share'] <= 0 && $total < $rule['min_amount'] ) {
			// Coupons take everything added, so adding to the cart never reaches this minimum.
			continue;
		} else {
			$certain   = true;
			$remaining = khazaf_tools_free_shipping_amount_to_add( $total, $rule['min_amount'], max( $additions['share'], 0.000001 ), $additions['used_first'] );
		}

		$closer = null === $chosen
			|| $remaining < $chosen['remaining']
			|| ( $remaining === $chosen['remaining'] && $certain && ! $chosen['certain'] );

		if ( $closer ) {
			$chosen = array(
				'rule'      => $rule,
				'total'     => $total,
				'remaining' => $remaining,
				'certain'   => $certain,
			);
		}
	}

	if ( null === $chosen ) {
		return null;
	}

	$threshold = $chosen['rule']['min_amount'];
	$total     = $chosen['total'];
	$remaining = $chosen['remaining'];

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
		// "add": what is left is the amount to add. "after-discounts": it is what
		// the cart lacks after discounts, and the amount to add depends on what is added.
		'measure'   => $chosen['certain'] ? 'add' : 'after-discounts',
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
			if ( isset( $state['measure'] ) && 'after-discounts' === $state['measure'] ) {
				/* translators: %s: amount the cart lacks after coupon discounts to reach the free-shipping minimum, with currency. */
				$message = sprintf( __( '%s left to reach the <strong>free shipping</strong> minimum, after discounts.', 'khazaf-tools' ), wc_price( $state['remaining'] ) );
			} else {
				/* translators: %s: amount left to reach free shipping, with currency. */
				$message = sprintf( __( 'Add %s to get <strong>free shipping</strong>.', 'khazaf-tools' ), wc_price( $state['remaining'] ) );
			}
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
		if ( isset( $state['measure'] ) && 'after-discounts' === $state['measure'] ) {
			/* translators: 1: cart total after coupon discounts, counted toward free shipping. 2: minimum order amount for free shipping. Both include the currency. */
			$valuetext = sprintf( __( '%1$s of %2$s, after discounts', 'khazaf-tools' ), khazaf_tools_plain_price( $now ), khazaf_tools_plain_price( $state['threshold'] ) );
		} else {
			/* translators: 1: cart total counted toward free shipping. 2: minimum order amount for free shipping. Both include the currency. */
			$valuetext = sprintf( __( '%1$s of %2$s', 'khazaf-tools' ), khazaf_tools_plain_price( $now ), khazaf_tools_plain_price( $state['threshold'] ) );
		}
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
