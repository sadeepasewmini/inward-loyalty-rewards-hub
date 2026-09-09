<?php
/**
 * Admin Transactions Table Data Provider.
 *
 * @package Inward_Loyalty_Rewards_Hub
 * @subpackage Inward_Loyalty_Rewards_Hub/includes/admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Inward_Loyalty_Admin_Transactions {

	/**
	 * Get paginated transaction logs with filtering.
	 *
	 * @param int    $page
	 * @param int    $per_page
	 * @param string $type_filter
	 * @return array
	 */
	public static function get_transactions( $page = 1, $per_page = 20, $type_filter = '' ) {
		global $wpdb;

		$table_log = $wpdb->prefix . 'inward_loyalty_points_log';
		$table_u   = $wpdb->users;

		$page     = max( 1, intval( $page ) );
		$per_page = max( 1, intval( $per_page ) );
		$offset   = ( $page - 1 ) * $per_page;

		$where_clauses = array( '1=1' );
		$params        = array();

		if ( ! empty( $type_filter ) ) {
			$where_clauses[] = 'l.type = %s';
			$params[]        = $type_filter;
		}

		$where_sql = implode( ' AND ', $where_clauses );

		$sql = "SELECT l.*, u.user_login, u.display_name, u.user_email 
		        FROM {$table_log} l
		        LEFT JOIN {$table_u} u ON l.user_id = u.ID
		        WHERE {$where_sql}
		        ORDER BY l.created_at DESC
		        LIMIT %d OFFSET %d";

		$query_params = array_merge( $params, array( $per_page, $offset ) );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$items        = $wpdb->get_results( $wpdb->prepare( $sql, $query_params ) );

		// Count total
		$count_sql = "SELECT COUNT(*) FROM {$table_log} l WHERE {$where_sql}";
		if ( ! empty( $params ) ) {
			$total = $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) );
		} else {
			$total = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_log} l WHERE 1 = %d", 1 ) );
		}
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return array(
			'items' => $items,
			'total' => intval( $total ),
		);
	}
}

if ( ! class_exists( 'Infinity_Loyalty_Admin_Transactions' ) ) {
	class_alias( 'Inward_Loyalty_Admin_Transactions', 'Infinity_Loyalty_Admin_Transactions' );
}
if ( ! class_exists( 'Inward_Loyalty_Admin_Transactions' ) ) {
	class_alias( 'Inward_Loyalty_Admin_Transactions', 'Inward_Loyalty_Admin_Transactions' );
}

