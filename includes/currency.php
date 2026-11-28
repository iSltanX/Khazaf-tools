<?php
/**
 * The new Saudi riyal symbol, off by default.
 *
 * The plugin bundles no image or font of the symbol. It prints the Unicode
 * character U+20C1 (SAUDI RIYAL SIGN, Unicode 17.0), and the visitor's own
 * fonts draw it; a device whose fonts lack the character shows a box.
 *
 * Where. The symbol replaces WooCommerce's on the storefront and in the
 * Store API, which the cart, checkout and mini-cart blocks read. Everything
 * else keeps the WooCommerce symbol: the dashboard, the emails WooCommerce
 * builds, the REST API (wc/v3 and the rest), scheduled tasks (WP-Cron and
 * Action Scheduler's queue) and WP-CLI.
 *
 * Position. The Saudi Central Bank's guideline puts the symbol to the left
 * of the number, with a space between them, in Arabic and in English. So the
 * symbol is written first, whatever the store's "Currency position". The
 * character has no direction of its own, and WooCommerce isolates each price
 * from the text around it, so "symbol, space, number" reads left to right on
 * a page of either direction. Price markup also says dir="ltr", for the
 * places that filter the isolating <bdi> element out of it; a price asked
 * for as plain text on a right-to-left page gets the number first and a
 * right-to-left mark, which puts the symbol on the left there too.
 *
 * Screen readers. In price markup built by wc_price(), the character sits in
 * a span with role="img" and aria-label="Riyal". In the text WooCommerce
 * writes for screen readers beside a discounted price or a price range, the
 * character becomes the word, after the number. In the cart, checkout and
 * mini-cart blocks, WooCommerce builds the price in the browser from the bare
 * character, which a screen reader names only when its speech data knows
 * Unicode 17.0.
 *
 * @package khazaf-tools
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
function khazaf_tools_riyal_is_enabled() {
	return 'yes' === khazaf_tools_get_setting( 'riyal_symbol', 'no' );
}

/**
 * Tracks whether WooCommerce is building an email.
 *
 * @param int  $change 1 on entering an email, -1 on leaving it, 0 to read.
 * @param bool $reset Whether to forget any email left open, as after one that failed.
 * @return int Depth; 0 when no email is being built.
 */
function khazaf_tools_riyal_email_depth( $change = 0, $reset = false ) {
	static $depth = 0;

	if ( $reset ) {
		$depth = 0;
	} elseif ( $change ) {
		$depth = max( 0, $depth + $change );
	}

	return $depth;
}

/**
 * Remembers the route of the REST request being served.
 *
 * @param string|null $route Route to remember, or null to read.
 * @return string
 */
function khazaf_tools_riyal_rest_route( $route = null ) {
	static $current = '';

	if ( null !== $route ) {
		$current = (string) $route;
	}

	return $current;
}

/**
 * Notes the route of a REST request before it is dispatched.
 *
 * @param mixed           $result  Response to replace the requested one with.
 * @param WP_REST_Server  $server  Server instance.
 * @param WP_REST_Request $request Request.
 * @return mixed
 */
function khazaf_tools_riyal_note_rest_route( $result, $server, $request ) {
	khazaf_tools_riyal_rest_route( $request->get_route() );

	return $result;
}
add_filter( 'rest_pre_dispatch', 'khazaf_tools_riyal_note_rest_route', 10, 3 );

/**
 * Whether WordPress or WooCommerce is running background work: WP-Cron, or
 * the queue of Action Scheduler, which WooCommerce also runs from a request
 * to admin-ajax.php that has no referrer and would otherwise pass for a
 * storefront call.
 *
 * @return bool
 */
function khazaf_tools_riyal_background_task() {
	return wp_doing_cron() || doing_action( 'action_scheduler_run_queue' );
}

/**
 * Whether this request is one where the new symbol belongs: a storefront
 * page, a storefront AJAX call, or a call made from the storefront to the
 * Store API or to this plugin's own REST route.
 *
 * The test names the places that get the symbol instead of the places that
 * do not, so anything unforeseen keeps the WooCommerce symbol.
 *
 * @return bool
 */
function khazaf_tools_riyal_on_storefront() {
	if ( khazaf_tools_riyal_email_depth() || khazaf_tools_riyal_background_task() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return false;
	}

	$is_rest        = function_exists( 'wp_is_serving_rest_request' ) ? wp_is_serving_rest_request() : ( defined( 'REST_REQUEST' ) && REST_REQUEST );
	$from_dashboard = str_starts_with( (string) wp_get_raw_referer(), admin_url() );

	if ( $is_rest ) {
		// The Store API, and this plugin's own route for the free-shipping bar.
		// The editor previews the cart and checkout blocks through the Store API too.
		$route = khazaf_tools_riyal_rest_route();

		return ! $from_dashboard && ( str_starts_with( $route, '/wc/store/' ) || str_starts_with( $route, '/khazaf-tools/' ) );
	}

	if ( wp_doing_ajax() ) {
		return ! $from_dashboard;
	}

	return ! is_admin();
}

/**
 * Whether the new symbol replaces the WooCommerce one right now.
 *
 * @param string $symbol The WooCommerce symbol, when it is the symbol being asked for.
 * @return bool
 */
function khazaf_tools_riyal_replaces( $symbol = '' ) {
	if ( ! khazaf_tools_riyal_is_enabled() ) {
		return false;
	}

	/**
	 * Filters whether the new riyal symbol replaces the WooCommerce one here.
	 *
	 * Lets code that renders prices elsewhere (PDF invoices, exports, an
	 * email that is not built on WC_Email) keep the WooCommerce symbol.
	 *
	 * @since 1.0.0
	 *
	 * @param bool   $replace Whether to use the new symbol.
	 * @param string $symbol  The WooCommerce symbol, or an empty string when
	 *                        the question is about the symbol's position.
	 */
	return (bool) apply_filters( 'khazaf_tools_replace_riyal_symbol', khazaf_tools_riyal_on_storefront(), $symbol );
}

/**
 * Replaces the Saudi riyal symbol.
 *
 * @param string $symbol   Currency symbol.
 * @param string $currency Currency code.
 * @return string
 */
function khazaf_tools_currency_symbol( $symbol, $currency ) {
	if ( 'SAR' !== $currency || ! khazaf_tools_riyal_replaces( $symbol ) ) {
		return $symbol;
	}

	return "\u{20C1}";
}
add_filter( 'woocommerce_currency_symbol', 'khazaf_tools_currency_symbol', 10, 2 );

/**
 * Writes the symbol before the number, with a space, whatever the store's
 * "Currency position" setting says.
 *
 * @param mixed $position The store's "Currency position" setting.
 * @return mixed
 */
function khazaf_tools_riyal_position( $position ) {
	if ( 'SAR' !== get_option( 'woocommerce_currency' ) || ! khazaf_tools_riyal_replaces() ) {
		return $position;
	}

	return 'left_space';
}
add_filter( 'option_woocommerce_currency_pos', 'khazaf_tools_riyal_position' );
add_filter( 'default_option_woocommerce_currency_pos', 'khazaf_tools_riyal_position' );

/**
 * Markup for the symbol inside a price: the character, named “Riyal” for
 * assistive technology. The name is an attribute, so code that strips the
 * tags from a price (WooCommerce does for the mini-cart subtotal and the
 * price filter) keeps the bare character rather than a stray word.
 *
 * @return string
 */
function khazaf_tools_riyal_markup() {
	return '<span class="khazaf-tools-riyal" role="img" aria-label="' . esc_attr__( 'Riyal', 'khazaf-tools' ) . '">' . "\u{20C1}" . '</span>';
}

/**
 * Finishes a price that carries the symbol.
 *
 * In markup, the symbol gets its spoken name and the price says dir="ltr",
 * so it still reads "symbol, space, number" where the <bdi> element is
 * filtered out (wp_kses_post() removes it, as on the order received page).
 * As plain text on a right-to-left page, nothing isolates the price, so the
 * number goes first and a right-to-left mark keeps the symbol on its left.
 *
 * @param string $html  Price markup, or plain text when it was asked for without a span.
 * @param string $price Formatted price.
 * @param array  $args  wc_price() arguments.
 * @return string
 */
function khazaf_tools_riyal_price_markup( $html, $price = '', $args = array() ) {
	if ( false === strpos( $html, "\u{20C1}" ) ) {
		return $html;
	}

	if ( empty( $args['in_span'] ) ) {
		if ( ! is_rtl() ) {
			return $html;
		}

		$plain = preg_replace( '/^(-?)\x{20C1}((?:&nbsp;|\s)*)([^<]+)/u', '$1$3$2' . "\u{200F}\u{20C1}", $html );

		return null === $plain ? $html : $plain;
	}

	$html = str_replace( "\u{20C1}", khazaf_tools_riyal_markup(), $html );

	return str_replace( '<span class="woocommerce-Price-amount amount"', '<span class="woocommerce-Price-amount amount" dir="ltr"', $html );
}
add_filter( 'wc_price', 'khazaf_tools_riyal_price_markup', 0, 3 );

/**
 * Says a price the way it is spoken: the number, then the word. Takes plain
 * text that carries the bare character before or after the number.
 *
 * @param string $text Plain text.
 * @return string
 */
function khazaf_tools_riyal_say( $text ) {
	$word = __( 'Riyal', 'khazaf-tools' );
	$said = preg_replace(
		array(
			'/\x{200F}?\x{20C1}(?:&nbsp;|&\#160;|\s)*([0-9](?:[0-9.,\x{066B}\x{066C}]*[0-9])?)/u',
			'/(?:&\#8207;|\x{200F})?\x{20C1}/u',
		),
		array(
			'$1 ' . $word,
			$word,
		),
		$text
	);

	return null === $said ? $text : $said;
}

/**
 * Writes the word in the text WooCommerce adds for screen readers beside a
 * discounted price or a price range. That text is the price with its tags
 * stripped, so it carries the bare character. The text is already escaped;
 * escaping it again leaves its entities as they are.
 *
 * @param string $html Price markup.
 * @return string
 */
function khazaf_tools_riyal_spoken( $html ) {
	if ( ! is_string( $html ) || false === strpos( $html, "\u{20C1}" ) || false === strpos( $html, 'screen-reader-text' ) ) {
		return $html;
	}

	$spoken = preg_replace_callback(
		'#(<span class="screen-reader-text">)(.*?)(</span>)#su',
		static function ( $parts ) {
			return $parts[1] . esc_html( khazaf_tools_riyal_say( $parts[2] ) ) . $parts[3];
		},
		$html
	);

	return null === $spoken ? $html : $spoken;
}
add_filter( 'woocommerce_format_sale_price', 'khazaf_tools_riyal_spoken', 20 );
add_filter( 'woocommerce_format_price_range', 'khazaf_tools_riyal_spoken', 20 );
add_filter( 'woocommerce_get_price_html', 'khazaf_tools_riyal_spoken', 20 );

/**
 * Keeps the prices that WooCommerce prints as bare text reading left to
 * right. The mini-cart writes "symbol, space, number" straight into the page
 * with nothing to isolate it, and on a right-to-left page that would put the
 * symbol on the right. Three declarations, printed only while the symbol is
 * on; they change nothing for a price that is already isolated.
 *
 * @return void
 */
function khazaf_tools_riyal_styles() {
	// The plugin stays loaded when WooCommerce stops (a failed update, recovery
	// mode, a command that deactivates it): nothing here may assume it is there.
	if ( ! function_exists( 'get_woocommerce_currency' ) || 'SAR' !== get_woocommerce_currency() || ! khazaf_tools_riyal_replaces() ) {
		return;
	}

	wp_register_style( 'khazaf-tools-riyal', false, array(), KHAZAF_TOOLS_VERSION );
	wp_enqueue_style( 'khazaf-tools-riyal' );
	wp_add_inline_style(
		'khazaf-tools-riyal',
		'.wc-block-components-formatted-money-amount,.wc-block-components-product-price__regular,.wc-block-components-product-price__value{direction:ltr;unicode-bidi:isolate}'
	);
}
add_action( 'wp_enqueue_scripts', 'khazaf_tools_riyal_styles' );

/**
 * Marks the start of an email. WooCommerce asks this filter before it builds
 * any email, whether or not the email switches locale.
 *
 * @param bool $allow Whether to switch the locale.
 * @return bool
 */
function khazaf_tools_riyal_email_start( $allow ) {
	khazaf_tools_riyal_email_depth( 1 );

	return $allow;
}
add_filter( 'woocommerce_allow_switching_email_locale', 'khazaf_tools_riyal_email_start', PHP_INT_MAX );

/**
 * Marks the end of an email.
 *
 * @param bool $allow Whether to restore the locale.
 * @return bool
 */
function khazaf_tools_riyal_email_end( $allow ) {
	khazaf_tools_riyal_email_depth( -1 );

	return $allow;
}
add_filter( 'woocommerce_allow_restoring_email_locale', 'khazaf_tools_riyal_email_end', PHP_INT_MAX );

/**
 * Forgets an email that never reached its end. An email whose template
 * throws leaves its mark behind; without this the rest of the page would
 * keep the WooCommerce symbol.
 *
 * @return void
 */
function khazaf_tools_riyal_email_reset() {
	khazaf_tools_riyal_email_depth( 0, true );
}
add_action( 'wp_mail_failed', 'khazaf_tools_riyal_email_reset' );
add_action( 'template_redirect', 'khazaf_tools_riyal_email_reset', 0 );
