<?php
/**
 * Admin Dashboard Data Provider.
 *
 * @package Inward_Loyalty_Rewards_Hub
 * @subpackage Inward_Loyalty_Rewards_Hub/includes/admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Inward_Loyalty_Admin_Dashboard {

	/**
	 * Get overview KPI statistics.
	 *
	 * @return array
	 */
	public static function get_stats() {
		global $wpdb;

		// Ensure existing WordPress users are synced into loyalty database
		Inward_Loyalty_Customers::sync_all_wp_users();

		$log_table      = $wpdb->prefix . 'inward_loyalty_points_log';
		$customer_table = $wpdb->prefix . 'inward_loyalty_customer_points';

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total_earned         = $wpdb->get_var( $wpdb->prepare( "SELECT SUM(points) FROM {$log_table} WHERE points > %d", 0 ) );
		$total_redeemed_raw   = $wpdb->get_var( $wpdb->prepare( "SELECT SUM(points) FROM {$log_table} WHERE points < %d", 0 ) );
		$total_members        = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$customer_table} WHERE 1 = %d", 1 ) );
		$total_active_balance = $wpdb->get_var( $wpdb->prepare( "SELECT SUM(points_balance) FROM {$customer_table} WHERE 1 = %d", 1 ) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return array(
			'total_earned'         => intval( $total_earned ),
			'total_redeemed'       => abs( intval( $total_redeemed_raw ) ),
			'total_members'        => intval( $total_members ),
			'total_active_balance' => intval( $total_active_balance ),
		);
	}

	/**
	 * Get top loyalty members.
	 *
	 * @param int $limit
	 * @return array
	 */
	public static function get_top_customers( $limit = 5 ) {
		global $wpdb;
		$table = $wpdb->prefix . 'inward_loyalty_customer_points';
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} ORDER BY lifetime_points DESC LIMIT %d",
				$limit
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $results;
	}

	/**
	 * Get recent points activity log.
	 *
	 * @param int $limit
	 * @return array
	 */
	public static function get_recent_activity( $limit = 5 ) {
		global $wpdb;
		$table = $wpdb->prefix . 'inward_loyalty_points_log';
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} ORDER BY created_at DESC LIMIT %d",
				$limit
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $results;
	}

	/**
	 * Get activity data for Chart analytics based on time period.
	 *
	 * @param string $period 'today', 'yesterday', '7days', '30days', '1year', or 'custom'.
	 * @param string $start_date Custom start date (Y-m-d).
	 * @param string $end_date Custom end date (Y-m-d).
	 * @return array
	 */
	public static function get_chart_data( $period = '30days', $start_date = '', $end_date = '' ) {
		global $wpdb;
		$log_table = $wpdb->prefix . 'inward_loyalty_points_log';

		$months = array();
		$now    = current_time( 'timestamp' );

		switch ( $period ) {
			case 'today':
				$today_start = wp_date( 'Y-m-d 00:00:00', $now );
				$today_end   = wp_date( 'Y-m-d 23:59:59', $now );

				$hours = array( '00:00', '04:00', '08:00', '12:00', '16:00', '20:00' );
				foreach ( $hours as $h ) {
					$months[ $h ] = array(
						'label'    => $h,
						'earned'   => 0,
						'redeemed' => 0,
					);
				}

				// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$results = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT 
							LPAD(FLOOR(HOUR(created_at)/4)*4, 2, '0') as hour_block,
							SUM(CASE WHEN points > %d THEN points ELSE 0 END) as earned,
							SUM(CASE WHEN points < %d THEN ABS(points) ELSE 0 END) as redeemed
						FROM {$log_table}
						WHERE created_at >= %s AND created_at <= %s
						GROUP BY hour_block
						ORDER BY hour_block ASC",
						0,
						0,
						$today_start,
						$today_end
					)
				);
				// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

				if ( ! empty( $results ) ) {
					foreach ( $results as $row ) {
						$h_key = sprintf( '%02d:00', intval( $row->hour_block ) );
						if ( isset( $months[ $h_key ] ) ) {
							$months[ $h_key ]['earned']   = intval( $row->earned );
							$months[ $h_key ]['redeemed'] = intval( $row->redeemed );
						}
					}
				}
				return array_values( $months );

			case 'yesterday':
				$yesterday_ts    = $now - DAY_IN_SECONDS;
				$yesterday_start = wp_date( 'Y-m-d 00:00:00', $yesterday_ts );
				$yesterday_end   = wp_date( 'Y-m-d 23:59:59', $yesterday_ts );

				$hours = array( '00:00', '04:00', '08:00', '12:00', '16:00', '20:00' );
				foreach ( $hours as $h ) {
					$months[ $h ] = array(
						'label'    => $h,
						'earned'   => 0,
						'redeemed' => 0,
					);
				}

				// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$results = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT 
							LPAD(FLOOR(HOUR(created_at)/4)*4, 2, '0') as hour_block,
							SUM(CASE WHEN points > %d THEN points ELSE 0 END) as earned,
							SUM(CASE WHEN points < %d THEN ABS(points) ELSE 0 END) as redeemed
						FROM {$log_table}
						WHERE created_at >= %s AND created_at <= %s
						GROUP BY hour_block
						ORDER BY hour_block ASC",
						0,
						0,
						$yesterday_start,
						$yesterday_end
					)
				);
				// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

				if ( ! empty( $results ) ) {
					foreach ( $results as $row ) {
						$h_key = sprintf( '%02d:00', intval( $row->hour_block ) );
						if ( isset( $months[ $h_key ] ) ) {
							$months[ $h_key ]['earned']   = intval( $row->earned );
							$months[ $h_key ]['redeemed'] = intval( $row->redeemed );
						}
					}
				}
				return array_values( $months );

			case '7days':
				$start_ts         = $now - ( 6 * DAY_IN_SECONDS );
				$start_date_bound = wp_date( 'Y-m-d 00:00:00', $start_ts );
				$end_date_bound   = wp_date( 'Y-m-d 23:59:59', $now );

				for ( $i = 6; $i >= 0; $i-- ) {
					$ts                  = $now - ( $i * DAY_IN_SECONDS );
					$date_key            = wp_date( 'Y-m-d', $ts );
					$date_label          = wp_date( 'D, M j', $ts );
					$months[ $date_key ] = array(
						'label'    => $date_label,
						'earned'   => 0,
						'redeemed' => 0,
					);
				}

				// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$results = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT 
							DATE_FORMAT(created_at, '%%Y-%%m-%%d') as time_key,
							SUM(CASE WHEN points > %d THEN points ELSE 0 END) as earned,
							SUM(CASE WHEN points < %d THEN ABS(points) ELSE 0 END) as redeemed
						FROM {$log_table}
						WHERE created_at >= %s AND created_at <= %s
						GROUP BY time_key
						ORDER BY time_key ASC",
						0,
						0,
						$start_date_bound,
						$end_date_bound
					)
				);
				// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

				if ( ! empty( $results ) ) {
					foreach ( $results as $row ) {
						if ( isset( $months[ $row->time_key ] ) ) {
							$months[ $row->time_key ]['earned']   = intval( $row->earned );
							$months[ $row->time_key ]['redeemed'] = intval( $row->redeemed );
						}
					}
				}
				return array_values( $months );

			case 'lastyear':
			case '1year':
				for ( $i = 11; $i >= 0; $i-- ) {
					$ts                   = strtotime( "-{$i} months", $now );
					$month_key            = wp_date( 'Y-m', $ts );
					$month_label          = wp_date( 'M Y', $ts );
					$months[ $month_key ] = array(
						'label'    => $month_label,
						'earned'   => 0,
						'redeemed' => 0,
					);
				}

				$first_month_ts   = strtotime( '-11 months', $now );
				$start_date_bound = wp_date( 'Y-m-01 00:00:00', $first_month_ts );
				$end_date_bound   = wp_date( 'Y-m-t 23:59:59', $now );

				// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$results = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT 
							DATE_FORMAT(created_at, '%%Y-%%m') as time_key,
							SUM(CASE WHEN points > %d THEN points ELSE 0 END) as earned,
							SUM(CASE WHEN points < %d THEN ABS(points) ELSE 0 END) as redeemed
						FROM {$log_table}
						WHERE created_at >= %s AND created_at <= %s
						GROUP BY time_key
						ORDER BY time_key ASC",
						0,
						0,
						$start_date_bound,
						$end_date_bound
					)
				);
				// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

				if ( ! empty( $results ) ) {
					foreach ( $results as $row ) {
						if ( isset( $months[ $row->time_key ] ) ) {
							$months[ $row->time_key ]['earned']   = intval( $row->earned );
							$months[ $row->time_key ]['redeemed'] = intval( $row->redeemed );
						}
					}
				}
				return array_values( $months );

			case 'custom':
				if ( ! empty( $start_date ) && ! empty( $end_date ) ) {
					$s_time = strtotime( $start_date );
					$e_time = strtotime( $end_date );
					if ( $s_time && $e_time && $s_time <= $e_time ) {
						for ( $curr = $s_time; $curr <= $e_time; $curr += ( 60 * 60 * 24 ) ) {
							$d_key            = wp_date( 'Y-m-d', $curr );
							$d_label          = wp_date( 'M j', $curr );
							$months[ $d_key ] = array(
								'label'    => $d_label,
								'earned'   => 0,
								'redeemed' => 0,
							);
						}

						$safe_start = wp_date( 'Y-m-d 00:00:00', $s_time );
						$safe_end   = wp_date( 'Y-m-d 23:59:59', $e_time );

						// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
						$results = $wpdb->get_results(
							$wpdb->prepare(
								"SELECT 
									DATE_FORMAT(created_at, '%%Y-%%m-%%d') as time_key,
									SUM(CASE WHEN points > %d THEN points ELSE 0 END) as earned,
									SUM(CASE WHEN points < %d THEN ABS(points) ELSE 0 END) as redeemed
								FROM {$log_table}
								WHERE created_at >= %s AND created_at <= %s
								GROUP BY time_key
								ORDER BY time_key ASC",
								0,
								0,
								$safe_start,
								$safe_end
							)
						);
						// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

						if ( ! empty( $results ) ) {
							foreach ( $results as $row ) {
								if ( isset( $months[ $row->time_key ] ) ) {
									$months[ $row->time_key ]['earned']   = intval( $row->earned );
									$months[ $row->time_key ]['redeemed'] = intval( $row->redeemed );
								}
							}
						}
						return array_values( $months );
					}
				}
				// Fallthrough to 30days if custom date invalid

			case '30days':
			default:
				$start_ts         = $now - ( 29 * DAY_IN_SECONDS );
				$start_date_bound = wp_date( 'Y-m-d 00:00:00', $start_ts );
				$end_date_bound   = wp_date( 'Y-m-d 23:59:59', $now );

				for ( $i = 29; $i >= 0; $i-- ) {
					$ts                  = $now - ( $i * DAY_IN_SECONDS );
					$date_key            = wp_date( 'Y-m-d', $ts );
					$date_label          = wp_date( 'M j', $ts );
					$months[ $date_key ] = array(
						'label'    => $date_label,
						'earned'   => 0,
						'redeemed' => 0,
					);
				}

				// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$results = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT 
							DATE_FORMAT(created_at, '%%Y-%%m-%%d') as time_key,
							SUM(CASE WHEN points > %d THEN points ELSE 0 END) as earned,
							SUM(CASE WHEN points < %d THEN ABS(points) ELSE 0 END) as redeemed
						FROM {$log_table}
						WHERE created_at >= %s AND created_at <= %s
						GROUP BY time_key
						ORDER BY time_key ASC",
						0,
						0,
						$start_date_bound,
						$end_date_bound
					)
				);
				// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

				if ( ! empty( $results ) ) {
					foreach ( $results as $row ) {
						if ( isset( $months[ $row->time_key ] ) ) {
							$months[ $row->time_key ]['earned']   = intval( $row->earned );
							$months[ $row->time_key ]['redeemed'] = intval( $row->redeemed );
						}
					}
				}
				return array_values( $months );
		}
	}
}

if ( ! class_exists( 'Infinity_Loyalty_Admin_Dashboard' ) ) {
	class_alias( 'Inward_Loyalty_Admin_Dashboard', 'Infinity_Loyalty_Admin_Dashboard' );
}
if ( ! class_exists( 'Inward_Loyalty_Admin_Dashboard' ) ) {
	class_alias( 'Inward_Loyalty_Admin_Dashboard', 'Inward_Loyalty_Admin_Dashboard' );
}

