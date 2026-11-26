<?php
/**
 * Dark Mode Toggle — server render.
 *
 * Shows nothing when the theme has no dark style variation, or when the site
 * already uses a dark one. The button is printed hidden and view.js reveals
 * it, so without JavaScript there is no button that does nothing.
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

if ( mizan_tools_site_is_dark() ) {
	return;
}

$mizan_tools_variation = mizan_tools_dark_variation( (string) ( $attributes['variation'] ?? '' ) );
if ( ! $mizan_tools_variation ) {
	return;
}

$mizan_tools_late_css = mizan_tools_enqueue_dark_scheme( $mizan_tools_variation );
if ( false === $mizan_tools_late_css ) {
	return;
}

$mizan_tools_follow = ! empty( $attributes['followSystem'] );
mizan_tools_color_scheme_page( $mizan_tools_follow );

$mizan_tools_wrapper = get_block_wrapper_attributes(
	array(
		'data-mizan-tools-scheme-toggle' => $mizan_tools_follow ? 'follow' : 'manual',
	)
);
?>
<div <?php echo $mizan_tools_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<?php if ( $mizan_tools_late_css ) : ?>
		<style><?php echo $mizan_tools_late_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS variables built by mizan_tools_dark_scheme_css() from the theme's own style variation; mizan_tools_css_value() refuses any value that could close the declaration or the element. ?></style>
	<?php endif; ?>
	<button type="button" class="wp-block-mizan-tools-color-scheme-toggle__button" aria-pressed="false" hidden>
		<?php echo mizan_tools_icon( 'moon', 'wp-block-mizan-tools-color-scheme-toggle__moon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup with escaped values. ?>
		<?php echo mizan_tools_icon( 'sun', 'wp-block-mizan-tools-color-scheme-toggle__sun' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup with escaped values. ?>
		<span class="wp-block-mizan-tools-color-scheme-toggle__label<?php echo empty( $attributes['showLabel'] ) ? ' mizan-tools-visually-hidden' : ''; ?>"><?php esc_html_e( 'Dark mode', 'mizan-tools' ); ?></span>
	</button>
</div>
