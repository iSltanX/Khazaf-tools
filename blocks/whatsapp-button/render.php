<?php
/**
 * WhatsApp Button — server render.
 *
 * A link to https://wa.me/<number>. WhatsApp only hears from the shopper if
 * they follow the link; the site loads nothing from WhatsApp.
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

$mizan_tools_phone  = sanitize_text_field( (string) ( $attributes['phone'] ?? '' ) );
$mizan_tools_digits = mizan_tools_whatsapp_number( $mizan_tools_phone );

// No button for text that is not a phone number wa.me can open.
if ( '' === $mizan_tools_digits ) {
	return;
}

$mizan_tools_url     = 'https://wa.me/' . $mizan_tools_digits;
$mizan_tools_message = trim( sanitize_textarea_field( (string) ( $attributes['message'] ?? '' ) ) );
$mizan_tools_message = function_exists( 'mb_substr' ) ? mb_substr( $mizan_tools_message, 0, MIZAN_TOOLS_WHATSAPP_MESSAGE_LENGTH ) : substr( $mizan_tools_message, 0, MIZAN_TOOLS_WHATSAPP_MESSAGE_LENGTH );
if ( '' !== $mizan_tools_message ) {
	$mizan_tools_url .= '?text=' . rawurlencode( $mizan_tools_message );
}

$mizan_tools_label   = trim( sanitize_text_field( (string) ( $attributes['label'] ?? '' ) ) );
$mizan_tools_label   = '' !== $mizan_tools_label ? $mizan_tools_label : __( 'Chat on WhatsApp', 'mizan-tools' );
$mizan_tools_new_tab = ! empty( $attributes['openInNewTab'] );
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<a class="wp-block-mizan-tools-whatsapp-button__link wp-element-button" href="<?php echo esc_url( $mizan_tools_url ); ?>"<?php echo $mizan_tools_new_tab ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
		<?php echo mizan_tools_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup with escaped values. ?>
		<span class="wp-block-mizan-tools-whatsapp-button__label"><?php echo esc_html( $mizan_tools_label ); ?><?php echo $mizan_tools_new_tab ? mizan_tools_icon( 'external', 'wp-block-mizan-tools-whatsapp-button__external' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup with escaped values. ?></span>
		<?php if ( ! empty( $attributes['showNumber'] ) ) : ?>
			<bdi class="wp-block-mizan-tools-whatsapp-button__number" dir="ltr"><?php echo esc_html( $mizan_tools_phone ); ?></bdi>
		<?php endif; ?>
		<?php if ( $mizan_tools_new_tab ) : ?>
			<span class="mizan-tools-visually-hidden"><?php esc_html_e( '(opens in a new tab)', 'mizan-tools' ); ?></span>
		<?php endif; ?>
	</a>
</div>
