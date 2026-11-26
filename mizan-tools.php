<?php
/**
 * Plugin Name:          Mizan Tools
 * Plugin URI:           https://bysltan.com/themes/mizan-tools
 * Description:          Honest store blocks for WooCommerce: free-shipping bar, delivery promise, WhatsApp, trust line, sticky add to cart, dark mode, riyal sign.
 * Version:              1.0.0
 * Requires at least:    7.1
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               Sultan
 * Author URI:           https://bysltan.com/themes
 * License:              GPLv2 or later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          mizan-tools
 * Domain Path:          /languages
 * WC requires at least: 11.3
 * WC tested up to:      11.3
 *
 * @package mizan-tools
 * @author Sultan <https://bysltan.com/themes>
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MIZAN_TOOLS_VERSION', '1.0.0' );
define( 'MIZAN_TOOLS_FILE', __FILE__ );
define( 'MIZAN_TOOLS_DIR', plugin_dir_path( __FILE__ ) );
define( 'MIZAN_TOOLS_URL', plugin_dir_url( __FILE__ ) );

require_once MIZAN_TOOLS_DIR . 'includes/i18n.php';
require_once MIZAN_TOOLS_DIR . 'includes/settings.php';
require_once MIZAN_TOOLS_DIR . 'includes/currency.php';
require_once MIZAN_TOOLS_DIR . 'includes/free-shipping.php';
require_once MIZAN_TOOLS_DIR . 'includes/whatsapp.php';
require_once MIZAN_TOOLS_DIR . 'includes/search.php';
require_once MIZAN_TOOLS_DIR . 'includes/variable-discount.php';
require_once MIZAN_TOOLS_DIR . 'includes/color-scheme.php';
require_once MIZAN_TOOLS_DIR . 'includes/blocks.php';
require_once MIZAN_TOOLS_DIR . 'includes/patterns.php';

/**
 * Tells WooCommerce that the plugin does not touch order storage and works
 * with the block-based cart and checkout.
 *
 * @return void
 */
function mizan_tools_declare_wc_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', MIZAN_TOOLS_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', MIZAN_TOOLS_FILE, true );
	}
}
add_action( 'before_woocommerce_init', 'mizan_tools_declare_wc_compatibility' );
