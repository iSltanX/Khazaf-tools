<?php
/**
 * Delivery Promise — server render. Prints only what the store owner wrote.
 *
 * A delivery time is a promise about a product that can be sent now. On a
 * product that is out of stock or on backorder it would not hold, so there
 * the block prints nothing, unless the store owner turned that off.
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

$mizan_tools_title   = wp_kses( (string) ( $attributes['title'] ?? '' ), mizan_tools_inline_allowed_html() );
$mizan_tools_details = wp_kses( (string) ( $attributes['details'] ?? '' ), mizan_tools_inline_allowed_html() );

if ( '' === trim( wp_strip_all_tags( $mizan_tools_title . $mizan_tools_details ) ) ) {
	return;
}

if ( ! isset( $attributes['hideWhenUnavailable'] ) || $attributes['hideWhenUnavailable'] ) {
	$mizan_tools_post_id = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : 0;
	if ( ! $mizan_tools_post_id && function_exists( 'is_product' ) && is_product() ) {
		$mizan_tools_post_id = get_queried_object_id();
	}

	if ( $mizan_tools_post_id && function_exists( 'wc_get_product' ) && 'product' === get_post_type( $mizan_tools_post_id ) ) {
		$mizan_tools_product = wc_get_product( $mizan_tools_post_id );

		if ( $mizan_tools_product && ( ! $mizan_tools_product->is_in_stock() || 'onbackorder' === $mizan_tools_product->get_stock_status() || $mizan_tools_product->is_on_backorder() ) ) {
			return;
		}
	}
}

$mizan_tools_icon = in_array( $attributes['icon'] ?? 'truck', array( 'truck', 'clock', 'store' ), true ) ? $attributes['icon'] : '';
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<?php echo $mizan_tools_icon ? mizan_tools_icon( $mizan_tools_icon ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup with escaped values. ?>
	<div class="wp-block-mizan-tools-delivery-promise__text">
		<?php if ( '' !== trim( wp_strip_all_tags( $mizan_tools_title ) ) ) : ?>
			<p class="wp-block-mizan-tools-delivery-promise__title"><?php echo $mizan_tools_title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_kses() above. ?></p>
		<?php endif; ?>
		<?php if ( '' !== trim( wp_strip_all_tags( $mizan_tools_details ) ) ) : ?>
			<p class="wp-block-mizan-tools-delivery-promise__details"><?php echo $mizan_tools_details; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_kses() above. ?></p>
		<?php endif; ?>
	</div>
</div>
