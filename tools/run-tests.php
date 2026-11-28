<?php
/**
 * Logic tests for Khazaf Tools, run inside a real store.
 *
 * Run them with WP-CLI:
 *
 *   wp eval-file wp-content/plugins/khazaf-tools/tools/run-tests.php
 *
 * What it needs: a development site with WooCommerce and Khazaf Tools active
 * and shipping enabled. Never run it on a live store. It creates, and deletes
 * when it ends: one shipping zone for Antarctica with a flat rate and two free
 * shipping methods, a few products, a few coupons, a post and a template part.
 * It changes no setting: the plugin's options, and WooCommerce's setting for
 * sold-out items, are switched through filters for the length of the run.
 *
 * Run it a second time with WooCommerce deactivated and Khazaf Tools still
 * active: it then checks one thing only, that the plugin stays silent and
 * breaks nothing when WooCommerce is not there (a failed update, recovery
 * mode, a command that deactivates it).
 *
 * What it checks:
 *
 *   1. Free shipping. In each case the bar must agree with WooCommerce's own
 *      decision for the same cart: "reached" exactly when WooCommerce offers
 *      its free shipping rate.
 *   2. The riyal sign: markup, position, plain text, spoken text, and where
 *      the sign is allowed to appear.
 *   3. WhatsApp numbers, as people type them.
 *   4. Arabic search.
 *   5. Discounts on products with options.
 *   6. The delivery promise on products that cannot be sent now.
 *   7. Dark mode variables.
 *   8. Business details: nothing shows before a number is written.
 *
 * It prints one line per check and ends with the count. Exit code 0 when
 * every check passed, 1 otherwise. Development tool only: it is left out of
 * the release zip.
 *
 * @package khazaf-tools
 * @author Sultan <https://bysltan.com/themes>
 * @license GPL-2.0-or-later
 */

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.NamingConventions.PrefixAllGlobals -- A command-line tool: it prints plain text to a terminal, and its variables live inside WP-CLI's eval-file function.

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( 1 );
}

if ( ! function_exists( 'khazaf_tools_free_shipping_state' ) ) {
	echo "Khazaf Tools must be active.\n";
	exit( 1 );
}

$results = array(
	'pass' => 0,
	'fail' => 0,
);

$check = static function ( $name, $ok, $detail = '' ) use ( &$results ) {
	++$results[ $ok ? 'pass' : 'fail' ];
	echo ( $ok ? 'PASS  ' : 'FAIL  ' ) . $name . ( '' !== $detail && ! $ok ? '   [' . $detail . ']' : '' ) . "\n";
};

/*
 * Without WooCommerce: every path a storefront request takes through the
 * plugin must end quietly. A call to a WooCommerce function with no guard
 * would be a fatal error on every page of the site.
 */
if ( ! function_exists( 'WC' ) ) {
	echo "Without WooCommerce\n";

	$quiet = static function ( $name, $run ) use ( $check ) {
		try {
			$run();
			$check( $name, true );
		} catch ( Throwable $error ) {
			$check( $name, false, $error->getMessage() . ' in ' . basename( $error->getFile() ) . ':' . $error->getLine() );
		}
	};

	// The riyal option on, since its code runs on every page when it is.
	$with_riyal = static function ( $value ) {
		return array_merge( is_array( $value ) ? $value : array(), array( 'riyal_symbol' => 'yes' ) );
	};
	add_filter( 'option_khazaf_tools_settings', $with_riyal );
	add_filter( 'default_option_khazaf_tools_settings', $with_riyal );

	$quiet(
		'the page head: styles and scripts are enqueued',
		static function () {
			do_action( 'wp_enqueue_scripts' );
		}
	);

	foreach ( array( 'free-shipping-bar', 'delivery-promise', 'whatsapp-button', 'trust-line', 'sticky-add-to-cart', 'color-scheme-toggle' ) as $block_name ) {
		$quiet(
			"the {$block_name} block renders",
			static function () use ( $block_name ) {
				do_blocks( '<!-- wp:khazaf-tools/' . $block_name . ' {"phone":"0501234567","title":"Delivery","details":"Two days","crNumber":"1010000000"} /-->' );
			}
		);
	}

	$quiet(
		'the free-shipping state is empty',
		static function () {
			if ( null !== khazaf_tools_free_shipping_state() ) {
				throw new RuntimeException( 'a state without WooCommerce' );
			}
		}
	);
	$quiet(
		'the free-shipping REST route answers',
		static function () {
			rest_do_request( new WP_REST_Request( 'GET', '/khazaf-tools/v1/free-shipping' ) );
		}
	);
	$quiet(
		'a WhatsApp number is still read',
		static function () {
			if ( '966501234567' !== khazaf_tools_whatsapp_number( '+966 50 123 4567' ) ) {
				throw new RuntimeException( 'the number changed' );
			}
		}
	);
	$quiet(
		'a search runs',
		static function () {
			new WP_Query(
				array(
					's'              => 'دلة',
					'posts_per_page' => 1,
				)
			);
		}
	);
	$quiet(
		'the options WooCommerce would read can be read',
		static function () {
			get_option( 'woocommerce_currency_pos' );
			apply_filters( 'woocommerce_currency_symbol', 'ر.س', 'SAR' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own filter, applied to see that the plugin's callback survives without WooCommerce.
		}
	);

	echo "\n" . $results['pass'] . ' passed, ' . $results['fail'] . " failed.\n";

	exit( $results['fail'] ? 1 : 0 );
}

// The plugin's options for the length of the run, without saving anything.
$options = array();
$forced  = static function ( $value ) use ( &$options ) {
	return array_merge( is_array( $value ) ? $value : array(), $options );
};
add_filter( 'option_khazaf_tools_settings', $forced );
add_filter( 'default_option_khazaf_tools_settings', $forced );

// The riyal sign belongs to storefront requests; WP-CLI is not one, so the
// tests say where it applies through the plugin's own filter.
$riyal_on = false;
add_filter(
	'khazaf_tools_replace_riyal_symbol',
	static function ( $replace ) use ( &$riyal_on ) {
		return null === $riyal_on ? $replace : $riyal_on;
	}
);

$created = array(
	'products' => array(),
	'coupons'  => array(),
	'posts'    => array(),
	'zone'     => null,
);

$make_product = static function ( $name, $price, $changes = array() ) use ( &$created ) {
	$product = new WC_Product_Simple();
	$product->set_name( $name );
	$product->set_regular_price( (string) $price );
	$product->set_status( 'publish' );
	foreach ( $changes as $setter => $value ) {
		$product->{$setter}( $value );
	}
	$created['products'][] = $product->save();

	return $product;
};

try {
	/*
	 * 1. Free shipping.
	 */
	echo "\n1. Free shipping\n";

	wc_load_cart();

	// Antarctica has no zone in any real store, and stores do not ship there.
	add_filter(
		'woocommerce_countries_shipping_countries',
		static function ( $countries ) {
			return array_merge(
				$countries,
				array(
					'AQ' => 'Antarctica',
					'BV' => 'Bouvet Island',
				)
			);
		}
	);

	$zone = new WC_Shipping_Zone();
	$zone->set_zone_name( 'Khazaf Tools tests' );
	$zone->add_location( 'AQ', 'country' );
	$created['zone'] = $zone->save();
	$zone->add_shipping_method( 'flat_rate' );
	$free = $zone->add_shipping_method( 'free_shipping' );

	$method = static function ( $settings, $instance = null ) use ( $free ) {
		update_option(
			'woocommerce_free_shipping_' . ( $instance ? $instance : $free ) . '_settings',
			array_merge(
				array(
					'title'            => 'Free shipping',
					'requires'         => 'min_amount',
					'min_amount'       => '300',
					'ignore_discounts' => 'no',
				),
				$settings
			)
		);
	};

	$customer = WC()->customer;
	$customer->set_shipping_country( 'AQ' );
	$customer->set_shipping_state( '' );
	$customer->set_shipping_postcode( '' );
	$customer->set_billing_country( 'AQ' );

	$big     = $make_product( 'Khazaf Tools test: tray', 265 );
	$small   = $make_product( 'Khazaf Tools test: burner', 55 );
	$virtual = $make_product( 'Khazaf Tools test: voucher', 50, array( 'set_virtual' => true ) );

	$percent = new WC_Coupon();
	$percent->set_code( 'khazaf-tools-test-ten' );
	$percent->set_discount_type( 'percent' );
	$percent->set_amount( 10 );
	$created['coupons'][] = $percent->save();

	$ships_free = new WC_Coupon();
	$ships_free->set_code( 'khazaf-tools-test-free' );
	$ships_free->set_discount_type( 'fixed_cart' );
	$ships_free->set_amount( 0 );
	$ships_free->set_free_shipping( true );
	$created['coupons'][] = $ships_free->save();

	/**
	 * Compares the bar with WooCommerce for the cart as it stands.
	 *
	 * @param string      $name     Case name.
	 * @param string|null $expected The status the bar must have, or null to check agreement only.
	 */
	$case = static function ( $name, $expected = null ) use ( $check ) {
		WC_Cache_Helper::get_transient_version( 'shipping', true );
		foreach ( array_keys( (array) WC()->session->get_session_data() ) as $key ) {
			if ( 0 === strpos( $key, 'shipping_for_package_' ) ) {
				WC()->session->set( $key, null );
			}
		}
		WC()->shipping()->load_shipping_methods();
		WC()->cart->calculate_totals();
		WC()->shipping()->reset_shipping();
		WC()->shipping()->calculate_shipping( WC()->cart->get_shipping_packages() );

		$offered = false;
		foreach ( WC()->shipping()->get_packages() as $package ) {
			foreach ( $package['rates'] as $rate ) {
				$offered = $offered || 'free_shipping' === $rate->get_method_id();
			}
		}

		khazaf_tools_free_shipping_rule( true );
		$state  = khazaf_tools_free_shipping_state();
		$status = $state ? $state['status'] : 'none';

		// "reached" must mean WooCommerce offers the rate. "progress" and "empty"
		// must mean it does not. With no bar at all, there is nothing to contradict.
		$agrees = ( 'reached' === $status ) ? $offered : ( in_array( $status, array( 'progress', 'empty' ), true ) ? ! $offered : true );
		$as_set = null === $expected || $expected === $status;

		$check( $name, $agrees && $as_set, 'bar: ' . $status . ', WooCommerce offers free shipping: ' . ( $offered ? 'yes' : 'no' ) . ( null === $expected ? '' : ', expected: ' . $expected ) );

		return $state;
	};

	$method( array() );
	WC()->cart->empty_cart();
	$case( 'empty cart', 'empty' );

	WC()->cart->add_to_cart( $big->get_id(), 1 );
	$case( 'one product under the threshold' );

	WC()->cart->add_to_cart( $small->get_id(), 1 );
	$case( 'two products around the threshold' );

	WC()->cart->apply_coupon( $percent->get_code() );
	$case( 'a 10% coupon, discounts counted' );

	$method( array( 'ignore_discounts' => 'yes' ) );
	$case( 'the same cart, threshold applied before the discount' );

	$method( array() );
	WC()->cart->remove_coupons();
	WC()->cart->set_quantity( key( WC()->cart->get_cart() ), 3 );
	$case( 'well over the threshold', 'reached' );

	$method( array( 'requires' => 'either' ) );
	WC()->cart->empty_cart();
	WC()->cart->add_to_cart( $small->get_id(), 1 );
	WC()->cart->apply_coupon( $ships_free->get_code() );
	$case( 'amount or coupon: a small cart with a free-shipping coupon', 'reached' );

	WC()->cart->remove_coupons();
	$case( 'amount or coupon: the same cart without the coupon', 'progress' );

	// Amount AND coupon: once a free-shipping coupon is applied, the amount
	// alone reaches the method, so the bar counts toward its minimum. Without
	// the coupon, no amount reaches it, and there is no bar. (In 1.0.0 the
	// bar stayed out of this method even with the coupon applied.)
	$method( array( 'requires' => 'both' ) );
	WC()->cart->apply_coupon( $ships_free->get_code() );
	$case( 'amount and coupon, coupon applied: the bar counts toward the minimum', 'progress' );
	WC()->cart->remove_coupons();
	$case( 'amount and coupon, no coupon: no bar', 'none' );

	$method( array( 'requires' => 'coupon' ) );
	$case( 'coupon only: no bar', 'none' );

	$method( array( 'requires' => '' ) );
	$case( 'free shipping without conditions: no bar', 'none' );

	$method( array() );
	WC()->cart->empty_cart();
	WC()->cart->add_to_cart( $virtual->get_id(), 1 );
	$case( 'a cart that needs no shipping', 'not-needed' );

	WC()->cart->empty_cart();
	WC()->cart->add_to_cart( $big->get_id(), 1 );
	$customer->set_shipping_country( 'BV' );
	$case( 'a shopper outside the zone' );
	$customer->set_shipping_country( 'AQ' );

	// A threshold a fraction of a cent above the cart: the bar must not say "Add 0.00".
	WC()->cart->calculate_totals();
	$method( array( 'min_amount' => (string) ( (float) WC()->cart->get_displayed_subtotal() + 0.004 ) ) );
	$state = $case( 'a threshold 0.004 above the cart', 'progress' );
	$unit  = 1 / pow( 10, wc_get_price_decimals() );
	$check( 'what is left is rounded up to the smallest amount', $state && abs( $state['remaining'] - $unit ) < 0.0000001, 'remaining: ' . ( $state ? $state['remaining'] : 'none' ) );
	$check( 'a cart short of the threshold does not fill the bar', $state && $state['percent'] < 100, 'percent: ' . ( $state ? $state['percent'] : 'none' ) );

	$method( array( 'min_amount' => (string) ( (float) WC()->cart->get_displayed_subtotal() + $unit ) ) );
	$state = $case( 'a threshold one cent above the cart', 'progress' );
	$check( 'one cent short: the bar is not full', $state && $state['percent'] < 100, 'percent: ' . ( $state ? $state['percent'] : 'none' ) );

	/*
	 * Free shipping before the threshold, through a second "Free shipping"
	 * method in the same zone. WooCommerce offers its rate, and the shopper
	 * must hear the same from the block and from the route it calls.
	 */
	$surfaces = static function () {
		$rest = rest_do_request( new WP_REST_Request( 'GET', '/khazaf-tools/v1/free-shipping' ) )->get_data();
		$html = do_blocks( '<!-- wp:khazaf-tools/free-shipping-bar /-->' );

		return array(
			'block' => preg_match( '/\bis-(empty|progress|reached|not-needed)\b/', $html, $found ) ? $found[1] : 'none',
			'rest'  => is_array( $rest ) && isset( $rest['status'] ) ? $rest['status'] : 'none',
		);
	};
	$said     = static function ( $name, $expected ) use ( $check, $surfaces ) {
		$shown = $surfaces();
		$check( $name . ': the block and the REST route agree', array( $expected, $expected ) === array( $shown['block'], $shown['rest'] ), wp_json_encode( $shown ) );
	};

	$cup    = $make_product( 'Khazaf Tools test: cup', 47.83 );
	$second = $zone->add_shipping_method( 'free_shipping' );
	$method( array(), $free );
	$method(
		array(
			'requires'   => 'coupon',
			'min_amount' => '',
		),
		$second
	);
	WC()->cart->empty_cart();
	WC()->cart->add_to_cart( $cup->get_id(), 1 );
	WC()->cart->apply_coupon( $ships_free->get_code() );
	$state = $case( 'a coupon-only method beside the threshold, coupon applied', 'reached' );
	$said( 'a coupon-only method beside the threshold, coupon applied', 'reached' );

	// The bar is full there, and a screen reader must not hear "47.83 of 300".
	$view = $state ? khazaf_tools_free_shipping_view( $state ) : null;
	$check( 'qualified below the threshold: the progress value is the maximum', $view && (float) $view['now'] === (float) $view['max'], $view ? $view['now'] . ' of ' . $view['max'] : 'no view' );
	$check( 'qualified below the threshold: the value text says the order qualifies', $view && trim( wp_strip_all_tags( $view['message'] ) ) === $view['valuetext'], $view ? $view['valuetext'] : 'no view' );

	WC()->cart->remove_coupons();
	$case( 'a coupon-only method beside the threshold, no coupon', 'progress' );
	$said( 'a coupon-only method beside the threshold, no coupon', 'progress' );

	$method(
		array(
			'requires'   => 'either',
			'min_amount' => '500',
		),
		$second
	);
	WC()->cart->apply_coupon( $ships_free->get_code() );
	$case( 'amount OR coupon at 500 beside a threshold of 300, coupon applied', 'reached' );
	$said( 'amount OR coupon at 500 beside a threshold of 300, coupon applied', 'reached' );

	WC()->cart->remove_coupons();
	$case( 'amount OR coupon at 500 beside a threshold of 300, no coupon', 'progress' );
	$said( 'amount OR coupon at 500 beside a threshold of 300, no coupon', 'progress' );

	WC()->cart->empty_cart();

	/*
	 * Two minimums that count the cart differently. A: 100, after coupon
	 * discounts. B: 110, before them. A cart of 95 with a fixed coupon of 20
	 * counts 75 for A (25 left) and 95 for B (15 left). Adding 15 reaches B,
	 * so the bar must say 15 and fill once 15 is added. In 1.0.0 it
	 * followed the smaller minimum alone, A, and said 25.
	 *
	 * The amounts below are the prices as entered. A store whose prices
	 * include tax would otherwise take its own tax off them for this
	 * shopper, who is outside its country, so they are kept as entered for
	 * these cases, through WooCommerce's filter, without saving a setting.
	 */
	add_filter( 'woocommerce_adjust_non_base_location_prices', '__return_false' );
	$lamp   = $make_product( 'Khazaf Tools test: lamp', 95 );
	$bowl   = $make_product( 'Khazaf Tools test: bowl', 15 );
	$spoon  = $make_product( 'Khazaf Tools test: spoon', 14.99 );
	$twenty = new WC_Coupon();
	$twenty->set_code( 'khazaf-tools-test-twenty' );
	$twenty->set_discount_type( 'fixed_cart' );
	$twenty->set_amount( 20 );
	$created['coupons'][] = $twenty->save();

	$after_100  = array(
		'requires'         => 'min_amount',
		'min_amount'       => '100',
		'ignore_discounts' => 'no',
	);
	$before_110 = array(
		'requires'         => 'min_amount',
		'min_amount'       => '110',
		'ignore_discounts' => 'yes',
	);
	$off        = array(
		'requires'   => 'coupon',
		'min_amount' => '',
	);
	$amount_is  = static function ( $state, $amount ) {
		return $state && abs( (float) $state['remaining'] - $amount ) < 0.0000001;
	};
	$shown      = static function ( $state ) {
		return 'remaining: ' . ( $state ? $state['remaining'] . ', threshold: ' . $state['threshold'] . ', counted: ' . $state['total'] . ', percent: ' . $state['percent'] : 'none' );
	};
	$lamp_cart  = static function () use ( $lamp, $twenty ) {
		WC()->cart->empty_cart();
		WC()->cart->add_to_cart( $lamp->get_id(), 1 );
		WC()->cart->apply_coupon( $twenty->get_code() );
	};

	foreach ( array( 'after-discount minimum listed first' => array( $after_100, $before_110 ), 'before-discount minimum listed first' => array( $before_110, $after_100 ) ) as $label => $order ) {
		$method( $order[0], $free );
		$method( $order[1], $second );

		$lamp_cart();
		$state = $case( $label . ': 95 less a coupon of 20', 'progress' );
		$check( $label . ': 15 left, not 25', $amount_is( $state, 15 ), $shown( $state ) );
		$check( $label . ': the bar measures the minimum of 110 before discounts', $state && 110.0 === (float) $state['threshold'] && 95.0 === (float) $state['total'] && $state['percent'] < 100, $shown( $state ) );
		$said( $label . ': 95 less a coupon of 20', 'progress' );

		WC()->cart->add_to_cart( $spoon->get_id(), 1 );
		$state = $case( $label . ': 14.99 added, one cent short', 'progress' );
		$check( $label . ': 0.01 left', $amount_is( $state, 0.01 ), $shown( $state ) );

		$lamp_cart();
		WC()->cart->add_to_cart( $bowl->get_id(), 1 );
		$state = $case( $label . ': 15 added, WooCommerce offers free shipping', 'reached' );
		$check( $label . ': the bar is full', $state && 100 === (int) $state['percent'], $shown( $state ) );
		$said( $label . ': 15 added', 'reached' );
	}

	$method( $after_100, $free );
	$method( $off, $second );
	$lamp_cart();
	$state = $case( 'only the minimum of 100 after discounts: 95 less 20', 'progress' );
	$check( 'only the minimum of 100 after discounts: 25 left', $amount_is( $state, 25 ), $shown( $state ) );

	$method( $off, $free );
	$method( $before_110, $second );
	$lamp_cart();
	$state = $case( 'only the minimum of 110 before discounts: 95 less 20', 'progress' );
	$check( 'only the minimum of 110 before discounts: 15 left', $amount_is( $state, 15 ), $shown( $state ) );

	/*
	 * A 10% coupon also takes 10% of what is added, so a cart that counts 90
	 * toward 100 needs 11.11 more, not 10: WooCommerce counts 111.11 less
	 * 11.11, which is 100.00. And 11.10 more counts 99.99.
	 */
	$five    = $make_product( 'Khazaf Tools test: lid', 5 );
	$eleven  = $make_product( 'Khazaf Tools test: saucer', 11.11 );
	$shorter = $make_product( 'Khazaf Tools test: napkin', 11.10 );
	$method( $after_100, $free );
	$method( $off, $second );
	$percent_cart = static function () use ( $lamp, $five, $percent ) {
		WC()->cart->empty_cart();
		WC()->cart->add_to_cart( $lamp->get_id(), 1 );
		WC()->cart->add_to_cart( $five->get_id(), 1 );
		WC()->cart->apply_coupon( $percent->get_code() );
	};
	$percent_cart();
	$state = $case( 'a 10% coupon on 100, minimum of 100 after discounts', 'progress' );
	$check( 'a 10% coupon: 11.11 left, not 10', $amount_is( $state, 11.11 ), $shown( $state ) );
	WC()->cart->add_to_cart( $shorter->get_id(), 1 );
	$state = $case( 'a 10% coupon: 11.10 added, one cent short', 'progress' );
	$check( 'a 10% coupon: 11.10 added, 0.01 left', $amount_is( $state, 0.01 ), $shown( $state ) );
	$percent_cart();
	WC()->cart->add_to_cart( $eleven->get_id(), 1 );
	$case( 'a 10% coupon: 11.11 added, WooCommerce offers free shipping', 'reached' );

	/*
	 * A fixed cart coupon of 100 on a cart of 95 is not used up: the next 5
	 * added go to it before anything counts. With a minimum of 20 after
	 * discounts, the bar must say 25, then 5 once 20 is added, and qualify
	 * once those 5 are added. Before this fix it said 20.
	 */
	$cloth   = $make_product( 'Khazaf Tools test: cloth', 20 );
	$hundred = new WC_Coupon();
	$hundred->set_code( 'khazaf-tools-test-hundred' );
	$hundred->set_discount_type( 'fixed_cart' );
	$hundred->set_amount( 100 );
	$created['coupons'][] = $hundred->save();
	$method(
		array(
			'requires'         => 'min_amount',
			'min_amount'       => '20',
			'ignore_discounts' => 'no',
		),
		$free
	);
	$method( $off, $second );
	WC()->cart->empty_cart();
	WC()->cart->add_to_cart( $lamp->get_id(), 1 );
	WC()->cart->apply_coupon( $hundred->get_code() );
	$state = $case( 'a coupon of 100 on 95, minimum of 20 after discounts', 'progress' );
	$check( 'a coupon of 100 on 95: 25 left, the coupon\'s last 5 first', $amount_is( $state, 25 ) && 'add' === $state['measure'], $shown( $state ) );
	WC()->cart->add_to_cart( $cloth->get_id(), 1 );
	$state = $case( 'a coupon of 100: 20 added', 'progress' );
	$check( 'a coupon of 100: 20 added, 5 left', $amount_is( $state, 5 ), $shown( $state ) );
	WC()->cart->add_to_cart( $five->get_id(), 1 );
	$case( 'a coupon of 100: 5 more added, WooCommerce offers free shipping', 'reached' );
	$said( 'a coupon of 100: 5 more added', 'reached' );

	/*
	 * A fixed discount of 20 per item: what an addition counts depends on what
	 * is added (an item of 25 counts 5), so the bar cannot promise an amount to
	 * add. It says what is left after discounts: 25 on 95 less 20, then 20 once
	 * an item of 25 is added. An item of 45 then reaches the minimum of 100.
	 */
	$jug      = $make_product( 'Khazaf Tools test: jug', 25 );
	$tray     = $make_product( 'Khazaf Tools test: small tray', 45 );
	$per_item = new WC_Coupon();
	$per_item->set_code( 'khazaf-tools-test-per-item' );
	$per_item->set_discount_type( 'fixed_product' );
	$per_item->set_amount( 20 );
	$created['coupons'][] = $per_item->save();
	$method( $after_100, $free );
	$method( $off, $second );
	WC()->cart->empty_cart();
	WC()->cart->add_to_cart( $lamp->get_id(), 1 );
	WC()->cart->apply_coupon( $per_item->get_code() );
	$state = $case( '20 off each item on 95, minimum of 100 after discounts', 'progress' );
	$check( '20 off each item: 25 left after discounts, no amount to add promised', $amount_is( $state, 25 ) && 'after-discounts' === $state['measure'], $shown( $state ) . ', measure: ' . ( $state ? $state['measure'] : 'none' ) );
	$view = $state ? khazaf_tools_free_shipping_view( $state ) : null;
	$said_text = $view ? trim( html_entity_decode( wp_strip_all_tags( $view['message'] ), ENT_QUOTES, 'UTF-8' ) ) : '';
	/* translators: Same string as in includes/free-shipping.php. */
	$expected  = trim( html_entity_decode( wp_strip_all_tags( sprintf( __( '%s left to reach the <strong>free shipping</strong> minimum, after discounts.', 'khazaf-tools' ), wc_price( 25 ) ) ), ENT_QUOTES, 'UTF-8' ) );
	$check( '20 off each item: the message says what is left after discounts', '' !== $said_text && $expected === $said_text, $said_text );
	/* translators: Same string as in includes/free-shipping.php. */
	$heard = sprintf( __( '%1$s of %2$s, after discounts', 'khazaf-tools' ), khazaf_tools_plain_price( 75 ), khazaf_tools_plain_price( 100 ) );
	$check( '20 off each item: the screen reader hears the same measure', $view && $heard === $view['valuetext'], $view ? $view['valuetext'] : 'no view' );
	WC()->cart->add_to_cart( $jug->get_id(), 1 );
	$state = $case( '20 off each item: an item of 25 added', 'progress' );
	$check( '20 off each item: an item of 25 counts 5, 20 left after discounts', $amount_is( $state, 20 ), $shown( $state ) );
	WC()->cart->add_to_cart( $tray->get_id(), 1 );
	$case( '20 off each item: an item of 45 added, WooCommerce offers free shipping', 'reached' );

	remove_filter( 'woocommerce_adjust_non_base_location_prices', '__return_false' );
	WC()->cart->empty_cart();

	/*
	 * 2. The riyal sign.
	 */
	echo "\n2. The riyal sign\n";

	$sign = "\u{20C1}";

	$check( 'WP-CLI is not a storefront request', false === khazaf_tools_riyal_on_storefront() );

	$options['riyal_symbol'] = 'no';
	$riyal_on                = true;
	$check( 'off by default: the WooCommerce symbol stays', false === strpos( wc_price( 10, array( 'currency' => 'SAR' ) ), $sign ) );

	$options['riyal_symbol'] = 'yes';
	$html                    = wc_price( 2950, array( 'currency' => 'SAR' ) );

	$check( 'on: the price carries the sign', false !== strpos( $html, $sign ) );
	$check( 'the sign is named for screen readers', false !== strpos( $html, 'role="img"' ) && false !== strpos( $html, 'aria-label="' . esc_attr__( 'Riyal', 'khazaf-tools' ) . '"' ) );
	$check( 'the sign is named once', 1 === substr_count( $html, 'class="khazaf-tools-riyal"' ) );
	$check( 'the price reads left to right even without <bdi>', false !== strpos( $html, '<span class="woocommerce-Price-amount amount" dir="ltr">' ) );
	$check( 'other currencies are left alone', false === strpos( wc_price( 10, array( 'currency' => 'USD' ) ), $sign ) );

	if ( 'SAR' === get_option( 'woocommerce_currency' ) ) {
		$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
		$check( 'the sign comes before the number, with a space', 1 === preg_match( '/^\x{20C1}\x{00A0}[0-9]/u', $text ), $text );
		$check( 'the currency position is overridden', 'left_space' === get_option( 'woocommerce_currency_pos' ) );

		$plain = html_entity_decode( wc_price( 2950, array( 'in_span' => false ) ), ENT_QUOTES, 'UTF-8' );
		$check(
			'as plain text: ' . ( is_rtl() ? 'number first, then a right-to-left mark and the sign' : 'sign first' ),
			is_rtl() ? 1 === preg_match( '/^[0-9].*\x{00A0}\x{200F}\x{20C1}$/u', $plain ) : 0 === strpos( $plain, $sign ),
			$plain
		);

		$sale = wc_format_sale_price( 3400, 2950 );
		$read = implode( ' ', array_map( 'wp_strip_all_tags', preg_match_all( '#<span class="screen-reader-text">(.*?)</span>#s', $sale, $found ) ? $found[1] : array() ) );
		$check( 'a discounted price is read with the word, after the number', false === strpos( $read, $sign ) && 1 === preg_match( '/[0-9]\s*' . preg_quote( __( 'Riyal', 'khazaf-tools' ), '/' ) . '/u', html_entity_decode( $read, ENT_QUOTES, 'UTF-8' ) ), $read );
		$check( 'the price for attributes says the word after the number', 1 === preg_match( '/^[0-9][0-9.,]*\s' . preg_quote( __( 'Riyal', 'khazaf-tools' ), '/' ) . '$/u', khazaf_tools_plain_price( 50 ) ), khazaf_tools_plain_price( 50 ) );
	} else {
		echo "      (store currency is not SAR: position and speech checks skipped)\n";
	}

	$riyal_on = null;
	apply_filters( 'woocommerce_allow_switching_email_locale', true );
	$check( 'an email in progress is noticed', 1 === khazaf_tools_riyal_email_depth() );
	do_action( 'wp_mail_failed', new WP_Error( 'test', 'test' ) );
	$check( 'an email that failed is forgotten', 0 === khazaf_tools_riyal_email_depth() );
	apply_filters( 'woocommerce_allow_switching_email_locale', true );
	apply_filters( 'woocommerce_allow_restoring_email_locale', true );
	$check( 'an email that ended is forgotten', 0 === khazaf_tools_riyal_email_depth() );

	// Action Scheduler runs WooCommerce's background work, from WP-Cron or from
	// a request to admin-ajax.php with no referrer. WP-CLI cannot be left out
	// of the decision, so the test reads the background check itself, inside
	// the queue's hook without running the queue.
	$has_check = function_exists( 'khazaf_tools_riyal_background_task' );
	$check( 'outside the queue, no background work is noticed', $has_check && ! khazaf_tools_riyal_background_task(), $has_check ? 'noticed' : 'no background check' );
	$GLOBALS['wp_current_filter'][] = 'action_scheduler_run_queue';
	$in_queue                       = $has_check && khazaf_tools_riyal_background_task();
	array_pop( $GLOBALS['wp_current_filter'] );
	$check( 'inside Action Scheduler\'s queue, the WooCommerce symbol stays', $in_queue, $has_check ? 'not noticed' : 'no background check' );

	$options['riyal_symbol'] = 'no';

	/*
	 * 3. WhatsApp numbers.
	 */
	echo "\n3. WhatsApp numbers\n";

	$code = khazaf_tools_calling_code();
	$check( 'the store country has a calling code', '' !== $code, 'none found' );

	if ( '' !== $code ) {
		$number = $code . '501234567';
		$typed  = array(
			'+' . $code . ' 0501234567'  => 'a zero left in after the country code',
			'00' . $code . '501234567'   => 'the 00 prefix',
			'0501234567'                 => 'the local form',
			'+' . $code . '-50-123-4567' => 'dashes',
		);

		foreach ( $typed as $input => $label ) {
			$check( $label . ': ' . $input, khazaf_tools_whatsapp_number( $input ) === $number, khazaf_tools_whatsapp_number( $input ) );
		}

		// In 1.0.0 a number typed without its zero and without a country code
		// (501234567) opened wa.me/501234567, a number in no country.
		foreach ( array( '501234567', '50 123 4567' ) as $input ) {
			$reading = khazaf_tools_whatsapp_reading( $input );
			$check( 'without the zero: ' . $input . ' gives the store country\'s number', $number === $reading['number'] && $reading['code_added'], wp_json_encode( $reading ) );
		}
		$reading = khazaf_tools_whatsapp_reading( '+' . $code . ' 50 123 4567' );
		$check( 'a number with its code is not said to have had one added', $number === $reading['number'] && ! $reading['code_added'], wp_json_encode( $reading ) );

		$arabic  = str_replace( array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' ), array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' ), '0501234567' );
		$persian = str_replace( array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' ), array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ), '+' . $code . '501234567' );
		$check( 'Arabic digits, local form', khazaf_tools_whatsapp_number( $arabic ) === $number, khazaf_tools_whatsapp_number( $arabic ) );
		$check( 'Persian digits, international form', khazaf_tools_whatsapp_number( $persian ) === $number, khazaf_tools_whatsapp_number( $persian ) );
	}

	$check( 'another country is left as typed', '447700900123' === khazaf_tools_whatsapp_number( '+44 7700 900123' ) );
	if ( '971' !== $code ) {
		$check( 'another country with its code and no +: left as typed', '971501234567' === khazaf_tools_whatsapp_number( '971 50 123 4567' ), khazaf_tools_whatsapp_number( '971 50 123 4567' ) );
	}

	// Italian numbers keep their zero after the country code: +39 06 is Rome.
	$in_italy = static function () {
		return 'IT';
	};
	add_filter( 'pre_option_woocommerce_default_country', $in_italy );
	$check( 'a store in Italy has the calling code 39', '39' === khazaf_tools_calling_code(), khazaf_tools_calling_code() );
	foreach (
		array(
			'+39 06 1234 5678'  => '390612345678',
			'06 1234 5678'      => '390612345678',
			'0039 06 1234 5678' => '390612345678',
			'+39 347 123 4567'  => '393471234567',
			'347 123 4567'      => '393471234567',
		) as $input => $expected
	) {
		$check( 'Italy: ' . $input . ' gives ' . $expected, $expected === khazaf_tools_whatsapp_number( $input ), khazaf_tools_whatsapp_number( $input ) );
	}
	remove_filter( 'pre_option_woocommerce_default_country', $in_italy );
	$check( 'too short: no button', '' === khazaf_tools_whatsapp_number( '123456' ), khazaf_tools_whatsapp_number( '123456' ) );
	$check( 'more than 15 digits: no button', '' === khazaf_tools_whatsapp_number( '1234567890123456789012345' ) );
	$check( 'not a number: no button', '' === khazaf_tools_whatsapp_number( 'call us' ) );

	// The prefilled message. In 1.0.0 its line breaks were lost: esc_url()
	// removes %0A from a link.
	$whatsapp_link = static function ( $message ) {
		$html = do_blocks(
			'<!-- wp:khazaf-tools/whatsapp-button ' . wp_json_encode(
				array(
					'phone'   => '+966 50 123 4567',
					'message' => $message,
				)
			) . ' /-->'
		);

		return preg_match( '/href="([^"]*)"/', $html, $match ) ? html_entity_decode( $match[1], ENT_QUOTES ) : '';
	};
	$link = $whatsapp_link( "مرحبًا\r\nأريد أن أسأل عن طلب" );
	$check( 'the message keeps its line break', false !== strpos( $link, '%0A' ) && false === strpos( $link, '%0D' ), $link );
	$check( 'the link carries the message as written', "مرحبًا\nأريد أن أسأل عن طلب" === rawurldecode( (string) substr( $link, (int) strpos( $link, '?text=' ) + 6 ) ), $link );
	$link = $whatsapp_link( 'A & B "quoted" <b>' );
	$check( 'quotes, & and < stay inside the message', 0 === strpos( $link, 'https://wa.me/966501234567?text=' ) && 'A & B "quoted"' === rawurldecode( substr( $link, strlen( 'https://wa.me/966501234567?text=' ) ) ), $link );

	/*
	 * 4. Arabic search.
	 */
	echo "\n4. Arabic search\n";

	$check( 'folding drops diacritics and the tatweel', 'دله' === khazaf_tools_arabic_fold( 'دَلّـة' ), khazaf_tools_arabic_fold( 'دَلّـة' ) );
	$check( 'folding unifies the alef forms', 'اضاءه' === khazaf_tools_arabic_fold( 'إضاءة' ), khazaf_tools_arabic_fold( 'إضاءة' ) );
	$check( 'folding unifies yeh and alef maqsura', 'قطني' === khazaf_tools_arabic_fold( 'قطنى' ) );

	$dallah = $make_product( 'دلّة اختبار خزف النحاسية', 100 );

	$find = static function ( $words ) use ( $dallah ) {
		$query = new WP_Query(
			array(
				's'              => $words,
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 5,
				'fields'         => 'ids',
			)
		);

		return in_array( $dallah->get_id(), $query->posts, true ) ? array_search( $dallah->get_id(), $query->posts, true ) + 1 : 0;
	};

	$options['arabic_search'] = 'no';
	$check( 'off: «دلة اختبار خزف» does not find «دلّة اختبار خزف»', 0 === $find( 'دلة اختبار خزف' ) );
	$check( 'off: the exact words still find it', 1 === $find( 'دلّة اختبار خزف' ) );

	$options['arabic_search'] = 'yes';
	$check( 'on: «دلة اختبار خزف» finds it, first', 1 === $find( 'دلة اختبار خزف' ), 'position: ' . $find( 'دلة اختبار خزف' ) );
	$check( 'on: «دله اختبار خزف النحاسيه» finds it', 1 === $find( 'دله اختبار خزف النحاسيه' ) );
	$check( 'on: the exact words still find it', 1 === $find( 'دلّة اختبار خزف' ) );
	$check( 'on: other words still find nothing', 0 === $find( 'كلمة لا توجد في أي منتج قطعًا' ) );
	$check( 'on: a search that excludes a word is left to WordPress', 0 === $find( 'دلة -خزف' ) );

	// Posts and pages are searched too, and only in the columns the search asks for.
	$post_id            = wp_insert_post(
		array(
			'post_type'    => 'post',
			'post_status'  => 'publish',
			'post_title'   => 'Khazaf Tools test: a post',
			'post_content' => 'نص عن دلّة اختبار خزف النحاسية.',
		)
	);
	$created['posts'][] = $post_id;
	$in_post            = static function ( $columns ) use ( $post_id ) {
		$query = new WP_Query(
			array_merge(
				array(
					's'              => 'دلة اختبار خزف',
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'posts_per_page' => 20,
					'fields'         => 'ids',
				),
				$columns ? array( 'search_columns' => $columns ) : array()
			)
		);

		return in_array( $post_id, $query->posts, true );
	};

	$check( 'on: a post is found by the words in its text', $in_post( array() ) );
	$check( 'on: a search in the text alone finds it', $in_post( array( 'post_content' ) ) );
	$check( 'on: a search in the titles alone does not look in the text', ! $in_post( array( 'post_title' ) ) );

	$options['arabic_search'] = 'no';

	/*
	 * 5. Discounts on products with options.
	 */
	echo "\n5. Discounts on products with options\n";

	$variable = new WC_Product_Variable();
	$variable->set_name( 'Khazaf Tools test: dallah' );
	$variable->set_status( 'publish' );
	$attribute = new WC_Product_Attribute();
	$attribute->set_name( 'Size' );
	$attribute->set_options( array( 'Small', 'Large' ) );
	$attribute->set_visible( true );
	$attribute->set_variation( true );
	$variable->set_attributes( array( $attribute ) );
	$created['products'][] = $variable->save();

	$variation = static function ( $size, $regular, $sale ) use ( $variable, &$created ) {
		$item = new WC_Product_Variation();
		$item->set_parent_id( $variable->get_id() );
		$item->set_attributes( array( 'size' => $size ) );
		$item->set_regular_price( (string) $regular );
		if ( null !== $sale ) {
			$item->set_sale_price( (string) $sale );
		}
		$item->set_status( 'publish' );
		$created['products'][] = $item->save();

		return $item;
	};

	$small_one = $variation( 'Small', 420, 365 );
	$large_one = $variation( 'Large', 590, null );
	WC_Product_Variable::sync( $variable->get_id() );
	wc_delete_product_transients( $variable->get_id() );

	$price_of = static function () use ( $variable ) {
		wc_delete_product_transients( $variable->get_id() );
		$fresh = wc_get_product( $variable->get_id() );

		return $fresh->get_price_html();
	};

	$options['variable_discount'] = 'no';
	$check( 'off: WooCommerce shows a range with no regular price', false === strpos( $price_of(), '<del' ) );

	// The numbers as this store displays them, with or without tax.
	$displayed = static function ( $product, $price ) {
		return number_format( (float) wc_get_price_to_display( $product, array( 'price' => $price ) ), wc_get_price_decimals(), wc_get_price_decimal_separator(), wc_get_price_thousand_separator() );
	};

	$options['variable_discount'] = 'yes';
	$shown                        = $price_of();
	$check(
		'on: the cheapest option is shown with its own regular price',
		false !== strpos( $shown, '<del' )
			&& false !== strpos( $shown, $displayed( $small_one, 420 ) )
			&& false !== strpos( $shown, $displayed( $small_one, 365 ) )
			&& false === strpos( $shown, $displayed( $large_one, 590 ) ),
		wp_strip_all_tags( $shown )
	);

	// "From" goes with the price asked now, inside <ins>, after the struck-through one.
	/* translators: %s: the price of a product's cheapest option. */
	$from_word = trim( sprintf( __( 'From %s', 'khazaf-tools' ), '' ) );
	$check(
		'on: "From" sits with the current price, after the regular one',
		1 === preg_match( '#<del[^>]*>.*</del>.*<ins[^>]*>\\s*' . preg_quote( $from_word, '#' ) . '#us', $shown ),
		wp_strip_all_tags( $shown )
	);

	// Now the discounted option is the dearer one: the cheapest is not discounted.
	$small_one->set_sale_price( '' );
	$small_one->save();
	$large_one->set_sale_price( '500' );
	$large_one->save();
	WC_Product_Variable::sync( $variable->get_id() );
	$check( 'on: when the cheapest option is not discounted, the range stays', false === strpos( $price_of(), '<del' ), wp_strip_all_tags( $price_of() ) );

	// Options a shopper cannot buy are passed over: the shown option must be
	// in stock or take backorders. Each row: regular price, sale price, stock status.
	$make_variable = static function ( $name, $rows ) use ( &$created ) {
		$product   = new WC_Product_Variable();
		$attribute = new WC_Product_Attribute();
		$attribute->set_name( 'Size' );
		$attribute->set_options( array_keys( $rows ) );
		$attribute->set_visible( true );
		$attribute->set_variation( true );
		$product->set_name( $name );
		$product->set_status( 'publish' );
		$product->set_attributes( array( $attribute ) );
		$created['products'][] = $product->save();

		$items = array();
		foreach ( $rows as $size => $row ) {
			$item = new WC_Product_Variation();
			$item->set_parent_id( $product->get_id() );
			$item->set_attributes( array( 'size' => $size ) );
			$item->set_regular_price( (string) $row[0] );
			if ( null !== $row[1] ) {
				$item->set_sale_price( (string) $row[1] );
			}
			$item->set_stock_status( $row[2] );
			$item->set_status( 'publish' );
			$created['products'][] = $item->save();
			$items[ $size ]        = $item;
		}

		WC_Product_Variable::sync( $product->get_id() );

		return array( $product->get_id(), $items );
	};
	$price_html    = static function ( $product_id ) {
		wc_delete_product_transients( $product_id );

		return wc_get_product( $product_id )->get_price_html();
	};

	$hide_sold_out = 'no';
	$hiding        = static function () use ( &$hide_sold_out ) {
		return $hide_sold_out;
	};
	add_filter( 'pre_option_woocommerce_hide_out_of_stock_items', $hiding );

	$options['variable_discount'] = 'yes';

	// One product per setting: WooCommerce keeps a product's option prices for
	// the rest of the request, and the setting never changes within one.
	foreach ( array( 'no', 'yes' ) as $hide_sold_out ) {
		list( $sold_out_cheapest ) = $make_variable(
			'Khazaf Tools test: cheapest option sold out',
			array(
				'Small' => array( 420, 365, 'outofstock' ),
				'Large' => array( 590, null, 'instock' ),
			)
		);
		$shown                     = $price_html( $sold_out_cheapest );
		$check( "on: the cheapest option is sold out and the next is not discounted (hide sold-out items: {$hide_sold_out}): WooCommerce's price stays", false === strpos( $shown, '<del' ), wp_strip_all_tags( $shown ) );
	}
	$hide_sold_out = 'no';

	foreach ( array( 'instock', 'onbackorder' ) as $status ) {
		list( $next_one, $items ) = $make_variable(
			'Khazaf Tools test: next option ' . $status,
			array(
				'Small'  => array( 300, null, 'outofstock' ),
				'Medium' => array( 420, 365, $status ),
				'Large'  => array( 590, null, 'instock' ),
			)
		);
		$shown                    = $price_html( $next_one );
		$check(
			"on: the cheapest option is sold out: the next one ({$status}) is shown, with its own regular price",
			false !== strpos( $shown, '<del' )
				&& false !== strpos( $shown, $displayed( $items['Medium'], 420 ) )
				&& false !== strpos( $shown, $displayed( $items['Medium'], 365 ) )
				&& false === strpos( $shown, $displayed( $items['Small'], 300 ) ),
			wp_strip_all_tags( $shown )
		);
	}

	remove_filter( 'pre_option_woocommerce_hide_out_of_stock_items', $hiding );

	// WooCommerce's sale badge block beside "~~100~~ From 90": the badge must
	// take the shown option's discount, not the largest one among the options.
	list( $badged ) = $make_variable(
		'Khazaf Tools test: three sizes',
		array(
			'S' => array( 100, 90, 'instock' ),
			'M' => array( 200, 120, 'instock' ),
			'L' => array( 300, 270, 'instock' ),
		)
	);
	$badge_text     = static function ( $product_id, $attributes, $in_card ) {
		$context = static function ( $context, $parsed ) use ( $product_id, $in_card ) {
			if ( 'woocommerce/product-sale-badge' === $parsed['blockName'] ) {
				$context['postId'] = $product_id;
				if ( $in_card ) {
					$context['query'] = array( 'isProductCollectionBlock' => true );
				}
			}

			return $context;
		};
		add_filter( 'render_block_context', $context, 10, 2 );
		wc_delete_product_transients( $product_id );
		$html = render_block(
			array(
				'blockName'    => 'woocommerce/product-sale-badge',
				'attrs'        => $attributes,
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
		remove_filter( 'render_block_context', $context, 10 );

		return preg_match( '#product-sale-badge__text"[^>]*>(.*?)</span>#s', $html, $found ) ? html_entity_decode( $found[1], ENT_QUOTES, 'UTF-8' ) : '';
	};
	$percentage     = array(
		'badgeContent' => 'percentage',
		'prefix'       => 'Save ',
	);

	$options['variable_discount'] = 'no';
	$text                         = $badge_text( $badged, $percentage, true );
	$check( 'off: the badge keeps WooCommerce\'s largest discount', false !== strpos( $text, '40' ), $text );

	$options['variable_discount'] = 'yes';
	foreach ( array( true, false ) as $in_card ) {
		$text = $badge_text( $badged, $percentage, $in_card );
		$check( 'on: the percentage badge ' . ( $in_card ? 'on a card' : 'on the product page' ) . ' is the shown option\'s, with the block\'s prefix', 0 === strpos( $text, 'Save ' ) && false !== strpos( $text, '10' ) && false === strpos( $text, '40' ), $text );
	}

	$shown_option = khazaf_tools_variable_discount_shown( wc_get_product( $badged ) );
	$amount_text  = $shown_option ? 'Save ' . html_entity_decode( wp_strip_all_tags( wc_price( $shown_option['regular'] - $shown_option['price'] ) ), ENT_QUOTES, 'UTF-8' ) : 'no option shown';
	$text         = $badge_text(
		$badged,
		array(
			'badgeContent' => 'amount',
			'prefix'       => 'Save ',
		),
		true
	);
	$check( 'on: the amount badge is the shown option\'s', $amount_text === $text, $text . ' / expected ' . $amount_text );

	$options['variable_discount'] = 'no';

	/*
	 * 6. The delivery promise.
	 */
	echo "\n6. The delivery promise\n";

	$render = static function ( $product_id, $attributes = array() ) {
		$blocks = parse_blocks( '<!-- wp:khazaf-tools/delivery-promise ' . wp_json_encode( array_merge( array( 'title' => 'Delivered in 1–3 business days' ), $attributes ) ) . ' /-->' );
		$block  = new WP_Block(
			$blocks[0],
			$product_id ? array(
				'postId'   => $product_id,
				'postType' => 'product',
			) : array()
		);

		return trim( wp_strip_all_tags( $block->render() ) );
	};

	$sold_out  = $make_product( 'Khazaf Tools test: sold out', 10, array( 'set_stock_status' => 'outofstock' ) );
	$backorder = $make_product( 'Khazaf Tools test: backorder', 10, array( 'set_stock_status' => 'onbackorder' ) );

	$check( 'shown for a product in stock', '' !== $render( $big->get_id() ) );
	$check( 'shown outside a product', '' !== $render( 0 ) );
	$check( 'hidden for a product out of stock', '' === $render( $sold_out->get_id() ) );
	$check( 'hidden for a product on backorder', '' === $render( $backorder->get_id() ) );
	$check( 'shown for both when the store owner turns that off', '' !== $render( $sold_out->get_id(), array( 'hideWhenUnavailable' => false ) ) && '' !== $render( $backorder->get_id(), array( 'hideWhenUnavailable' => false ) ) );

	/*
	 * 7. Dark mode variables.
	 */
	echo "\n7. Dark mode variables\n";

	$css = khazaf_tools_dark_scheme_css(
		array(
			'slug' => 'test',
			'data' => array(
				'settings' => array(
					'color'  => array(
						'palette'   => array(
							array(
								'slug'  => 'inkSoft2',
								'color' => '#101113',
							),
							array(
								'slug'  => 'bad',
								'color' => 'red;}</style>',
							),
						),
						'gradients' => array(
							array(
								'slug'     => 'dusk',
								'gradient' => 'linear-gradient(#000, #111)',
							),
						),
					),
					'shadow' => array(
						'presets' => array(
							array(
								'slug'   => 'raised',
								'shadow' => '0 1px 2px #000',
							),
						),
					),
					'custom' => array(
						'radius' => array( 'smallOne' => '4px' ),
					),
				),
			),
		)
	);

	$check( 'a color, under the name WordPress gives it', false !== strpos( $css, '--wp--preset--color--ink-soft-2:#101113;' ), $css );
	$check( 'a gradient and a shadow', false !== strpos( $css, '--wp--preset--gradient--dusk:linear-gradient(#000, #111);' ) && false !== strpos( $css, '--wp--preset--shadow--raised:0 1px 2px #000;' ) );
	$check( 'a nested custom value', false !== strpos( $css, '--wp--custom--radius--small-one:4px;' ) );
	$check( 'a value that could close the style element is refused', false === strpos( $css, '</style>' ) && false === strpos( $css, '--wp--preset--color--bad' ) );
	$check( 'scoped to the dark scheme', 0 === strpos( $css, ':root[data-khazaf-tools-scheme="dark"]{color-scheme:dark;' ) );

	// A variation named in the block must be dark: a light one is passed over.
	$light = null;
	$dark  = null;
	foreach ( khazaf_tools_style_variations() as $variation ) {
		$is_hex = 1 === preg_match( '/^#[0-9a-f]{3,6}$/i', trim( khazaf_tools_variation_background( $variation['data'] ) ) );
		if ( $variation['dark'] && ! $dark ) {
			$dark = $variation;
		} elseif ( ! $variation['dark'] && $is_hex && ! $light ) {
			$light = $variation;
		}
	}

	if ( $light ) {
		$picked    = khazaf_tools_dark_variation( $light['slug'] );
		$automatic = khazaf_tools_dark_variation();
		$check( 'a light variation named in the block is passed over for the automatic choice', ( $picked ? $picked['slug'] : '' ) === ( $automatic ? $automatic['slug'] : '' ) && ( ! $picked || $picked['slug'] !== $light['slug'] ), $light['slug'] . ' gave ' . ( $picked ? $picked['slug'] : 'none' ) );
	} else {
		echo "      (the active theme has no light style variation: skipped)\n";
	}

	if ( $dark ) {
		$picked = khazaf_tools_dark_variation( $dark['slug'] );
		$check( 'a dark variation named in the block is used', $picked && $dark['slug'] === $picked['slug'], $picked ? $picked['slug'] : 'none' );
	}

	/*
	 * A page without the toggle, such as a checkout whose header has none,
	 * keeps the visitor's choice when the site's templates show the toggle.
	 * In 1.0.0 such a page stayed light. The toggle is put in a template part
	 * through a pattern, as a store owner might, and taken out again.
	 */
	if ( ! $dark || ! wp_is_block_theme() || khazaf_tools_site_is_dark() ) {
		echo "      (the active theme is not a block theme with a dark style variation: skipped)\n";
	} elseif ( khazaf_tools_color_scheme_page() ) {
		echo "      (a toggle was already rendered in this run: skipped)\n";
	} else {
		$head = static function () {
			ob_start();
			khazaf_tools_color_scheme_head_script();
			return (string) ob_get_clean();
		};

		if ( null === khazaf_tools_site_toggle( true ) ) {
			$check( 'no toggle in the templates: a page gets no dark scheme', '' === $head() );
		} else {
			echo "      (the store's templates already show a toggle)\n";
		}

		register_block_pattern(
			'khazaf-tools/test-toggle',
			array(
				'title'   => 'Khazaf Tools test toggle',
				'content' => '<!-- wp:khazaf-tools/color-scheme-toggle ' . wp_json_encode(
					array(
						'variation'    => $dark['slug'],
						'followSystem' => false,
					)
				) . ' /-->',
			)
		);
		$part_id = wp_insert_post(
			array(
				'post_type'    => 'wp_template_part',
				'post_name'    => 'khazaf-tools-test-part',
				'post_title'   => 'Khazaf Tools test part',
				'post_status'  => 'publish',
				'post_content' => '<!-- wp:group --><div class="wp-block-group"><!-- wp:pattern {"slug":"khazaf-tools/test-toggle"} /--></div><!-- /wp:group -->',
			)
		);
		wp_set_object_terms( $part_id, get_stylesheet(), 'wp_theme' );
		wp_set_object_terms( $part_id, 'uncategorized', 'wp_template_part_area' );
		// Saving the part again runs the hook that forgets the toggle found before.
		set_transient( KHAZAF_TOOLS_SITE_TOGGLE, array( 'theme' => get_stylesheet(), 'toggle' => null ), DAY_IN_SECONDS );
		wp_update_post( array( 'ID' => $part_id ) );
		$check( 'saving a template part forgets where the toggle was', false === get_transient( KHAZAF_TOOLS_SITE_TOGGLE ) );

		$found = khazaf_tools_site_toggle( true );
		$check( 'the toggle is found in a template part, inside a pattern', is_array( $found ) && ( $found['variation'] ?? '' ) === $dark['slug'] && false === ( $found['followSystem'] ?? null ), wp_json_encode( $found ) );

		$script = $head();
		$check( 'a page without the toggle applies the saved choice before it paints', false !== strpos( $script, 'khazaf-tools-color-scheme-init' ) && false !== strpos( $script, 'localStorage.getItem("khazaf-tools-color-scheme")' ), $script );
		$check( 'and follows the device setting only as the toggle says', false !== strpos( $script, 's=false&&' ), $script );
		$styles = wp_styles()->get_data( 'khazaf-tools-dark-scheme-' . sanitize_key( $dark['slug'] ), 'after' );
		$check( 'and gets the dark scheme of the toggle\'s variation', wp_style_is( 'khazaf-tools-dark-scheme-' . sanitize_key( $dark['slug'] ), 'enqueued' ) && false !== strpos( implode( '', (array) $styles ), ':root[data-khazaf-tools-scheme="dark"]' ) );

		wp_delete_post( $part_id, true );
		unregister_block_pattern( 'khazaf-tools/test-toggle' );
		$check( 'deleting the part forgets the toggle', false === get_transient( KHAZAF_TOOLS_SITE_TOGGLE ) );
		$check( 'with the toggle gone from the templates, no page applies a dark scheme', null !== khazaf_tools_site_toggle( true ) || '' === $head() );
	}

	/*
	 * 8. Business details.
	 */
	echo "\n8. Business details\n";

	$business = static function ( $attributes ) {
		return trim( do_blocks( '<!-- wp:khazaf-tools/trust-line ' . wp_json_encode( (object) $attributes ) . ' /-->' ) );
	};

	$check( 'nothing written: nothing shows', '' === $business( array() ) );
	$check( 'a verification link alone: nothing shows', '' === $business( array( 'verifyUrl' => 'https://example.com/check' ) ) );
	$check( 'a registration number: it shows', false !== strpos( $business( array( 'crNumber' => '1010000000' ) ), '1010000000' ) );
	$check( 'a VAT number and a link: both show', false !== strpos( $business( array( 'vatNumber' => '300000000000003', 'verifyUrl' => 'https://example.com/check' ) ), 'href="https://example.com/check"' ) );
} finally {
	/*
	 * Clean up, whatever happened.
	 */
	if ( function_exists( 'WC' ) && WC()->cart ) {
		WC()->cart->empty_cart();
	}

	foreach ( array_reverse( $created['products'] ) as $product_id ) {
		$product = wc_get_product( $product_id );
		if ( $product ) {
			$product->delete( true );
		}
	}

	foreach ( $created['posts'] as $created_post ) {
		wp_delete_post( $created_post, true );
	}

	foreach ( $created['coupons'] as $coupon_id ) {
		$coupon = new WC_Coupon( $coupon_id );
		$coupon->delete( true );
	}

	if ( $created['zone'] ) {
		$test_zone = new WC_Shipping_Zone( $created['zone'] );
		foreach ( $test_zone->get_shipping_methods() as $shipping_method ) {
			delete_option( $shipping_method->get_instance_option_key() );
		}
		$test_zone->delete();
	}

	if ( function_exists( 'WC' ) && WC()->customer ) {
		WC()->customer->set_shipping_country( WC()->countries->get_base_country() );
		WC()->customer->set_billing_country( WC()->countries->get_base_country() );
	}

	WC_Cache_Helper::get_transient_version( 'shipping', true );
}

echo "\n" . $results['pass'] . ' passed, ' . $results['fail'] . " failed.\n";

exit( $results['fail'] ? 1 : 0 );
