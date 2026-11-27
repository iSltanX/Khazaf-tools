<?php
/**
 * Free Shipping Progress — server render.
 *
 * Renders nothing when the store has no free-shipping method with a minimum
 * amount for the customer's zone. Otherwise the block is always printed, and
 * hidden when its state should not show, so view.js can reveal it as soon as
 * the cart changes.
 *
 * @package khazaf-tools
 * @author Sultan <https://bysltan.com/themes>
 * @license GPL-2.0-or-later
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Block content.
 * @var WP_Block $block      Block instance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$khazaf_tools_state = khazaf_tools_free_shipping_state();
if ( ! $khazaf_tools_state ) {
	return;
}

$khazaf_tools_view    = khazaf_tools_free_shipping_view( $khazaf_tools_state );
$khazaf_tools_status  = $khazaf_tools_view['status'];
$khazaf_tools_options = array(
	'empty'   => ! empty( $attributes['showWhenEmpty'] ),
	'reached' => ! empty( $attributes['showWhenReached'] ),
	// Lets view.js notice a page served from a cache that was built for another cart.
	'cart'    => ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_hash() : '',
	// With WP_DEBUG on, view.js says in the console when it could not refresh the bar.
	'debug'   => defined( 'WP_DEBUG' ) && WP_DEBUG,
);
$khazaf_tools_hidden  = 'not-needed' === $khazaf_tools_status
	|| ( 'empty' === $khazaf_tools_status && ! $khazaf_tools_options['empty'] )
	|| ( 'reached' === $khazaf_tools_status && ! $khazaf_tools_options['reached'] );

// A page that shows this visitor's cart amounts must not be stored in a page
// cache and served to someone else, as WooCommerce does for its mini-cart.
if ( in_array( $khazaf_tools_status, array( 'progress', 'reached' ), true ) && class_exists( 'WC_Cache_Helper' ) ) {
	WC_Cache_Helper::set_nocache_constants();
	if ( ! headers_sent() ) {
		nocache_headers();
	}
}

$khazaf_tools_wrapper = get_block_wrapper_attributes(
	array(
		'class'                          => 'is-' . $khazaf_tools_status,
		'data-khazaf-tools-free-shipping' => wp_json_encode( $khazaf_tools_options ),
	)
);
?>
<div <?php echo $khazaf_tools_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?><?php echo $khazaf_tools_hidden ? ' hidden' : ''; ?>>
	<p class="wp-block-khazaf-tools-free-shipping-bar__message">
		<?php echo khazaf_tools_icon( 'truck' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup with escaped values. ?>
		<span class="wp-block-khazaf-tools-free-shipping-bar__text" aria-live="polite"><?php echo wp_kses( $khazaf_tools_view['message'], khazaf_tools_free_shipping_allowed_html() ); ?></span>
	</p>
	<div
		class="wp-block-khazaf-tools-free-shipping-bar__track"
		role="progressbar"
		aria-label="<?php esc_attr_e( 'Progress toward free shipping', 'khazaf-tools' ); ?>"
		aria-valuemin="0"
		aria-valuemax="<?php echo esc_attr( $khazaf_tools_view['max'] ); ?>"
		aria-valuenow="<?php echo esc_attr( $khazaf_tools_view['now'] ); ?>"
		aria-valuetext="<?php echo esc_attr( $khazaf_tools_view['valuetext'] ); ?>"
		<?php echo 'empty' === $khazaf_tools_status ? 'hidden' : ''; ?>
	>
		<span class="wp-block-khazaf-tools-free-shipping-bar__fill" style="inline-size: <?php echo esc_attr( $khazaf_tools_view['percent'] ); ?>%;"></span>
		<span class="wp-block-khazaf-tools-free-shipping-bar__mark" style="inset-inline-start: <?php echo esc_attr( $khazaf_tools_view['percent'] ); ?>%;"></span>
	</div>
</div>
