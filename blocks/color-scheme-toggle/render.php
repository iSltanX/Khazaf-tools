<?php
/**
 * Dark Mode Toggle — server render.
 *
 * Shows nothing when the theme has no dark style variation, or when the site
 * already uses a dark one. The button is printed hidden and view.js reveals
 * it, so without JavaScript there is no button that does nothing.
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

if ( khazaf_tools_site_is_dark() ) {
	return;
}

$khazaf_tools_variation = khazaf_tools_dark_variation( (string) ( $attributes['variation'] ?? '' ) );
if ( ! $khazaf_tools_variation ) {
	return;
}

if ( false === khazaf_tools_enqueue_dark_scheme( $khazaf_tools_variation ) ) {
	return;
}

$khazaf_tools_follow = ! empty( $attributes['followSystem'] );
khazaf_tools_color_scheme_page( $khazaf_tools_follow );

$khazaf_tools_wrapper = get_block_wrapper_attributes(
	array(
		'data-khazaf-tools-scheme-toggle' => $khazaf_tools_follow ? 'follow' : 'manual',
	)
);
?>
<div <?php echo $khazaf_tools_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<button type="button" class="wp-block-khazaf-tools-color-scheme-toggle__button" aria-pressed="false" hidden>
		<?php echo khazaf_tools_icon( 'moon', 'wp-block-khazaf-tools-color-scheme-toggle__moon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup with escaped values. ?>
		<?php echo khazaf_tools_icon( 'sun', 'wp-block-khazaf-tools-color-scheme-toggle__sun' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup with escaped values. ?>
		<span class="wp-block-khazaf-tools-color-scheme-toggle__label<?php echo empty( $attributes['showLabel'] ) ? ' khazaf-tools-visually-hidden' : ''; ?>"><?php esc_html_e( 'Dark mode', 'khazaf-tools' ); ?></span>
	</button>
</div>
