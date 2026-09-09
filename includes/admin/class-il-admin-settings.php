<?php
/**
 * Admin Settings Provider.
 *
 * @package Inward_Loyalty_Rewards_Hub
 * @subpackage Inward_Loyalty_Rewards_Hub/includes/admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Inward_Loyalty_Admin_Settings {

	/**
	 * Get all loyalty membership tiers.
	 *
	 * @return array
	 */
	public static function get_tiers() {
		global $wpdb;
		if ( class_exists( 'Inward_Loyalty_Database' ) ) {
			Inward_Loyalty_Database::create_tables();
		}
		$table = $wpdb->prefix . 'inward_loyalty_tiers';

		// Auto-clean: Remove Muses tier if present and reassign to Bronze
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$muses_tier = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$table} WHERE LOWER(name) LIKE %s", '%muses%' ) );
		if ( $muses_tier ) {
			$bronze_id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE LOWER(name) LIKE %s", '%bronze%' ) );
			if ( $bronze_id ) {
				$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}inward_loyalty_customer_points SET current_tier_id = %d WHERE current_tier_id = %d", $bronze_id, $muses_tier->id ) );
			}
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE id = %d", $muses_tier->id ) );
		}

		// Ensure Bronze tier is the base starting tier with 0.00 min_spend
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET min_spend = %f WHERE LOWER(name) LIKE %s AND min_spend > %f", 0.00, '%bronze%', 0.00 ) );

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE 1 = %d ORDER BY min_spend ASC",
				1
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $results;
	}

	/**
	 * Save or update a membership tier.
	 *
	 * @param array $data Tier data.
	 * @return bool
	 */
	public static function save_tier( $data ) {
		global $wpdb;
		$table = $wpdb->prefix . 'inward_loyalty_tiers';

		$tier_id = isset( $data['id'] ) ? intval( $data['id'] ) : 0;
		$fields  = array(
			'name'              => sanitize_text_field( $data['name'] ),
			'min_spend'         => floatval( $data['min_spend'] ),
			'min_orders'        => isset( $data['min_orders'] ) ? intval( $data['min_orders'] ) : 0,
			'points_multiplier' => floatval( $data['points_multiplier'] ),
			'badge_color'       => sanitize_text_field( $data['badge_color'] ),
			'icon'              => isset( $data['icon'] ) ? sanitize_text_field( $data['icon'] ) : '',
			'status'            => isset( $data['status'] ) ? sanitize_text_field( $data['status'] ) : 'active',
		);

		if ( $tier_id > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			return (bool) $wpdb->update( $table, $fields, array( 'id' => $tier_id ) );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (bool) $wpdb->insert( $table, $fields );
	}
}

if ( ! class_exists( 'Infinity_Loyalty_Admin_Settings' ) ) {
	class_alias( 'Inward_Loyalty_Admin_Settings', 'Infinity_Loyalty_Admin_Settings' );
}
if ( ! class_exists( 'Inward_Loyalty_Admin_Settings' ) ) {
	class_alias( 'Inward_Loyalty_Admin_Settings', 'Inward_Loyalty_Admin_Settings' );
}

