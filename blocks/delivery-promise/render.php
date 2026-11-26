<?php
/**
 * Delivery Promise — server render. Prints only what the store owner wrote.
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
