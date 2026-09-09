<?php
/**
 * The core plugin class.
 *
 * @package    Inward_Loyalty_Rewards_Hub
 * @subpackage Inward_Loyalty_Rewards_Hub/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Inward_Loyalty_Plugin {

	/**
	 * Plugin loader constructor.
	 */
	public function __construct() {
		$this->load_dependencies();
	}

	/**
	 * Load all required class files.
	 */
	private function load_dependencies() {
		// Core Classes
		require_once INWARD_LOYALTY_PATH . 'includes/class-il-settings.php';
		require_once INWARD_LOYALTY_PATH . 'includes/class-il-database.php';
		require_once INWARD_LOYALTY_PATH . 'includes/class-il-points.php';
		require_once INWARD_LOYALTY_PATH . 'includes/class-il-rewards.php';
		require_once INWARD_LOYALTY_PATH . 'includes/class-il-customers.php';
		require_once INWARD_LOYALTY_PATH . 'includes/class-il-orders.php';
		require_once INWARD_LOYALTY_PATH . 'includes/class-il-reviews.php';
		require_once INWARD_LOYALTY_PATH . 'includes/class-il-ajax.php';
		require_once INWARD_LOYALTY_PATH . 'includes/class-il-hooks.php';

		// Admin Classes
		require_once INWARD_LOYALTY_PATH . 'includes/admin/class-il-admin.php';
		require_once INWARD_LOYALTY_PATH . 'includes/admin/class-il-admin-dashboard.php';
		require_once INWARD_LOYALTY_PATH . 'includes/admin/class-il-admin-customers.php';
		require_once INWARD_LOYALTY_PATH . 'includes/admin/class-il-admin-transactions.php';
		require_once INWARD_LOYALTY_PATH . 'includes/admin/class-il-admin-settings.php';

		// Frontend Classes
		require_once INWARD_LOYALTY_PATH . 'includes/frontend/class-il-frontend.php';
		require_once INWARD_LOYALTY_PATH . 'includes/frontend/class-il-my-account.php';
		require_once INWARD_LOYALTY_PATH . 'includes/frontend/class-il-checkout.php';
	}

	/**
	 * Run the plugin components.
	 */
	public function run() {
		// Ensure database schema is up-to-date
		$this->check_database();

		// Init Hooks & Order listeners
		new Inward_Loyalty_Orders();
		new Inward_Loyalty_Ajax();
		new Inward_Loyalty_Hooks();

		// Init Admin
		if ( is_admin() ) {
			new Inward_Loyalty_Admin();
		}

		// Init Frontend
		new Inward_Loyalty_Frontend();
		new Inward_Loyalty_My_Account();
		new Inward_Loyalty_Checkout();
	}

	/**
	 * Ensure database tables exist and are properly synced.
	 */
	private function check_database() {
		global $wpdb;
		$installed_ver = get_option( 'inward_loyalty_db_version', get_option( 'inlty_db_version', get_option( 'il_db_version', '0.0.0' ) ) );
		$table_log     = $wpdb->prefix . 'inward_loyalty_points_log';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$has_table     = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_log ) ) === $table_log );

		if ( ! $has_table || version_compare( $installed_ver, Inward_Loyalty_Database::DB_VERSION, '<' ) ) {
			Inward_Loyalty_Database::create_tables();
			Inward_Loyalty_Settings::set_defaults();
		}
	}
}
