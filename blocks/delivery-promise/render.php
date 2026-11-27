<?php
/**
 * Delivery Promise — server render. Prints only what the store owner wrote.
 *
 * A delivery time is a promise about a product that can be sent now. On a
 * product that is out of stock or on backorder it would not hold, so there
 * the block prints nothing, unless the store owner turned that off.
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

$khazaf_tools_title   = wp_kses( (string) ( $attributes['title'] ?? '' ), khazaf_tools_inline_allowed_html() );
$khazaf_tools_details = wp_kses( (string) ( $attributes['details'] ?? '' ), khazaf_tools_inline_allowed_html() );

if ( '' === trim( wp_strip_all_tags( $khazaf_tools_title . $khazaf_tools_details ) ) ) {
	return;
}

if ( ! isset( $attributes['hideWhenUnavailable'] ) || $attributes['hideWhenUnavailable'] ) {
	$khazaf_tools_post_id = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : 0;
	if ( ! $khazaf_tools_post_id && function_exists( 'is_product' ) && is_product() ) {
		$khazaf_tools_post_id = get_queried_object_id();
	}

	if ( $khazaf_tools_post_id && function_exists( 'wc_get_product' ) && 'product' === get_post_type( $khazaf_tools_post_id ) ) {
		$khazaf_tools_product = wc_get_product( $khazaf_tools_post_id );

		if ( $khazaf_tools_product && ( ! $khazaf_tools_product->is_in_stock() || 'onbackorder' === $khazaf_tools_product->get_stock_status() || $khazaf_tools_product->is_on_backorder() ) ) {
			return;
		}
	}
}

$khazaf_tools_icon = in_array( $attributes['icon'] ?? 'truck', array( 'truck', 'clock', 'store' ), true ) ? $attributes['icon'] : '';
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<?php echo $khazaf_tools_icon ? khazaf_tools_icon( $khazaf_tools_icon ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup with escaped values. ?>
	<div class="wp-block-khazaf-tools-delivery-promise__text">
		<?php if ( '' !== trim( wp_strip_all_tags( $khazaf_tools_title ) ) ) : ?>
			<p class="wp-block-khazaf-tools-delivery-promise__title"><?php echo $khazaf_tools_title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_kses() above. ?></p>
		<?php endif; ?>
		<?php if ( '' !== trim( wp_strip_all_tags( $khazaf_tools_details ) ) ) : ?>
			<p class="wp-block-khazaf-tools-delivery-promise__details"><?php echo $khazaf_tools_details; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_kses() above. ?></p>
		<?php endif; ?>
	</div>
</div>
