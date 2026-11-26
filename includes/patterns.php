<?php
/**
 * Block patterns that combine the plugin's blocks. Themes never call these
 * blocks themselves; store owners insert them, or these patterns, from the
 * editor.
 *
 * @package mizan-tools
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
function mizan_tools_register_patterns() {
	register_block_pattern_category(
		'mizan-tools',
		array(
			'label'       => __( 'Mizan Tools', 'mizan-tools' ),
			'description' => __( 'Store blocks from the Mizan Tools plugin.', 'mizan-tools' ),
		)
	);

	register_block_pattern(
		'mizan-tools/product-assurances',
		array(
			'title'       => __( 'Shipping, delivery and help', 'mizan-tools' ),
			'description' => __( 'Free-shipping progress, your delivery promise and a WhatsApp button, stacked. Fits under the Add to cart button or in the cart.', 'mizan-tools' ),
			'categories'  => array( 'mizan-tools' ),
			'keywords'    => array( 'shipping', 'delivery', 'whatsapp' ),
			'content'     => '<!-- wp:group {"metadata":{"name":' . wp_json_encode( __( 'Shipping, delivery and help', 'mizan-tools' ) ) . '},"style":{"spacing":{"blockGap":"var:preset|spacing|30"}},"layout":{"type":"flex","orientation":"vertical","justifyContent":"stretch"}} -->
<div class="wp-block-group"><!-- wp:mizan-tools/free-shipping-bar /-->

<!-- wp:mizan-tools/delivery-promise /-->

<!-- wp:mizan-tools/whatsapp-button /--></div>
<!-- /wp:group -->',
		)
	);

	register_block_pattern(
		'mizan-tools/business-details',
		array(
			'title'       => __( 'Business details', 'mizan-tools' ),
			'description' => __( 'Your commercial registration and VAT numbers on one quiet line, with an optional link to the page where shoppers can check them. Fits at the bottom of the footer and of the checkout footer. It shows nothing until you add a number.', 'mizan-tools' ),
			'categories'  => array( 'mizan-tools', 'footer' ),
			'keywords'    => array( 'commercial registration', 'vat', 'footer', 'trust' ),
			'content'     => '<!-- wp:group {"metadata":{"name":' . wp_json_encode( __( 'Business details', 'mizan-tools' ) ) . '},"style":{"spacing":{"padding":{"top":"var:preset|spacing|20","bottom":"var:preset|spacing|20"}}},"fontSize":"small","layout":{"type":"constrained"}} -->
<div class="wp-block-group has-small-font-size" style="padding-top:var(--wp--preset--spacing--20);padding-bottom:var(--wp--preset--spacing--20)"><!-- wp:mizan-tools/trust-line /--></div>
<!-- /wp:group -->',
		)
	);

	register_block_pattern(
		'mizan-tools/store-details',
		array(
			'title'       => __( 'Business details and dark mode', 'mizan-tools' ),
			'description' => __( 'Your registration and VAT numbers beside a dark mode toggle. Fits at the bottom of the footer.', 'mizan-tools' ),
			'categories'  => array( 'mizan-tools', 'footer' ),
			'keywords'    => array( 'commercial registration', 'vat', 'dark mode' ),
			'content'     => '<!-- wp:group {"metadata":{"name":' . wp_json_encode( __( 'Business details and dark mode', 'mizan-tools' ) ) . '},"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"center"}} -->
<div class="wp-block-group"><!-- wp:mizan-tools/trust-line /-->

<!-- wp:mizan-tools/color-scheme-toggle /--></div>
<!-- /wp:group -->',
		)
	);
}
add_action( 'init', 'mizan_tools_register_patterns' );
