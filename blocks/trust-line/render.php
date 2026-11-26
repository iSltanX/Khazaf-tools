<?php
/**
 * Business Trust Line — server render.
 *
 * The verification link appears only when the store owner adds one, so the
 * block never claims a verification shoppers cannot check.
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

$mizan_tools_items = array();
$mizan_tools_pairs = array(
	array( 'crLabel', 'crNumber', __( 'Commercial registration', 'mizan-tools' ) ),
	array( 'vatLabel', 'vatNumber', __( 'VAT number', 'mizan-tools' ) ),
);

foreach ( $mizan_tools_pairs as $mizan_tools_pair ) {
	$mizan_tools_number = trim( sanitize_text_field( (string) ( $attributes[ $mizan_tools_pair[1] ] ?? '' ) ) );
	if ( '' === $mizan_tools_number ) {
		continue;
	}

	$mizan_tools_label   = trim( sanitize_text_field( (string) ( $attributes[ $mizan_tools_pair[0] ] ?? '' ) ) );
	$mizan_tools_items[] = array(
		'label'  => '' !== $mizan_tools_label ? $mizan_tools_label : $mizan_tools_pair[2],
		'number' => $mizan_tools_number,
	);
}

$mizan_tools_url = esc_url( (string) ( $attributes['verifyUrl'] ?? '' ), array( 'https', 'http' ) );

if ( ! $mizan_tools_items && ! $mizan_tools_url ) {
	return;
}

$mizan_tools_verify  = trim( sanitize_text_field( (string) ( $attributes['verifyLabel'] ?? '' ) ) );
$mizan_tools_verify  = '' !== $mizan_tools_verify ? $mizan_tools_verify : __( 'Verify this business', 'mizan-tools' );
$mizan_tools_new_tab = ! empty( $attributes['openInNewTab'] );
?>
<p <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<?php foreach ( $mizan_tools_items as $mizan_tools_item ) : ?>
		<span class="wp-block-mizan-tools-trust-line__item"><?php echo esc_html( $mizan_tools_item['label'] ); ?> <bdi class="wp-block-mizan-tools-trust-line__number" dir="ltr"><?php echo esc_html( $mizan_tools_item['number'] ); ?></bdi></span>
	<?php endforeach; ?>
	<?php if ( $mizan_tools_url ) : ?>
		<a class="wp-block-mizan-tools-trust-line__verify" href="<?php echo $mizan_tools_url; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped with esc_url() above. ?>"<?php echo $mizan_tools_new_tab ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
			<?php echo mizan_tools_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup with escaped values. ?>
			<span><?php echo esc_html( $mizan_tools_verify ); ?></span>
			<?php if ( $mizan_tools_new_tab ) : ?>
				<span class="mizan-tools-visually-hidden"><?php esc_html_e( '(opens in a new tab)', 'mizan-tools' ); ?></span>
			<?php endif; ?>
		</a>
	<?php endif; ?>
</p>
