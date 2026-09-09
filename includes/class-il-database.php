<?php
/**
 * Database schema and helper methods.
 *
 * @package    Inward_Loyalty_Rewards_Hub
 * @subpackage Inward_Loyalty_Rewards_Hub/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Inward_Loyalty_Database {

	/**
	 * Database version.
	 */
	const DB_VERSION = '1.0.0';

	/**
	 * Create custom tables using dbDelta.
	 */
	public static function create_tables() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// 1. Customer Points Table
		$table_customer_points = $wpdb->prefix . 'inward_loyalty_customer_points';
		$sql_customer_points   = "CREATE TABLE {$table_customer_points} (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL,
			points_balance int(11) NOT NULL DEFAULT 0,
			lifetime_points int(11) NOT NULL DEFAULT 0,
			current_tier_id bigint(20) DEFAULT 1,
			updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY user_id (user_id)
		) {$charset_collate};";
		dbDelta( $sql_customer_points );

		// 2. Points Log Table
		$table_points_log = $wpdb->prefix . 'inward_loyalty_points_log';
		$sql_points_log   = "CREATE TABLE {$table_points_log} (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL,
			order_id bigint(20) DEFAULT 0,
			points int(11) NOT NULL,
			type varchar(50) NOT NULL,
			description text,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY order_id (order_id)
		) {$charset_collate};";
		dbDelta( $sql_points_log );

		// 3. Loyalty Tiers Table
		$table_tiers = $wpdb->prefix . 'inward_loyalty_tiers';
		$sql_tiers   = "CREATE TABLE {$table_tiers} (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			name varchar(100) NOT NULL,
			min_spend decimal(10,2) NOT NULL DEFAULT 0.00,
			min_orders int(11) NOT NULL DEFAULT 0,
			points_multiplier decimal(4,2) NOT NULL DEFAULT 1.00,
			badge_color varchar(20) DEFAULT '#3b82f6',
			icon varchar(50) DEFAULT 'dashicons-star-filled',
			status varchar(20) DEFAULT 'active',
			PRIMARY KEY  (id)
		) {$charset_collate};";
		dbDelta( $sql_tiers );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		// Auto Migration from legacy tables if present
		$legacy_tier_tables = array( $wpdb->prefix . 'inlty_tiers', $wpdb->prefix . 'il_tiers' );
		foreach ( $legacy_tier_tables as $legacy_tiers ) {
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $legacy_tiers ) ) === $legacy_tiers ) {
				$new_count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_tiers} WHERE 1 = %d", 1 ) );
				if ( 0 === intval( $new_count ) ) {
					$wpdb->query( "INSERT INTO {$table_tiers} SELECT * FROM {$legacy_tiers}" );
					break;
				}
			}
		}

		$legacy_cp_tables = array( $wpdb->prefix . 'inlty_customer_points', $wpdb->prefix . 'il_customer_points' );
		foreach ( $legacy_cp_tables as $legacy_customer_points ) {
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $legacy_customer_points ) ) === $legacy_customer_points ) {
				$new_cp_count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_customer_points} WHERE 1 = %d", 1 ) );
				if ( 0 === intval( $new_cp_count ) ) {
					$wpdb->query( "INSERT INTO {$table_customer_points} SELECT * FROM {$legacy_customer_points}" );
					break;
				}
			}
		}

		$legacy_log_tables = array( $wpdb->prefix . 'inlty_points_log', $wpdb->prefix . 'il_points_log' );
		foreach ( $legacy_log_tables as $legacy_points_log ) {
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $legacy_points_log ) ) === $legacy_points_log ) {
				$new_log_count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_points_log} WHERE 1 = %d", 1 ) );
				if ( 0 === intval( $new_log_count ) ) {
					$wpdb->query( "INSERT INTO {$table_points_log} SELECT * FROM {$legacy_points_log}" );
					break;
				}
			}
		}

		// Seed Default Tiers if table empty
		$count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_tiers} WHERE 1 = %d", 1 ) );
		if ( 0 === intval( $count ) ) {
			$wpdb->insert(
				$table_tiers,
				array(
					'name'              => 'Bronze',
					'min_spend'         => 0.00,
					'min_orders'        => 0,
					'points_multiplier' => 1.00,
					'badge_color'       => '#cd7f32',
					'icon'              => 'dashicons-awards',
					'status'            => 'active',
				)
			);
			$wpdb->insert(
				$table_tiers,
				array(
					'name'              => 'Silver',
					'min_spend'         => 10000.00,
					'min_orders'        => 0,
					'points_multiplier' => 1.25,
					'badge_color'       => '#94a3b8',
					'icon'              => 'dashicons-awards',
					'status'            => 'active',
				)
			);
			$wpdb->insert(
				$table_tiers,
				array(
					'name'              => 'Gold',
					'min_spend'         => 25000.00,
					'min_orders'        => 0,
					'points_multiplier' => 1.50,
					'badge_color'       => '#eab308',
					'icon'              => 'dashicons-awards',
					'status'            => 'active',
				)
			);
			$wpdb->insert(
				$table_tiers,
				array(
					'name'              => 'Platinum',
					'min_spend'         => 50000.00,
					'min_orders'        => 0,
					'points_multiplier' => 2.00,
					'badge_color'       => '#6366f1',
					'icon'              => 'dashicons-awards',
					'status'            => 'active',
				)
			);
		} else {
			// Ensure Bronze tier is starter tier at 0.00 spend
			$wpdb->query( $wpdb->prepare( "UPDATE {$table_tiers} SET min_spend = %f WHERE LOWER(name) LIKE %s", 0.00, '%bronze%' ) );
		}

		// 4. Rewards Table
		$table_rewards = $wpdb->prefix . 'inward_loyalty_rewards';
		$sql_rewards   = "CREATE TABLE {$table_rewards} (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			title varchar(255) NOT NULL,
			description text,
			points_required int(11) NOT NULL,
			reward_type varchar(50) NOT NULL,
			discount_value decimal(10,2) NOT NULL DEFAULT 0.00,
			status varchar(20) DEFAULT 'active',
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id)
		) {$charset_collate};";
		dbDelta( $sql_rewards );

		$legacy_reward_tables = array( $wpdb->prefix . 'inlty_rewards', $wpdb->prefix . 'il_rewards' );
		foreach ( $legacy_reward_tables as $legacy_rewards ) {
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $legacy_rewards ) ) === $legacy_rewards ) {
				$new_rw_count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_rewards} WHERE 1 = %d", 1 ) );
				if ( 0 === intval( $new_rw_count ) ) {
					$wpdb->query( "INSERT INTO {$table_rewards} SELECT * FROM {$legacy_rewards}" );
					break;
				}
			}
		}

		// Seed Sample Rewards if empty
		$reward_count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_rewards} WHERE 1 = %d", 1 ) );
		if ( 0 === intval( $reward_count ) ) {
			$curr = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : 'LKR';
			$wpdb->insert(
				$table_rewards,
				array(
					'title'           => sprintf( '%s 500 Discount Voucher', $curr ),
					'description'     => sprintf( 'Redeem 500 points to get %s 500 off your next order.', $curr ),
					'points_required' => 500,
					'reward_type'     => 'fixed_discount',
					'discount_value'  => 500.00,
					'status'          => 'active',
				)
			);
			$wpdb->insert(
				$table_rewards,
				array(
					'title'           => '10% Store Discount Voucher',
					'description'     => 'Redeem 1000 points to get a 10% discount on your entire order.',
					'points_required' => 1000,
					'reward_type'     => 'percent_discount',
					'discount_value'  => 10.00,
					'status'          => 'active',
				)
			);
			$wpdb->insert(
				$table_rewards,
				array(
					'title'           => 'Free Shipping Voucher',
					'description'     => 'Redeem 300 points to get free shipping on any order.',
					'points_required' => 300,
					'reward_type'     => 'free_shipping',
					'discount_value'  => 0.00,
					'status'          => 'active',
				)
			);
		}

		// 5. Product / Book Reviews Table (Star Reviewer System)
		$table_reviews = $wpdb->prefix . 'inward_loyalty_reviews';
		$sql_reviews   = "CREATE TABLE {$table_reviews} (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL,
			product_id bigint(20) DEFAULT 0,
			product_title varchar(255) DEFAULT '',
			review_type varchar(20) NOT NULL DEFAULT 'text',
			review_content text,
			video_url varchar(255) DEFAULT '',
			comment_id bigint(20) DEFAULT 0,
			review_points int(11) NOT NULL DEFAULT 1,
			status varchar(20) NOT NULL DEFAULT 'approved',
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY status (status)
		) {$charset_collate};";
		dbDelta( $sql_reviews );

		$legacy_rev_tables = array( $wpdb->prefix . 'inlty_reviews', $wpdb->prefix . 'il_reviews' );
		foreach ( $legacy_rev_tables as $legacy_reviews ) {
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $legacy_reviews ) ) === $legacy_reviews ) {
				$new_rev_count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_reviews} WHERE 1 = %d", 1 ) );
				if ( 0 === intval( $new_rev_count ) ) {
					$wpdb->query( "INSERT INTO {$table_reviews} SELECT * FROM {$legacy_reviews}" );
					break;
				}
			}
		}
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		update_option( 'inward_loyalty_db_version', self::DB_VERSION );
	}
}