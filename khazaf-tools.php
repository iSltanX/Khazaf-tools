<?php
/**
 * Plugin Name:          Khazaf Tools
 * Plugin URI:           https://bysltan.com/themes/khazaf-tools
 * Description:          Blocks for WooCommerce: free-shipping progress, a delivery promise, a WhatsApp button, business details, a sticky add-to-cart bar and a dark mode toggle. Three options: the new Saudi riyal symbol, Arabic search and discounts on products with options.
 * Version:              1.1.0
 * Requires at least:    7.1
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               Sultan
 * Author URI:           https://bysltan.com/themes
 * License:              GPLv2 or later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          khazaf-tools
 * Domain Path:          /languages
 * WC requires at least: 11.3
 * WC tested up to:      11.3
 *
 * @package khazaf-tools
 * @author Sultan <https://bysltan.com/themes>
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KHAZAF_TOOLS_VERSION', '1.1.0' );
define( 'KHAZAF_TOOLS_FILE', __FILE__ );
define( 'KHAZAF_TOOLS_DIR', plugin_dir_path( __FILE__ ) );
define( 'KHAZAF_TOOLS_URL', plugin_dir_url( __FILE__ ) );

require_once KHAZAF_TOOLS_DIR . 'includes/i18n.php';
require_once KHAZAF_TOOLS_DIR . 'includes/settings.php';
require_once KHAZAF_TOOLS_DIR . 'includes/currency.php';
require_once KHAZAF_TOOLS_DIR . 'includes/free-shipping.php';
require_once KHAZAF_TOOLS_DIR . 'includes/whatsapp.php';
require_once KHAZAF_TOOLS_DIR . 'includes/search.php';
require_once KHAZAF_TOOLS_DIR . 'includes/variable-discount.php';
require_once KHAZAF_TOOLS_DIR . 'includes/color-scheme.php';
require_once KHAZAF_TOOLS_DIR . 'includes/blocks.php';
require_once KHAZAF_TOOLS_DIR . 'includes/patterns.php';

/**
 * Tells WooCommerce that the plugin does not touch order storage and works
 * with the block-based cart and checkout.
 *
 * @return void
 */
function khazaf_tools_declare_wc_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', KHAZAF_TOOLS_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', KHAZAF_TOOLS_FILE, true );
	}
}
add_action( 'before_woocommerce_init', 'khazaf_tools_declare_wc_compatibility' );
