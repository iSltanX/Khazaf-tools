<?php
/**
 * Block registration. Every block lives in blocks/<name>/ with its own
 * block.json, editor script, render.php and stylesheet, and is rendered on
 * the server, so turning the plugin off simply removes the blocks from the
 * storefront.
 *
 * @package khazaf-tools
 * @author Sultan <https://bysltan.com/themes>
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The plugin's blocks, by folder name.
 *
 * @return string[]
 */
function khazaf_tools_block_names() {
	return array(
		'free-shipping-bar',
		'delivery-promise',
		'whatsapp-button',
		'trust-line',
		'sticky-add-to-cart',
		'color-scheme-toggle',
	);
}

/**
 * Registers the shared assets and every block.
 *
 * @return void
 */
function khazaf_tools_register_blocks() {
	wp_register_style( 'khazaf-tools-common', KHAZAF_TOOLS_URL . 'assets/css/common.css', array(), KHAZAF_TOOLS_VERSION );
	wp_register_script( 'khazaf-tools-editor-data', false, array(), KHAZAF_TOOLS_VERSION, true );

	foreach ( khazaf_tools_block_names() as $name ) {
		$block_type = register_block_type( KHAZAF_TOOLS_DIR . 'blocks/' . $name );

		if ( $block_type ) {
			foreach ( $block_type->editor_script_handles as $handle ) {
				khazaf_tools_set_script_translations( $handle );
			}
		}
	}
}
add_action( 'init', 'khazaf_tools_register_blocks' );

/**
 * Shares store facts with the editor scripts, so the blocks can explain what
 * they will show (and why they might show nothing) without guessing.
 *
 * @return void
 */
function khazaf_tools_editor_data() {
	$rule       = khazaf_tools_free_shipping_rule();
	$variations = array();

	foreach ( khazaf_tools_style_variations() as $variation ) {
		$variations[] = array(
			'slug'  => $variation['slug'],
			'title' => $variation['title'],
			'dark'  => $variation['dark'],
		);
	}

	$dark = khazaf_tools_dark_variation();

	$data = array(
		'freeShipping'      => $rule ? array(
			'threshold' => khazaf_tools_plain_price( $rule['min_amount'] ),
			'zone'      => $rule['zone'],
		) : null,
		'shippingUrl'       => admin_url( 'admin.php?page=wc-settings&tab=shipping' ),
		'callingCode'       => khazaf_tools_calling_code(),
		'variations'        => $variations,
		'defaultDark'       => $dark ? $dark['slug'] : '',
		'siteIsDark'        => khazaf_tools_site_is_dark(),
		'sampleRemaining'   => $rule ? khazaf_tools_plain_price( min( $rule['min_amount'], max( 1, round( $rule['min_amount'] * 0.1 ) ) ) ) : '',
		'samplePercentDone' => 90,
	);

	wp_add_inline_script( 'khazaf-tools-editor-data', 'window.khazafToolsEditor = ' . wp_json_encode( $data ) . ';', 'before' );
}
add_action( 'enqueue_block_editor_assets', 'khazaf_tools_editor_data' );

/**
 * Inline icons, drawn with a 1.5px line like the rest of the interface.
 *
 * @param string $name Icon name.
 * @param string $extra_class Extra class.
 * @return string SVG markup, hidden from assistive technology.
 */
function khazaf_tools_icon( $name, $extra_class = '' ) {
	$paths = array(
		'truck'    => 'M2.5 6.5h11v9h-11zM13.5 9.5h4l3 3.2v2.8h-7M6.5 18.5a1.8 1.8 0 1 0 0-3.6 1.8 1.8 0 0 0 0 3.6ZM17 18.5a1.8 1.8 0 1 0 0-3.6 1.8 1.8 0 0 0 0 3.6Z',
		'clock'    => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM12 7v5l3.5 2',
		'store'    => 'M4 9.5V20h16V9.5M3 9.5l1.8-5h14.4l1.8 5M3 9.5c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3M9.5 20v-5h5v5',
		'chat'     => 'M20 12a8 8 0 0 1-11.6 7.1L4 20l1-4A8 8 0 1 1 20 12Z',
		'shield'   => 'M12 3l7.5 3v5.5c0 4.6-3.2 8.2-7.5 9.5-4.3-1.3-7.5-4.9-7.5-9.5V6L12 3ZM8.8 12.2l2.2 2.2 4.3-4.5',
		'external' => 'M14 4h6v6M20 4l-9 9M18 14v6H4V6h6',
		'moon'     => 'M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5Z',
		'sun'      => 'M12 16.5a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9ZM12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4',
	);

	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}

	return sprintf(
		'<svg class="khazaf-tools-icon%1$s" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="%2$s"></path></svg>',
		$extra_class ? ' ' . esc_attr( $extra_class ) : '',
		esc_attr( $paths[ $name ] )
	);
}

/**
 * Tags allowed in text the store owner writes in a block.
 *
 * @return array
 */
function khazaf_tools_inline_allowed_html() {
	return array(
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
		'br'     => array(),
		'bdi'    => array( 'dir' => true ),
		'span'   => array( 'class' => true ),
		'a'      => array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
		),
	);
}

/**
 * Tags allowed in price markup from WooCommerce. wp_kses_post() alone would
 * drop the <bdi> that keeps the number and symbol in order, and the
 * attributes WooCommerce adds to the symbol.
 *
 * @return array
 */
function khazaf_tools_price_allowed_html() {
	$allowed = wp_kses_allowed_html( 'post' );

	$allowed['bdi']  = array();
	$allowed['span'] = array_merge(
		$allowed['span'] ?? array(),
		array(
			'class'       => true,
			'aria-hidden' => true,
			'translate'   => true,
			'dir'         => true,
		)
	);

	return $allowed;
}
