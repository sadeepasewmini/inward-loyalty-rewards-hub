<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package Inward_Loyalty_Rewards_Hub
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) && ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Perform complete uninstallation and cleanup if configured.
 */
function inward_loyalty_uninstall_plugin() {
	$clean_on_uninstall = get_option( 'inward_loyalty_delete_data_on_uninstall', false );
	if ( false === $clean_on_uninstall ) {
		$clean_on_uninstall = get_option( 'inlty_delete_data_on_uninstall', false );
	}
	if ( false === $clean_on_uninstall ) {
		$clean_on_uninstall = get_option( 'il_delete_data_on_uninstall', false );
	}

	if ( ! $clean_on_uninstall ) {
		return;
	}

	global $wpdb;

	// Drop custom DB tables
	$tables = array(
		$wpdb->prefix . 'inward_loyalty_customer_points',
		$wpdb->prefix . 'inward_loyalty_points_log',
		$wpdb->prefix . 'inward_loyalty_rewards',
		$wpdb->prefix . 'inward_loyalty_tiers',
		$wpdb->prefix . 'inward_loyalty_reviews',
		$wpdb->prefix . 'inlty_customer_points',
		$wpdb->prefix . 'inlty_points_log',
		$wpdb->prefix . 'inlty_rewards',
		$wpdb->prefix . 'inlty_tiers',
		$wpdb->prefix . 'inlty_reviews',
		$wpdb->prefix . 'il_customer_points',
		$wpdb->prefix . 'il_points_log',
		$wpdb->prefix . 'il_rewards',
		$wpdb->prefix . 'il_tiers',
		$wpdb->prefix . 'il_reviews',
	);

	foreach ( $tables as $table ) {
		$escaped_table = esc_sql( $table );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$wpdb->query( "DROP TABLE IF EXISTS `{$escaped_table}`" );
	}

	// Delete plugin options
	delete_option( 'inward_loyalty_settings' );
	delete_option( 'inward_loyalty_db_version' );
	delete_option( 'inward_loyalty_delete_data_on_uninstall' );
	delete_option( 'inward_loyalty_flush_rewrite_needed' );
	delete_option( 'inlty_settings' );
	delete_option( 'inlty_db_version' );
	delete_option( 'inlty_delete_data_on_uninstall' );
	delete_option( 'inlty_flush_rewrite_needed' );
	delete_option( 'il_settings' );
	delete_option( 'il_db_version' );
	delete_option( 'il_delete_data_on_uninstall' );
	delete_option( 'il_flush_rewrite_needed_v5' );
}

inward_loyalty_uninstall_plugin();
