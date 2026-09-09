<?php
/**
 * Plugin Name: Inward Loyalty Rewards Hub
 * Plugin URI:  https://wordpress.org/plugins/inward-loyalty-rewards-hub
 * Description: Comprehensive WooCommerce Loyalty Points, Rewards, and Multi-Tier Customer Engagement System.
 * Version:     1.0.0
 * Author:      inscript2026
 * Author URI:  https://wordpress.org/plugins/inward-loyalty-rewards-hub
 * License:     GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: inward-loyalty-rewards-hub
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 9.6
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Current plugin version and paths.
 */
define( 'INWARD_LOYALTY_VERSION', '1.0.0' );
define( 'INWARD_LOYALTY_PATH', plugin_dir_path( __FILE__ ) );
define( 'INWARD_LOYALTY_URL', plugin_dir_url( __FILE__ ) );
define( 'INWARD_LOYALTY_BASENAME', plugin_basename( __FILE__ ) );
define( 'INWARD_LOYALTY_PLUGIN_FILE', __FILE__ );

/**
 * The code that runs during plugin activation.
 */
function inward_loyalty_activate() {
	require_once INWARD_LOYALTY_PATH . 'includes/class-il-activator.php';
	Inward_Loyalty_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 */
function inward_loyalty_deactivate() {
	require_once INWARD_LOYALTY_PATH . 'includes/class-il-deactivator.php';
	Inward_Loyalty_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'inward_loyalty_activate' );
register_deactivation_hook( __FILE__, 'inward_loyalty_deactivate' );

/**
 * Declare WooCommerce feature compatibility (HPOS / Custom Order Tables, Cart & Checkout Blocks).
 */
add_action( 'before_woocommerce_init', function() {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
} );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require_once INWARD_LOYALTY_PATH . 'includes/class-il-plugin.php';

/**
 * Begins execution of the plugin.
 */
function inward_loyalty_run() {
	$plugin = new Inward_Loyalty_Plugin();
	$plugin->run();
}

inward_loyalty_run();
