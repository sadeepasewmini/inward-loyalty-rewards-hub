<?php
/**
 * Fired during plugin activation.
 *
 * @package    Inward_Loyalty_Rewards_Hub
 * @subpackage Inward_Loyalty_Rewards_Hub/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Inward_Loyalty_Activator {

	/**
	 * Run setup procedures on plugin activation.
	 */
	public static function activate() {
		require_once INWARD_LOYALTY_PATH . 'includes/class-il-database.php';
		require_once INWARD_LOYALTY_PATH . 'includes/class-il-settings.php';
		require_once INWARD_LOYALTY_PATH . 'includes/class-il-customers.php';

		// Create database tables
		Inward_Loyalty_Database::create_tables();

		// Populate default settings
		Inward_Loyalty_Settings::set_defaults();

		// Mark rewrite rules to be flushed on next load
		update_option( 'inward_loyalty_flush_rewrite_needed', '1' );
	}
}
