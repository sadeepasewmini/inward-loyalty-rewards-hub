<?php
/**
 * Customer Loyalty Data and Tier Engine.
 *
 * @package Inward_Loyalty_Rewards_Hub
 * @subpackage Inward_Loyalty_Rewards_Hub/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Inward_Loyalty_Customers {

	/**
	 * Get customer points record or create if missing.
	 *
	 * @param int $user_id Customer WP User ID.
	 * @return object
	 */
	public static function get_customer_record( $user_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'inward_loyalty_customer_points';

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d", $user_id ) );

		if ( ! $row ) {
			// Insert new record
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->insert(
				$table,
				array(
					'user_id'         => $user_id,
					'points_balance'  => 0,
					'lifetime_points' => 0,
					'current_tier_id' => 1, // Default Bronze Tier
				)
			);
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d", $user_id ) );
		}

		return $row;
	}

	/**
	 * Get current active points balance for a user.
	 *
	 * @param int $user_id
	 * @return int
	 */
	public static function get_balance( $user_id ) {
		$record = self::get_customer_record( $user_id );
		return $record ? intval( $record->points_balance ) : 0;
	}

	/**
	 * Get lifetime earned points.
	 *
	 * @param int $user_id
	 * @return int
	 */
	public static function get_lifetime_points( $user_id ) {
		$record = self::get_customer_record( $user_id );
		return $record ? intval( $record->lifetime_points ) : 0;
	}

	/**
	 * Get total redeemed points for a user.
	 *
	 * @param int $user_id
	 * @return int
	 */
	public static function get_total_redeemed( $user_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'inward_loyalty_points_log';
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$redeemed = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT SUM(ABS(points)) FROM {$table} WHERE user_id = %d AND points < %d",
				$user_id,
				0
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $redeemed ? intval( $redeemed ) : 0;
	}

	/**
	 * Add or deduct points from customer balance with logging.
	 *
	 * @param int    $user_id
	 * @param int    $points        Points value (always positive).
	 * @param string $type          'earn', 'redeem', 'admin_add', 'admin_subtract', 'refund'.
	 * @param string $description   Log comment.
	 * @param int    $order_id      Optional associated WooCommerce order ID.
	 * @param string $created_at    Optional custom timestamp (Y-m-d H:i:s).
	 * @return bool
	 */
	public static function adjust_points( $user_id, $points, $type, $description = '', $order_id = 0, $created_at = null ) {
		global $wpdb;
		if ( $points <= 0 || ! $user_id ) {
			return false;
		}

		$record           = self::get_customer_record( $user_id );
		$current_balance  = intval( $record->points_balance );
		$current_lifetime = intval( $record->lifetime_points );

		$new_balance   = $current_balance;
		$new_lifetime  = $current_lifetime;
		$logged_points = $points;

		if ( in_array( $type, array( 'earn', 'admin_add', 'add', 'credit' ), true ) ) {
			$new_balance  += $points;
			$new_lifetime += $points;
		} else {
			$new_balance   = max( 0, $new_balance - $points );
			$logged_points = -abs( $points ); // Log as negative
		}

		// Update database balance
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$wpdb->prefix . 'inward_loyalty_customer_points',
			array(
				'points_balance'  => $new_balance,
				'lifetime_points' => $new_lifetime,
			),
			array( 'user_id' => $user_id )
		);

		$timestamp = ( ! empty( $created_at ) ) ? $created_at : current_time( 'mysql' );

		// Insert Log Entry
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->insert(
			$wpdb->prefix . 'inward_loyalty_points_log',
			array(
				'user_id'     => $user_id,
				'order_id'    => $order_id,
				'points'      => $logged_points,
				'type'        => $type,
				'description' => $description,
				'created_at'  => $timestamp,
			)
		);

		// Recalculate customer tier after points update
		self::evaluate_customer_tier( $user_id );

		return true;
	}

	/**
	 * Get customer current tier array/object.
	 *
	 * @param int $user_id
	 * @return object
	 */
	public static function get_tier( $user_id ) {
		global $wpdb;
		$record  = self::get_customer_record( $user_id );
		$tier_id = $record ? $record->current_tier_id : 1;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$tier = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}inward_loyalty_tiers WHERE id = %d", $tier_id ) );
		if ( ! $tier ) {
			// Fallback to lowest tier
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$tier = $wpdb->get_row( "SELECT * FROM {$wpdb->prefix}inward_loyalty_tiers ORDER BY min_spend ASC LIMIT 1" );
		}
		return $tier;
	}

	/**
	 * Get details about current tier, next tier, spend progress, and remaining spend needed.
	 *
	 * @param int $user_id
	 * @return array
	 */
	public static function get_next_tier_info( $user_id ) {
		global $wpdb;

		// Always auto-evaluate customer tier on view
		self::evaluate_customer_tier( $user_id );

		$current_tier = self::get_tier( $user_id );
		$total_spend  = self::get_total_spend( $user_id );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$next_tier = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}inward_loyalty_tiers WHERE min_spend > %f AND status = 'active' ORDER BY min_spend ASC LIMIT 1",
				$current_tier ? $current_tier->min_spend : 0
			)
		);

		if ( ! $next_tier ) {
			return array(
				'current_tier' => $current_tier,
				'next_tier'    => null,
				'total_spend'  => $total_spend,
				'progress_pct' => 100,
				'needed_spend' => 0,
			);
		}

		$current_min = (float) $current_tier->min_spend;
		$next_min    = (float) $next_tier->min_spend;
		$span        = max( 1, $next_min - $current_min );
		$progress    = max( 0, min( 100, round( ( ( $total_spend - $current_min ) / $span ) * 100 ) ) );
		$needed      = max( 0, $next_min - $total_spend );

		return array(
			'current_tier' => $current_tier,
			'next_tier'    => $next_tier,
			'total_spend'  => $total_spend,
			'progress_pct' => $progress,
			'needed_spend' => $needed,
		);
	}

	/**
	 * Calculate total spend of customer across completed/processing orders with robust fallbacks.
	 *
	 * @param int $user_id
	 * @return float
	 */
	public static function get_total_spend( $user_id ) {
		$user_id = intval( $user_id );
		if ( ! $user_id ) {
			return 0.00;
		}

		$spent = 0.00;

		// 1. Try WooCommerce standard helper if available
		if ( function_exists( 'wc_get_customer_total_spent' ) ) {
			$spent = (float) wc_get_customer_total_spent( $user_id );
		}

		// 2. Query WC Orders directly by customer ID and billing email
		if ( function_exists( 'wc_get_orders' ) ) {
			$user_obj = get_userdata( $user_id );
			$user_email = ( $user_obj && ! empty( $user_obj->user_email ) ) ? sanitize_email( $user_obj->user_email ) : '';

			$order_ids = array();

			// Orders by customer ID
			$orders_by_id = wc_get_orders( array(
				'customer_id' => $user_id,
				'status'      => array( 'completed', 'processing' ),
				'limit'       => -1,
				'return'      => 'ids',
			) );
			if ( ! empty( $orders_by_id ) ) {
				$order_ids = array_merge( $order_ids, $orders_by_id );
			}

			// Orders by billing email if customer placed guest orders with same email
			if ( ! empty( $user_email ) ) {
				$orders_by_email = wc_get_orders( array(
					'billing_email' => $user_email,
					'status'        => array( 'completed', 'processing' ),
					'limit'         => -1,
					'return'        => 'ids',
				) );
				if ( ! empty( $orders_by_email ) ) {
					$order_ids = array_merge( $order_ids, $orders_by_email );
				}
			}

			$order_ids = array_unique( $order_ids );

			if ( ! empty( $order_ids ) ) {
				$calc_spent = 0.00;
				foreach ( $order_ids as $oid ) {
					$order = wc_get_order( $oid );
					if ( $order ) {
						$calc_spent += (float) $order->get_total();
					}
				}
				if ( $calc_spent > $spent ) {
					$spent = $calc_spent;
				}
			}
		}

		// 3. Fallback: Query $wpdb posts table directly for WooCommerce Orders
		if ( $spent <= 0.00 ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$db_spent = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT SUM(pm.meta_value) 
					 FROM {$wpdb->posts} p
					 INNER JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key = '_order_total')
					 INNER JOIN {$wpdb->postmeta} pm_cust ON (p.ID = pm_cust.post_id AND pm_cust.meta_key = '_customer_user')
					 WHERE p.post_type = 'shop_order'
					   AND p.post_status IN ('wc-completed', 'wc-processing')
					   AND pm_cust.meta_value = %d",
					$user_id
				)
			);
			if ( $db_spent ) {
				$spent = (float) $db_spent;
			}
		}

		return (float) $spent;
	}

	/**
	 * Alias for get_total_spend.
	 *
	 * @param int $user_id
	 * @return float
	 */
	public static function get_total_spent( $user_id ) {
		return self::get_total_spend( $user_id );
	}

	/**
	 * Evaluate and update customer tier based on total spend.
	 *
	 * @param int $user_id
	 */
	public static function evaluate_customer_tier( $user_id ) {
		global $wpdb;
		$total_spend = self::get_total_spend( $user_id );

		// Find highest matching tier for user spend (purely spend-based)
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$matching_tier = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}inward_loyalty_tiers 
				 WHERE min_spend <= %f AND status = 'active' 
				 ORDER BY min_spend DESC LIMIT 1",
				$total_spend
			)
		);

		if ( $matching_tier ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update(
				$wpdb->prefix . 'inward_loyalty_customer_points',
				array( 'current_tier_id' => $matching_tier->id ),
				array( 'user_id' => $user_id )
			);
		}
	}

	/**
	 * Automatically sync all registered WordPress users into the loyalty database and clean up orphan records.
	 */
	public static function sync_all_wp_users() {
		global $wpdb;
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$user_ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->users}" );
		
		if ( empty( $user_ids ) ) {
			return 0;
		}

		$customer_table = $wpdb->prefix . 'inward_loyalty_customer_points';

		// Clean up any orphan rows that do not exist in wp_users
		$wpdb->query( "DELETE FROM {$customer_table} WHERE user_id NOT IN (SELECT ID FROM {$wpdb->users})" );

		$existing_ids = $wpdb->get_col( "SELECT user_id FROM {$customer_table}" );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$missing_ids  = array_diff( $user_ids, $existing_ids );

		$synced_count = 0;
		if ( ! empty( $missing_ids ) ) {
			foreach ( $missing_ids as $user_id ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->insert(
					$customer_table,
					array(
						'user_id'         => $user_id,
						'points_balance'  => 0,
						'lifetime_points' => 0,
						'current_tier_id' => 1,
					)
				);
				self::evaluate_customer_tier( $user_id );
				$synced_count++;
			}
		}

		// Also update tier for existing customers
		foreach ( $existing_ids as $uid ) {
			self::evaluate_customer_tier( $uid );
		}

		return $synced_count;
	}

	/**
	 * Retroactively calculate and award points for existing completed WooCommerce orders in WordPress database.
	 *
	 * @return int Number of processed orders.
	 */
	public static function sync_past_completed_orders() {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return 0;
		}

		// First ensure all users are synced
		self::sync_all_wp_users();

		$orders = wc_get_orders( array(
			'status' => array( 'completed', 'processing' ),
			'limit'  => -1,
		) );

		$processed = 0;
		if ( ! empty( $orders ) ) {
			foreach ( $orders as $order ) {
				$order_id = $order->get_id();
				$user_id  = $order->get_customer_id();

				// If customer_id is 0, check if billing email matches a registered WP user
				if ( ! $user_id ) {
					$billing_email = $order->get_billing_email();
					if ( ! empty( $billing_email ) ) {
						$user = get_user_by( 'email', $billing_email );
						if ( $user && isset( $user->ID ) ) {
							$user_id = $user->ID;
						}
					}
				}

				if ( ! $user_id ) {
					continue;
				}

				// Check if points already awarded for this order
				$awarded_meta = $order->get_meta( '_Inward_Loyalty_Points_awarded_status' );
				if ( empty( $awarded_meta ) ) {
					$awarded_meta = $order->get_meta( '_Inward_Loyalty_Points_awarded_status' ) ?: $order->get_meta( '_il_points_awarded_status' );
				}
				$awarded_legacy = $order->get_meta( '_il_points_awarded' );

				if ( '1' === $awarded_meta || ! empty( $awarded_legacy ) ) {
					continue;
				}

				$points_earned = Inward_Loyalty_Points::calculate_points_for_order( $order, $user_id );

				if ( $points_earned > 0 ) {
					$order_number = method_exists( $order, 'get_order_number' ) ? $order->get_order_number() : $order_id;
					$order_date   = $order->get_date_created() ? $order->get_date_created()->date( 'Y-m-d H:i:s' ) : current_time( 'mysql' );

					/* translators: 1: Points earned, 2: WooCommerce Order number */
					$desc = sprintf( __( 'Earned %1$d points for completed Order #%2$s', 'inward-loyalty-rewards-hub' ), $points_earned, $order_number );

					self::adjust_points(
						$user_id,
						$points_earned,
						'earn',
						$desc,
						$order_id,
						$order_date
					);

					// Mark order as awarded
					$order->update_meta_data( '_Inward_Loyalty_Points_awarded_status', '1' );
					$order->update_meta_data( '_il_points_awarded_status', '1' );
					$order->update_meta_data( '_Inward_Loyalty_Points_awarded_amount', $points_earned );
					$order->update_meta_data( '_il_points_awarded_amount', $points_earned );
					$order->save();
					update_post_meta( $order_id, '_Inward_Loyalty_Points_awarded', 1 );
					update_post_meta( $order_id, '_il_points_awarded', 1 );

					$processed++;
				}
			}
		}

		// Re-evaluate customer tiers for all registered customers
		global $wpdb;
		$customer_table = $wpdb->prefix . 'inward_loyalty_customer_points';
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$all_uids = $wpdb->get_col( "SELECT user_id FROM {$customer_table}" );
		if ( ! empty( $all_uids ) ) {
			foreach ( $all_uids as $uid ) {
				self::evaluate_customer_tier( $uid );
			}
		}

		return $processed;
	}

	/**
	 * Get all membership tiers from database.
	 *
	 * @param string $status 'all', 'active'
	 * @return array
	 */
	public static function get_all_tiers( $status = 'all' ) {
		global $wpdb;
		$table = $wpdb->prefix . 'inward_loyalty_tiers';

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( 'all' === $status ) {
			$results = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE 1 = %d ORDER BY min_spend ASC", 1 ) );
		} else {
			$results = $wpdb->get_results(
				$wpdb->prepare( "SELECT * FROM {$table} WHERE status = %s ORDER BY min_spend ASC", $status )
			);
		}
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $results;
	}

	/**
	 * Get tier record by ID.
	 *
	 * @param int $tier_id
	 * @return object|null
	 */
	public static function get_tier_by_id( $tier_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'inward_loyalty_tiers';
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $tier_id ) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $row;
	}

	/**
	 * Save (Insert or Update) a tier record.
	 *
	 * @param array $data
	 * @return int|bool
	 */
	public static function save_tier( $data ) {
		global $wpdb;
		$table   = $wpdb->prefix . 'inward_loyalty_tiers';
		$tier_id = isset( $data['id'] ) ? intval( $data['id'] ) : 0;

		$tier_data = array(
			'name'              => sanitize_text_field( $data['name'] ?? '' ),
			'min_spend'         => floatval( $data['min_spend'] ?? 0 ),
			'min_orders'        => intval( $data['min_orders'] ?? 0 ),
			'points_multiplier' => floatval( $data['points_multiplier'] ?? 1.00 ),
			'badge_color'       => sanitize_hex_color( $data['badge_color'] ?? '#4f46e5' ) ?: '#4f46e5',
			'icon'              => sanitize_text_field( $data['icon'] ?? 'dashicons-awards' ),
			'status'            => sanitize_text_field( $data['status'] ?? 'active' ),
		);

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $tier_id > 0 ) {
			$wpdb->update( $table, $tier_data, array( 'id' => $tier_id ) );
			$res = $tier_id;
		} else {
			$wpdb->insert( $table, $tier_data );
			$res = $wpdb->insert_id;
		}
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $res;
	}

	/**
	 * Delete a tier record by ID.
	 *
	 * @param int $tier_id
	 * @return bool
	 */
	public static function delete_tier( $tier_id ) {
		global $wpdb;
		$table   = $wpdb->prefix . 'inward_loyalty_tiers';
		$tier_id = intval( $tier_id );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE 1 = %d", 1 ) );
		if ( $count <= 1 || $tier_id <= 0 ) {
			return false;
		}

		// Reassign customers to lowest remaining tier
		$lowest_tier_id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE id != %d ORDER BY min_spend ASC LIMIT 1", $tier_id ) );
		if ( $lowest_tier_id ) {
			$wpdb->update(
				$wpdb->prefix . 'inward_loyalty_customer_points',
				array( 'current_tier_id' => $lowest_tier_id ),
				array( 'current_tier_id' => $tier_id )
			);
		}

		$deleted = (bool) $wpdb->delete( $table, array( 'id' => $tier_id ) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $deleted;
	}

	/**
	 * Get completed paid order count for customer.
	 *
	 * @param int $user_id
	 * @return int
	 */
	public static function get_completed_order_count( $user_id ) {
		$user_id = intval( $user_id );
		if ( ! $user_id ) {
			return 0;
		}

		// 1. Try WC helper if available
		if ( function_exists( 'wc_get_customer_order_count' ) ) {
			$count = wc_get_customer_order_count( $user_id );
			if ( $count > 0 ) {
				return (int) $count;
			}
		}

		// 2. Query completed WC orders
		if ( function_exists( 'wc_get_orders' ) ) {
			$orders = wc_get_orders( array(
				'customer_id' => $user_id,
				'status'      => array( 'completed', 'processing' ),
				'limit'       => -1,
				'return'      => 'ids',
			) );
			if ( is_array( $orders ) ) {
				return count( $orders );
			}
		}

		// 3. Query wpdb directly
		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT p.ID) 
				 FROM {$wpdb->posts} p
				 INNER JOIN {$wpdb->postmeta} pm_cust ON (p.ID = pm_cust.post_id AND pm_cust.meta_key = '_customer_user')
				 WHERE p.post_type = 'shop_order'
				   AND p.post_status IN ('wc-completed', 'wc-processing')
				   AND pm_cust.meta_value = %d",
				$user_id
			)
		);

		return intval( $count );
	}

	/**
	 * Get order-based visual badge details for a customer.
	 *
	 * @param int $user_id_or_count
	 * @return array
	 */
	public static function get_order_badge_info( $user_id_or_count ) {
		$orders_count = is_numeric( $user_id_or_count ) ? intval( $user_id_or_count ) : 0;
		if ( $user_id_or_count > 0 && function_exists( 'get_userdata' ) && get_userdata( $user_id_or_count ) ) {
			$orders_count = self::get_completed_order_count( $user_id_or_count );
		}

		$db_tiers = self::get_all_tiers( 'active' );
		$badges   = array();

		if ( ! empty( $db_tiers ) ) {
			$tier_count = count( $db_tiers );
			foreach ( $db_tiers as $idx => $t ) {
				$min_ord  = intval( $t->min_orders ?? 0 );
				$next_ord = isset( $db_tiers[ $idx + 1 ] ) ? max( $min_ord, intval( $db_tiers[ $idx + 1 ]->min_orders ?? 0 ) - 1 ) : 999999;
				$t_name   = $t->name;
				
				// Format badge display title
				$display_name = $t_name;
				if ( false === strpos( strtolower( $t_name ), 'badge' ) && false === strpos( strtolower( $t_name ), 'customer' ) ) {
					/* translators: %s: Tier name */
					$display_name = sprintf( __( '%s Badge', 'inward-loyalty-rewards-hub' ), $t_name );
				}

				$badges[] = array(
					'key'          => sanitize_title( $t_name ),
					'name'         => $display_name,
					'min_orders'   => $min_ord,
					'max_orders'   => $next_ord,
					'bg_color'     => '#f1f5f9',
					'text_color'   => '#1e293b',
					'border_color' => '#cbd5e1',
					'badge_color'  => ! empty( $t->badge_color ) ? $t->badge_color : '#4f46e5',
					'icon_symbol'  => '🌟',
				);
			}
		} else {
			$badges = array(
				array(
					'key'          => 'muses',
					'name'         => __( 'Muses Loyalty Customer', 'inward-loyalty-rewards-hub' ),
					'min_orders'   => 1,
					'max_orders'   => 9,
					'bg_color'     => '#e0f2fe',
					'text_color'   => '#0369a1',
					'border_color' => '#bae6fd',
					'badge_color'  => '#0284c7',
					'icon_symbol'  => '🌟',
				),
				array(
					'key'          => 'bronze',
					'name'         => __( 'Bronze Badge', 'inward-loyalty-rewards-hub' ),
					'min_orders'   => 10,
					'max_orders'   => 24,
					'bg_color'     => '#ffedd5',
					'text_color'   => '#9a3412',
					'border_color' => '#fed7aa',
					'badge_color'  => '#cd7f32',
					'icon_symbol'  => '🥉',
				),
				array(
					'key'          => 'silver',
					'name'         => __( 'Silver Badge', 'inward-loyalty-rewards-hub' ),
					'min_orders'   => 25,
					'max_orders'   => 49,
					'bg_color'     => '#f1f5f9',
					'text_color'   => '#334155',
					'border_color' => '#cbd5e1',
					'badge_color'  => '#94a3b8',
					'icon_symbol'  => '🥈',
				),
				array(
					'key'          => 'gold',
					'name'         => __( 'Gold Badge', 'inward-loyalty-rewards-hub' ),
					'min_orders'   => 50,
					'max_orders'   => 74,
					'bg_color'     => '#fef9c3',
					'text_color'   => '#854d0e',
					'border_color' => '#fef08a',
					'badge_color'  => '#eab308',
					'icon_symbol'  => '🥇',
				),
				array(
					'key'          => 'platinum',
					'name'         => __( 'Platinum Badge', 'inward-loyalty-rewards-hub' ),
					'min_orders'   => 75,
					'max_orders'   => 999999,
					'bg_color'     => '#e0e7ff',
					'text_color'   => '#3730a3',
					'border_color' => '#c7d2fe',
					'badge_color'  => '#6366f1',
					'icon_symbol'  => '💎',
				),
			);
		}

		$current_badge = null;
		$next_badge    = null;

		foreach ( $badges as $idx => $b ) {
			if ( $orders_count >= $b['min_orders'] ) {
				$current_badge = $b;
				$next_badge    = isset( $badges[ $idx + 1 ] ) ? $badges[ $idx + 1 ] : null;
			}
		}

		if ( null === $current_badge ) {
			$next_badge = $badges[0];
			return array(
				'has_badge'     => false,
				'orders_count'  => $orders_count,
				'current_badge' => null,
				'next_badge'    => $next_badge,
				'orders_needed' => 1,
				'progress_pct'  => 0,
				'status_text'   => __( 'No Badge Unlocked Yet (1 Completed Order required for Muses Loyalty Customer badge)', 'inward-loyalty-rewards-hub' ),
			);
		}

		$progress_pct  = 100;
		$orders_needed = 0;

		if ( $next_badge ) {
			$min_cur       = $current_badge['min_orders'];
			$min_next      = $next_badge['min_orders'];
			$span          = max( 1, $min_next - $min_cur );
			$progress_pct  = max( 0, min( 100, round( ( ( $orders_count - $min_cur ) / $span ) * 100 ) ) );
			$orders_needed = max( 0, $min_next - $orders_count );
		}

		return array(
			'has_badge'     => true,
			'orders_count'  => $orders_count,
			'current_badge' => $current_badge,
			'next_badge'    => $next_badge,
			'orders_needed' => $orders_needed,
			'progress_pct'  => $progress_pct,
			'status_text'   => sprintf(
				/* translators: 1: Badge name, 2: Completed order count */
				__( '%1$s (%2$d Completed Orders)', 'inward-loyalty-rewards-hub' ),
				$current_badge['name'],
				$orders_count
			),
		);
	}

	/**
	 * Render HTML visual pill badge for completed orders.
	 *
	 * @param int    $user_id_or_count
	 * @param string $size 'small', 'medium', 'large'
	 * @return string HTML output
	 */
	public static function render_order_badge_html( $user_id_or_count, $size = 'medium' ) {
		$info = self::get_order_badge_info( $user_id_or_count );

		if ( ! $info['has_badge'] || ! $info['current_badge'] ) {
			return sprintf(
				'<span class="il-order-badge il-badge-none" style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border-radius: 6px; background: #f1f5f9; color: #64748b; font-size: 11px; font-weight: 600; border: 1px solid #e2e8f0;">%s</span>',
				esc_html__( 'Starter (0 Orders)', 'inward-loyalty-rewards-hub' )
			);
		}

		$b         = $info['current_badge'];
		$padding   = ( 'small' === $size ) ? '2px 8px' : ( ( 'large' === $size ) ? '6px 16px' : '4px 12px' );
		$font_size = ( 'small' === $size ) ? '11px' : ( ( 'large' === $size ) ? '13px' : '12px' );

		return sprintf(
			'<span class="il-order-badge il-badge-%1$s" style="display: inline-flex; align-items: center; gap: 6px; padding: %2$s; border-radius: 20px; background-color: %3$s; color: %4$s; border: 1px solid %5$s; font-size: %6$s; font-weight: 800; white-space: nowrap; box-shadow: 0 2px 5px rgba(0,0,0,0.04);"><span>%7$s</span> %8$s</span>',
			esc_attr( $b['key'] ),
			esc_attr( $padding ),
			esc_attr( $b['bg_color'] ),
			esc_attr( $b['text_color'] ),
			esc_attr( $b['border_color'] ),
			esc_attr( $font_size ),
			esc_html( $b['icon_symbol'] ),
			esc_html( $b['name'] )
		);
	}

	/**
	 * Format a database datetime string according to WordPress site settings and timezone.
	 *
	 * @param string $datetime_str MySQL DATETIME string.
	 * @param string $format_type  'date', 'time', or 'datetime'.
	 * @return string
	 */
	public static function format_datetime( $datetime_str, $format_type = 'datetime' ) {
		if ( empty( $datetime_str ) || '0000-00-00 00:00:00' === $datetime_str ) {
			return '-';
		}

		$date_format = get_option( 'date_format', 'Y-m-d' );
		$time_format = get_option( 'time_format', 'g:i A' );

		switch ( $format_type ) {
			case 'date':
				$format = $date_format;
				break;
			case 'time':
				$format = $time_format;
				break;
			case 'datetime':
			default:
				$format = $date_format . ' ' . $time_format;
				break;
		}

		// Calculate timestamp safely from string
		$timestamp = strtotime( $datetime_str );
		if ( ! $timestamp ) {
			return $datetime_str;
		}

		// Passing $gmt = true prevents date_i18n from re-adding GMT timezone offset
		// to an already localized WordPress date string.
		return date_i18n( $format, $timestamp, true );
	}
}

if ( ! class_exists( 'Infinity_Loyalty_Customers' ) ) {
	class_alias( 'Inward_Loyalty_Customers', 'Infinity_Loyalty_Customers' );
}
if ( ! class_exists( 'Inward_Loyalty_Customers' ) ) {
	class_alias( 'Inward_Loyalty_Customers', 'Inward_Loyalty_Customers' );
}


