<?php
/**
 * Reward catalog management and coupon creation.
 *
 * @package Inward_Loyalty_Rewards_Hub
 * @subpackage Inward_Loyalty_Rewards_Hub/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Inward_Loyalty_Rewards {

	/**
	 * Get all active or all rewards.
	 *
	 * @param string $status 'active', 'all', 'inactive'
	 * @return array
	 */
	public static function get_rewards( $status = 'active' ) {
		global $wpdb;

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( 'all' === $status ) {
			$results = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}inward_loyalty_rewards WHERE 1 = %d ORDER BY points_required ASC", 1 ) );
		} else {
			$results = $wpdb->get_results(
				$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}inward_loyalty_rewards WHERE status = %s ORDER BY points_required ASC", $status )
			);
		}
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $results;
	}

	/**
	 * Get a single reward by ID.
	 *
	 * @param int $reward_id
	 * @return object|null
	 */
	public static function get_reward( $reward_id ) {
		global $wpdb;
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}inward_loyalty_rewards WHERE id = %d", $reward_id ) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $row;
	}

	/**
	 * Redeem a specific reward for a user and issue a WooCommerce coupon code.
	 *
	 * @param int $user_id
	 * @param int $reward_id
	 * @return array Array with success status and coupon code or error message.
	 */
	public static function redeem_reward( $user_id, $reward_id ) {
		$reward = self::get_reward( $reward_id );
		if ( ! $reward || 'active' !== $reward->status ) {
			return array(
				'success' => false,
				'message' => __( 'This reward is no longer available.', 'inward-loyalty-rewards-hub' ),
			);
		}

		$current_balance = Inward_Loyalty_Customers::get_balance( $user_id );
		if ( $current_balance < $reward->points_required ) {
			return array(
				'success' => false,
				'message' => sprintf(
					/* translators: 1: Required points, 2: Current points */
					__( 'You need %1$s points to claim this reward (you have %2$s points).', 'inward-loyalty-rewards-hub' ),
					number_format( $reward->points_required ),
					number_format( $current_balance )
				),
			);
		}

		// Deduct points
		$deducted = Inward_Loyalty_Customers::adjust_points(
			$user_id,
			intval( $reward->points_required ),
			'redeem',
			sprintf(
				/* translators: %s: Reward title */
				__( 'Redeemed reward voucher: %s', 'inward-loyalty-rewards-hub' ),
				$reward->title
			)
		);

		if ( ! $deducted ) {
			return array(
				'success' => false,
				'message' => __( 'Could not process points deduction. Please try again.', 'inward-loyalty-rewards-hub' ),
			);
		}

		// Generate WooCommerce coupon
		$coupon_code = 'REWARD-' . strtoupper( wp_generate_password( 6, false ) );

		$coupon = new WC_Coupon();
		$coupon->set_code( $coupon_code );
		$coupon->set_status( 'publish' );

		if ( 'percent_discount' === $reward->reward_type ) {
			$coupon->set_discount_type( 'percent' );
			$coupon->set_amount( floatval( $reward->discount_value ) );
		} elseif ( 'free_shipping' === $reward->reward_type ) {
			$coupon->set_discount_type( 'fixed_cart' );
			$coupon->set_amount( 0 );
			$coupon->set_free_shipping( true );
		} else {
			$coupon->set_discount_type( 'fixed_cart' );
			$coupon->set_amount( floatval( $reward->discount_value ) );
		}

		$coupon->set_individual_use( false );
		$coupon->set_usage_limit( 1 );
		/* translators: 1: User ID, 2: Reward title */
		$coupon->set_description( sprintf( __( 'Reward voucher redeemed by User #%1$d: %2$s', 'inward-loyalty-rewards-hub' ), $user_id, $reward->title ) );

		$coupon->update_meta_data( '_inward_loyalty_is_loyalty_coupon', 'yes' );
		$coupon->update_meta_data( '_il_is_loyalty_coupon', 'yes' );
		$coupon->update_meta_data( '_inward_loyalty_user_id', $user_id );
		$coupon->update_meta_data( '_il_user_id', $user_id );
		$coupon->update_meta_data( '_inward_loyalty_is_pre_deducted', 'yes' );
		$coupon->update_meta_data( '_inward_loyalty_points_cost', 0 );
		$coupon->update_meta_data( '_il_points_cost', 0 );
		$coupon->update_meta_data( '_inward_loyalty_original_points_cost', intval( $reward->points_required ) );
		$coupon->update_meta_data( '_inward_loyalty_discount_amount', floatval( $reward->discount_value ) );
		$coupon->update_meta_data( '_il_discount_amount', floatval( $reward->discount_value ) );
		$coupon->update_meta_data( '_inward_loyalty_status', 'active' );
		$coupon->update_meta_data( '_il_status', 'active' );
		$coupon->save();

		// Auto-apply generated reward voucher directly to customer's active WooCommerce cart & session
		$applied_to_cart = false;
		if ( function_exists( 'WC' ) ) {
			if ( null === WC()->session && class_exists( 'WC_Session_Handler' ) ) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
				$session_class = apply_filters( 'woocommerce_session_handler', 'WC_Session_Handler' );
				WC()->session  = new $session_class();
				WC()->session->init();
			}
			if ( null === WC()->customer && class_exists( 'WC_Customer' ) ) {
				WC()->customer = new WC_Customer( $user_id, true );
			}
			if ( null === WC()->cart && class_exists( 'WC_Cart' ) ) {
				WC()->cart = new WC_Cart();
			}
			if ( WC()->cart && ! WC()->cart->has_discount( $coupon_code ) ) {
				$applied_to_cart = WC()->cart->apply_coupon( $coupon_code );
				WC()->cart->calculate_totals();
			}
			if ( WC()->session ) {
				WC()->session->set( 'inward_loyalty_pending_coupon', $coupon_code );
				WC()->session->set( 'il_pending_coupon', $coupon_code );
				WC()->session->save_data();
			}
		}

		return array(
			'success'         => true,
			'message'         => sprintf(
				/* translators: 1: Reward title, 2: Coupon code */
				__( 'Congratulations! You claimed "%1$s". Your discount voucher code is: %2$s (Auto-applied to cart)', 'inward-loyalty-rewards-hub' ),
				$reward->title,
				$coupon_code
			),
			'coupon_code'     => $coupon_code,
			'new_balance'     => Inward_Loyalty_Customers::get_balance( $user_id ),
			'applied_to_cart' => $applied_to_cart,
			'cart_url'        => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '/cart',
			'checkout_url'    => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : '/checkout',
		);
	}

	/**
	 * Save or update a reward.
	 *
	 * @param array $data
	 * @return bool|int
	 */
	public static function save_reward( $data ) {
		global $wpdb;
		$table = $wpdb->prefix . 'inward_loyalty_rewards';

		$reward_id = isset( $data['id'] ) ? intval( $data['id'] ) : 0;

		$record = array(
			'title'           => sanitize_text_field( $data['title'] ),
			'description'     => sanitize_textarea_field( isset( $data['description'] ) ? $data['description'] : '' ),
			'points_required' => max( 1, intval( $data['points_required'] ) ),
			'reward_type'     => sanitize_text_field( $data['reward_type'] ),
			'discount_value'  => max( 0.00, floatval( $data['discount_value'] ) ),
			'status'          => sanitize_text_field( isset( $data['status'] ) ? $data['status'] : 'active' ),
		);

		$format = array( '%s', '%s', '%d', '%s', '%f', '%s' );

		if ( $reward_id > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$updated = $wpdb->update( $table, $record, array( 'id' => $reward_id ), $format, array( '%d' ) );
			return false !== $updated;
		} else {
			$record['created_at'] = current_time( 'mysql' );
			$format[]             = '%s';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$inserted = $wpdb->insert( $table, $record, $format );
			return $inserted ? $wpdb->insert_id : false;
		}
	}

	/**
	 * Delete a reward voucher by ID.
	 *
	 * @param int $reward_id
	 * @return bool
	 */
	public static function delete_reward( $reward_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'inward_loyalty_rewards';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return false !== $wpdb->delete( $table, array( 'id' => intval( $reward_id ) ), array( '%d' ) );
	}
}

if ( ! class_exists( 'Infinity_Loyalty_Rewards' ) ) {
	class_alias( 'Inward_Loyalty_Rewards', 'Infinity_Loyalty_Rewards' );
}
if ( ! class_exists( 'Inward_Loyalty_Rewards' ) ) {
	class_alias( 'Inward_Loyalty_Rewards', 'Inward_Loyalty_Rewards' );
}


