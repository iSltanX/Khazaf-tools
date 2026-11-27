<?php
/**
 * WhatsApp Button — server render.
 *
 * A link to https://wa.me/<number>. WhatsApp only hears from the shopper if
 * they follow the link; the site loads nothing from WhatsApp.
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

$khazaf_tools_phone  = sanitize_text_field( (string) ( $attributes['phone'] ?? '' ) );
$khazaf_tools_digits = khazaf_tools_whatsapp_number( $khazaf_tools_phone );

// No button for text that is not a phone number wa.me can open.
if ( '' === $khazaf_tools_digits ) {
	return;
}

$khazaf_tools_url     = 'https://wa.me/' . $khazaf_tools_digits;
$khazaf_tools_message = trim( sanitize_textarea_field( (string) ( $attributes['message'] ?? '' ) ) );
$khazaf_tools_message = function_exists( 'mb_substr' ) ? mb_substr( $khazaf_tools_message, 0, KHAZAF_TOOLS_WHATSAPP_MESSAGE_LENGTH ) : substr( $khazaf_tools_message, 0, KHAZAF_TOOLS_WHATSAPP_MESSAGE_LENGTH );
if ( '' !== $khazaf_tools_message ) {
	$khazaf_tools_url .= '?text=' . rawurlencode( $khazaf_tools_message );
}

$khazaf_tools_label   = trim( sanitize_text_field( (string) ( $attributes['label'] ?? '' ) ) );
$khazaf_tools_label   = '' !== $khazaf_tools_label ? $khazaf_tools_label : __( 'Chat on WhatsApp', 'khazaf-tools' );
$khazaf_tools_new_tab = ! empty( $attributes['openInNewTab'] );
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<a class="wp-block-khazaf-tools-whatsapp-button__link wp-element-button" href="<?php echo esc_url( $khazaf_tools_url ); ?>"<?php echo $khazaf_tools_new_tab ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
		<?php echo khazaf_tools_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup with escaped values. ?>
		<span class="wp-block-khazaf-tools-whatsapp-button__label"><?php echo esc_html( $khazaf_tools_label ); ?><?php echo $khazaf_tools_new_tab ? khazaf_tools_icon( 'external', 'wp-block-khazaf-tools-whatsapp-button__external' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup with escaped values. ?></span>
		<?php if ( ! empty( $attributes['showNumber'] ) ) : ?>
			<bdi class="wp-block-khazaf-tools-whatsapp-button__number" dir="ltr"><?php echo esc_html( $khazaf_tools_phone ); ?></bdi>
		<?php endif; ?>
		<?php if ( $khazaf_tools_new_tab ) : ?>
			<span class="khazaf-tools-visually-hidden"><?php esc_html_e( '(opens in a new tab)', 'khazaf-tools' ); ?></span>
		<?php endif; ?>
	</a>
</div>
