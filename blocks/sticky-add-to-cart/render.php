<?php
/**
 * Sticky Add to Cart — server render.
 *
 * Shows on the single product page only, for a product that can be bought
 * now on this site. A grouped product has no price or button of its own, and
 * an external product is bought on another site, so neither gets a bar.
 * The bar is printed hidden; view.js reveals it, so without JavaScript
 * nothing changes. Its button is a real link (WooCommerce's own add-to-cart
 * URL and text), and view.js hands the click to the page's main form when
 * there is one, so quantities, options and notices work as usual. For a
 * product with options the button carries WooCommerce's two texts, "Select
 * options" and "Add to cart", and view.js shows the one the form calls for.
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

if ( ! function_exists( 'wc_get_product' ) || ! is_singular( 'product' ) ) {
	return;
}

$khazaf_tools_post_id = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : get_queried_object_id();
if ( get_queried_object_id() !== $khazaf_tools_post_id ) {
	return;
}

$khazaf_tools_product = wc_get_product( $khazaf_tools_post_id );
if ( ! $khazaf_tools_product || ! $khazaf_tools_product->is_purchasable() || ! $khazaf_tools_product->is_in_stock() ) {
	return;
}

if ( $khazaf_tools_product->is_type( array( 'grouped', 'external' ) ) ) {
	return;
}

$khazaf_tools_wrapper = get_block_wrapper_attributes(
	array(
		'class'                   => ! empty( $attributes['showOnLargeScreens'] ) ? 'is-always-shown' : '',
		'data-khazaf-tools-sticky' => $khazaf_tools_product->is_type( 'simple' ) ? 'add' : 'choose',
	)
);
?>
<div <?php echo $khazaf_tools_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?> hidden>
	<div class="wp-block-khazaf-tools-sticky-add-to-cart__inner">
		<div class="wp-block-khazaf-tools-sticky-add-to-cart__summary">
			<span class="wp-block-khazaf-tools-sticky-add-to-cart__name" dir="auto"><?php echo esc_html( $khazaf_tools_product->get_name() ); ?></span>
			<span class="wp-block-khazaf-tools-sticky-add-to-cart__price" data-khazaf-tools-sticky-price><?php echo wp_kses( $khazaf_tools_product->get_price_html(), khazaf_tools_price_allowed_html() ); ?></span>
		</div>
		<a class="wp-block-khazaf-tools-sticky-add-to-cart__button wp-element-button" href="<?php echo esc_url( $khazaf_tools_product->add_to_cart_url() ); ?>" rel="nofollow" data-choose-text="<?php echo esc_attr( $khazaf_tools_product->add_to_cart_text() ); ?>" data-add-text="<?php echo esc_attr( $khazaf_tools_product->single_add_to_cart_text() ); ?>"><?php echo esc_html( $khazaf_tools_product->add_to_cart_text() ); ?></a>
	</div>
	<p class="khazaf-tools-visually-hidden" role="status" data-khazaf-tools-sticky-status data-added="<?php esc_attr_e( 'Added to your cart.', 'khazaf-tools' ); ?>"></p>
</div>
