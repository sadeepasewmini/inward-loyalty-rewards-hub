<?php
/**
 * Fired during plugin deactivation.
 *
 * @package    Inward_Loyalty_Rewards_Hub
 * @subpackage Inward_Loyalty_Rewards_Hub/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Inward_Loyalty_Deactivator {

	/**
	 * Run deactivation cleanups.
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}
}
