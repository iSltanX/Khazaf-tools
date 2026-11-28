<?php
/**
 * Business Trust Line — server render.
 *
 * Nothing shows until the store owner writes a registration or VAT number: a
 * verification link alone would send shoppers to check nothing. The link
 * appears only when the store owner adds one.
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

$khazaf_tools_items = array();
$khazaf_tools_pairs = array(
	array( 'crLabel', 'crNumber', __( 'Commercial registration', 'khazaf-tools' ) ),
	array( 'vatLabel', 'vatNumber', __( 'VAT number', 'khazaf-tools' ) ),
);

foreach ( $khazaf_tools_pairs as $khazaf_tools_pair ) {
	$khazaf_tools_number = trim( sanitize_text_field( (string) ( $attributes[ $khazaf_tools_pair[1] ] ?? '' ) ) );
	if ( '' === $khazaf_tools_number ) {
		continue;
	}

	$khazaf_tools_label   = trim( sanitize_text_field( (string) ( $attributes[ $khazaf_tools_pair[0] ] ?? '' ) ) );
	$khazaf_tools_items[] = array(
		'label'  => '' !== $khazaf_tools_label ? $khazaf_tools_label : $khazaf_tools_pair[2],
		'number' => $khazaf_tools_number,
	);
}

if ( ! $khazaf_tools_items ) {
	return;
}

$khazaf_tools_url = esc_url( (string) ( $attributes['verifyUrl'] ?? '' ), array( 'https', 'http' ) );

$khazaf_tools_verify  = trim( sanitize_text_field( (string) ( $attributes['verifyLabel'] ?? '' ) ) );
$khazaf_tools_verify  = '' !== $khazaf_tools_verify ? $khazaf_tools_verify : __( 'Verify this business', 'khazaf-tools' );
$khazaf_tools_new_tab = ! empty( $attributes['openInNewTab'] );
?>
<p <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<?php foreach ( $khazaf_tools_items as $khazaf_tools_item ) : ?>
		<span class="wp-block-khazaf-tools-trust-line__item"><?php echo esc_html( $khazaf_tools_item['label'] ); ?> <bdi class="wp-block-khazaf-tools-trust-line__number" dir="ltr"><?php echo esc_html( $khazaf_tools_item['number'] ); ?></bdi></span>
	<?php endforeach; ?>
	<?php if ( $khazaf_tools_url ) : ?>
		<a class="wp-block-khazaf-tools-trust-line__verify" href="<?php echo $khazaf_tools_url; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped with esc_url() above. ?>"<?php echo $khazaf_tools_new_tab ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
			<?php echo khazaf_tools_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup with escaped values. ?>
			<span><?php echo esc_html( $khazaf_tools_verify ); ?></span>
			<?php if ( $khazaf_tools_new_tab ) : ?>
				<span class="khazaf-tools-visually-hidden"><?php esc_html_e( '(opens in a new tab)', 'khazaf-tools' ); ?></span>
			<?php endif; ?>
		</a>
	<?php endif; ?>
</p>
