<?php
/**
 * Free Shipping Progress — server render.
 *
 * Renders nothing when the store has no free-shipping method with a minimum
 * amount for the customer's zone. Otherwise the block is always printed, and
 * hidden when its state should not show, so view.js can reveal it as soon as
 * the cart changes.
 *
 * @package mizan-tools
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

$mizan_tools_state = mizan_tools_free_shipping_state();
if ( ! $mizan_tools_state ) {
	return;
}

$mizan_tools_view    = mizan_tools_free_shipping_view( $mizan_tools_state );
$mizan_tools_status  = $mizan_tools_view['status'];
$mizan_tools_options = array(
	'empty'   => ! empty( $attributes['showWhenEmpty'] ),
	'reached' => ! empty( $attributes['showWhenReached'] ),
	// Lets view.js notice a page served from a cache that was built for another cart.
	'cart'    => ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_hash() : '',
	// With WP_DEBUG on, view.js says in the console when it could not refresh the bar.
	'debug'   => defined( 'WP_DEBUG' ) && WP_DEBUG,
);
$mizan_tools_hidden  = 'not-needed' === $mizan_tools_status
	|| ( 'empty' === $mizan_tools_status && ! $mizan_tools_options['empty'] )
	|| ( 'reached' === $mizan_tools_status && ! $mizan_tools_options['reached'] );

// A page that shows this visitor's cart amounts must not be stored in a page
// cache and served to someone else, as WooCommerce does for its mini-cart.
if ( in_array( $mizan_tools_status, array( 'progress', 'reached' ), true ) && class_exists( 'WC_Cache_Helper' ) ) {
	WC_Cache_Helper::set_nocache_constants();
	if ( ! headers_sent() ) {
		nocache_headers();
	}
}

$mizan_tools_wrapper = get_block_wrapper_attributes(
	array(
		'class'                          => 'is-' . $mizan_tools_status,
		'data-mizan-tools-free-shipping' => wp_json_encode( $mizan_tools_options ),
	)
);
?>
<div <?php echo $mizan_tools_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?><?php echo $mizan_tools_hidden ? ' hidden' : ''; ?>>
	<p class="wp-block-mizan-tools-free-shipping-bar__message">
		<?php echo mizan_tools_icon( 'truck' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup with escaped values. ?>
		<span class="wp-block-mizan-tools-free-shipping-bar__text" aria-live="polite"><?php echo wp_kses( $mizan_tools_view['message'], mizan_tools_free_shipping_allowed_html() ); ?></span>
	</p>
	<div
		class="wp-block-mizan-tools-free-shipping-bar__track"
		role="progressbar"
		aria-label="<?php esc_attr_e( 'Progress toward free shipping', 'mizan-tools' ); ?>"
		aria-valuemin="0"
		aria-valuemax="<?php echo esc_attr( $mizan_tools_view['max'] ); ?>"
		aria-valuenow="<?php echo esc_attr( $mizan_tools_view['now'] ); ?>"
		aria-valuetext="<?php echo esc_attr( $mizan_tools_view['valuetext'] ); ?>"
		<?php echo 'empty' === $mizan_tools_status ? 'hidden' : ''; ?>
	>
		<span class="wp-block-mizan-tools-free-shipping-bar__fill" style="inline-size: <?php echo esc_attr( $mizan_tools_view['percent'] ); ?>%;"></span>
		<span class="wp-block-mizan-tools-free-shipping-bar__mark" style="inset-inline-start: <?php echo esc_attr( $mizan_tools_view['percent'] ); ?>%;"></span>
	</div>
</div>
