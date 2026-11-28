<?php
/**
 * Block patterns that combine the plugin's blocks. Themes never call these
 * blocks themselves; store owners insert them, or these patterns, from the
 * editor.
 *
 * @package khazaf-tools
 * @author Sultan <https://bysltan.com/themes>
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the pattern category and the patterns.
 *
 * @return void
 */
function khazaf_tools_register_patterns() {
	register_block_pattern_category(
		'khazaf-tools',
		array(
			'label'       => __( 'Khazaf Tools', 'khazaf-tools' ),
			'description' => __( 'Store blocks from the Khazaf Tools plugin.', 'khazaf-tools' ),
		)
	);

	register_block_pattern(
		'khazaf-tools/product-assurances',
		array(
			'title'       => __( 'Shipping, delivery and help', 'khazaf-tools' ),
			'description' => __( 'Free-shipping progress, your delivery promise and a WhatsApp button, stacked. Fits under the Add to cart button or in the cart.', 'khazaf-tools' ),
			'categories'  => array( 'khazaf-tools' ),
			'keywords'    => array( 'shipping', 'delivery', 'whatsapp' ),
			'content'     => '<!-- wp:group {"metadata":{"name":' . wp_json_encode( __( 'Shipping, delivery and help', 'khazaf-tools' ) ) . '},"style":{"spacing":{"blockGap":"var:preset|spacing|30"}},"layout":{"type":"flex","orientation":"vertical","justifyContent":"stretch"}} -->
<div class="wp-block-group"><!-- wp:khazaf-tools/free-shipping-bar /-->

<!-- wp:khazaf-tools/delivery-promise /-->

<!-- wp:khazaf-tools/whatsapp-button /--></div>
<!-- /wp:group -->',
		)
	);

	register_block_pattern(
		'khazaf-tools/business-details',
		array(
			'title'       => __( 'Business details in the footer', 'khazaf-tools' ),
			'description' => __( 'Your commercial registration and VAT numbers on one quiet line, with an optional link to the page where shoppers can check them. Fits at the bottom of the footer and of the checkout footer. It shows nothing until you add a number.', 'khazaf-tools' ),
			'categories'  => array( 'khazaf-tools', 'footer' ),
			'keywords'    => array( 'commercial registration', 'vat', 'footer', 'trust' ),
			'content'     => '<!-- wp:group {"metadata":{"name":' . wp_json_encode( __( 'Business details in the footer', 'khazaf-tools' ) ) . '},"style":{"spacing":{"padding":{"top":"var:preset|spacing|20","bottom":"var:preset|spacing|20"}}},"fontSize":"small","layout":{"type":"constrained"}} -->
<div class="wp-block-group has-small-font-size" style="padding-top:var(--wp--preset--spacing--20);padding-bottom:var(--wp--preset--spacing--20)"><!-- wp:khazaf-tools/trust-line /--></div>
<!-- /wp:group -->',
		)
	);

	register_block_pattern(
		'khazaf-tools/store-details',
		array(
			'title'       => __( 'Business details and dark mode', 'khazaf-tools' ),
			'description' => __( 'Your registration and VAT numbers beside a dark mode toggle. Fits at the bottom of the footer.', 'khazaf-tools' ),
			'categories'  => array( 'khazaf-tools', 'footer' ),
			'keywords'    => array( 'commercial registration', 'vat', 'dark mode' ),
			'content'     => '<!-- wp:group {"metadata":{"name":' . wp_json_encode( __( 'Business details and dark mode', 'khazaf-tools' ) ) . '},"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"center"}} -->
<div class="wp-block-group"><!-- wp:khazaf-tools/trust-line /-->

<!-- wp:khazaf-tools/color-scheme-toggle /--></div>
<!-- /wp:group -->',
		)
	);
}
add_action( 'init', 'khazaf_tools_register_patterns' );
