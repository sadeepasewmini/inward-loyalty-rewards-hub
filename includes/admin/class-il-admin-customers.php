<?php
/**
 * Admin Customers Table Data Provider.
 *
 * @package Inward_Loyalty_Rewards_Hub
 * @subpackage Inward_Loyalty_Rewards_Hub/includes/admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Inward_Loyalty_Admin_Customers {

	/**
	 * Fetch customer list with pagination and search.
	 *
	 * @param int    $page
	 * @param int    $per_page
	 * @param string $search
	 * @return array
	 */
	public static function get_customers( $page = 1, $per_page = 20, $search = '' ) {
		global $wpdb;

		// Ensure existing WordPress users are synced into loyalty database
		Inward_Loyalty_Customers::sync_all_wp_users();

		$table_cp = $wpdb->prefix . 'inward_loyalty_customer_points';
		$table_u  = $wpdb->users;

		$page     = max( 1, intval( $page ) );
		$per_page = max( 1, intval( $per_page ) );
		$offset   = ( $page - 1 ) * $per_page;

		$where_clauses = array( '1=1' );
		$params        = array();

		if ( ! empty( $search ) ) {
			$where_clauses[] = '(u.user_login LIKE %s OR u.user_email LIKE %s OR u.display_name LIKE %s)';
			$like            = '%' . $wpdb->esc_like( $search ) . '%';
			$params[]        = $like;
			$params[]        = $like;
			$params[]        = $like;
		}

		$where_sql = implode( ' AND ', $where_clauses );

		$sql = "SELECT cp.*, u.user_login, u.user_email, u.display_name 
		        FROM {$table_cp} cp
		        LEFT JOIN {$table_u} u ON cp.user_id = u.ID
		        WHERE {$where_sql}
		        ORDER BY cp.points_balance DESC
		        LIMIT %d OFFSET %d";

		$query_params = array_merge( $params, array( $per_page, $offset ) );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results      = $wpdb->get_results( $wpdb->prepare( $sql, $query_params ) );

		// Count total
		$count_sql = "SELECT COUNT(*) FROM {$table_cp} cp LEFT JOIN {$table_u} u ON cp.user_id = u.ID WHERE {$where_sql}";
		if ( ! empty( $params ) ) {
			$total = $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) );
		} else {
			$total = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_cp} cp LEFT JOIN {$table_u} u ON cp.user_id = u.ID WHERE 1 = %d", 1 ) );
		}
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return array(
			'items' => $results,
			'total' => intval( $total ),
		);
	}
}

if ( ! class_exists( 'Infinity_Loyalty_Admin_Customers' ) ) {
	class_alias( 'Inward_Loyalty_Admin_Customers', 'Infinity_Loyalty_Admin_Customers' );
}
if ( ! class_exists( 'Inward_Loyalty_Admin_Customers' ) ) {
	class_alias( 'Inward_Loyalty_Admin_Customers', 'Inward_Loyalty_Admin_Customers' );
}

