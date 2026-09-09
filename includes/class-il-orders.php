<?php
/**
 * WooCommerce Order Hooks & Points Awarding Handler.
 *
 * @package Inward_Loyalty_Rewards_Hub
 * @subpackage Inward_Loyalty_Rewards_Hub/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Inward_Loyalty_Orders {

	/**
	 * Register hooks for order lifecycle.
	 */
	public function __construct() {
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'process_order_loyalty_coupons' ), 10, 3 );
		add_action( 'woocommerce_payment_complete', array( $this, 'process_order_loyalty_coupons' ), 10, 1 );
		add_action( 'woocommerce_thankyou', array( $this, 'process_order_loyalty_coupons' ), 10, 1 );
		add_action( 'woocommerce_order_status_completed', array( $this, 'process_order_loyalty_coupons' ), 5, 1 );
		add_action( 'woocommerce_order_status_processing', array( $this, 'process_order_loyalty_coupons' ), 5, 1 );
		add_action( 'woocommerce_order_status_completed', array( $this, 'process_completed_order' ), 10, 1 );
		add_action( 'woocommerce_order_status_processing', array( $this, 'process_completed_order' ), 10, 1 );
		add_action( 'woocommerce_order_status_refunded', array( $this, 'process_refunded_order' ), 10, 1 );
		add_action( 'woocommerce_order_status_cancelled', array( $this, 'process_refunded_order' ), 10, 1 );
	}

	/**
	 * Deduct points for applied loyalty coupons when an order is placed.
	 *
	 * @param int   $order_id
	 * @param array $posted_data
	 * @param WC_Order|null $order_obj
	 */
	public function process_order_loyalty_coupons( $order_id, $posted_data = array(), $order_obj = null ) {
		$order = $order_obj ? $order_obj : wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$user_id = $order->get_user_id();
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
			return;
		}

		$coupons = $order->get_coupon_codes();
		if ( empty( $coupons ) || ! is_array( $coupons ) ) {
			return;
		}

		foreach ( $coupons as $code ) {
			$coupon = new WC_Coupon( $code );
			if ( ! $coupon->get_id() ) {
				continue;
			}

			$is_loyalty = $coupon->get_meta( '_inward_loyalty_is_loyalty_coupon' );
			if ( 'yes' !== $is_loyalty ) {
				$is_loyalty = $coupon->get_meta( '_inlty_is_loyalty_coupon' );
			}
			if ( 'yes' !== $is_loyalty ) {
				$is_loyalty = $coupon->get_meta( '_il_is_loyalty_coupon' );
			}

			if ( 'yes' !== $is_loyalty ) {
				continue;
			}

			$meta_key        = '_inward_loyalty_coupon_deducted_' . sanitize_title( $code );
			$legacy_meta_key = '_il_coupon_deducted_' . sanitize_title( $code );

			// Mark coupon status as used and expired so it disappears from active vouchers and cannot be reused
			$coupon->update_meta_data( '_inward_loyalty_status', 'used' );
			$coupon->update_meta_data( '_inlty_status', 'used' );
			$coupon->update_meta_data( '_il_status', 'used' );
			$coupon->update_meta_data( '_inward_loyalty_used_in_order', $order_id );
			$coupon->set_usage_limit( 1 );
			$coupon->set_usage_count( max( 1, $coupon->get_usage_count() + 1 ) );
			$coupon->save();

			if ( '1' === $order->get_meta( $meta_key ) || '1' === $order->get_meta( $legacy_meta_key ) ) {
				continue;
			}

			$points_cost = intval( $coupon->get_meta( '_inward_loyalty_points_cost' ) ?: ( $coupon->get_meta( '_inlty_points_cost' ) ?: $coupon->get_meta( '_il_points_cost' ) ) );

			if ( $points_cost > 0 ) {
				$desc = sprintf(
					/* translators: 1: Points amount, 2: Order number, 3: Coupon code */
					__( 'Redeemed %1$d points on Order #%2$s (Coupon: %3$s)', 'inward-loyalty-rewards-hub' ),
					$points_cost,
					$order->get_order_number(),
					$code
				);

				Inward_Loyalty_Customers::adjust_points( $user_id, $points_cost, 'redeem', $desc, $order_id );

				$order->update_meta_data( $meta_key, '1' );
				$order->update_meta_data( $legacy_meta_key, '1' );
				$order->update_meta_data( '_inward_loyalty_points_redeemed_cost_' . sanitize_title( $code ), $points_cost );
				$order->update_meta_data( '_il_points_redeemed_cost_' . sanitize_title( $code ), $points_cost );
				$order->save();
			}
		}
	}

	/**
	 * Award points when order reaches completed or processing status.
	 *
	 * @param int $order_id
	 */
	public function process_completed_order( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$user_id = $order->get_user_id();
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
			return; // Guest orders without registered account skip balance logging
		}

		// Prevent duplicate processing
		$awarded_status = $order->get_meta( '_Inward_Loyalty_Points_awarded_status' );
		if ( empty( $awarded_status ) ) {
			$awarded_status = $order->get_meta( '_Inward_Loyalty_Points_awarded_status' ) ?: $order->get_meta( '_il_points_awarded_status' );
		}
		if ( '1' === $awarded_status ) {
			return;
		}

		// Calculate earnable points on net product total (original price minus discount, strictly excluding shipping)
		$points_earned = Inward_Loyalty_Points::calculate_points_for_order( $order, $user_id );

		if ( $points_earned > 0 ) {
			$description = sprintf(
				/* translators: 1: Points earned, 2: Order number */
				__( 'Earned %1$d points for completed Order #%2$s', 'inward-loyalty-rewards-hub' ),
				$points_earned,
				$order->get_order_number()
			);

			Inward_Loyalty_Customers::adjust_points( $user_id, $points_earned, 'earn', $description, $order_id );

			// Mark order as processed
			$order->update_meta_data( '_Inward_Loyalty_Points_awarded_status', '1' );
			$order->update_meta_data( '_il_points_awarded_status', '1' );
			$order->update_meta_data( '_Inward_Loyalty_Points_awarded_amount', $points_earned );
			$order->update_meta_data( '_il_points_awarded_amount', $points_earned );
			$order->save();
		}
	}

	/**
	 * Revoke points and restore redeemed loyalty coupon points if order is refunded or cancelled.
	 *
	 * @param int $order_id
	 */
	public function process_refunded_order( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$user_id = $order->get_user_id();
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
			return;
		}

		// 1. Revoke earned points if order cancelled/refunded
		$already_awarded = ( '1' === $order->get_meta( '_Inward_Loyalty_Points_awarded_status' ) || '1' === $order->get_meta( '_Inward_Loyalty_Points_awarded_status' ) || '1' === $order->get_meta( '_il_points_awarded_status' ) );
		$points_awarded  = (int) ( $order->get_meta( '_Inward_Loyalty_Points_awarded_amount' ) ?: ( $order->get_meta( '_Inward_Loyalty_Points_awarded_amount' ) ?: $order->get_meta( '_il_points_awarded_amount' ) ) );

		if ( $already_awarded && $points_awarded > 0 ) {
			$description = sprintf(
				/* translators: 1: Points awarded, 2: Order number */
				__( 'Revoked %1$d points due to refunded/cancelled Order #%2$s', 'inward-loyalty-rewards-hub' ),
				$points_awarded,
				$order->get_order_number()
			);

			Inward_Loyalty_Customers::adjust_points( $user_id, $points_awarded, 'refund', $description, $order_id );

			// Reset meta flag
			$order->update_meta_data( '_Inward_Loyalty_Points_awarded_status', '0' );
			$order->update_meta_data( '_il_points_awarded_status', '0' );
			$order->save();
		}

		// 2. Restore any redeemed loyalty coupon points if order cancelled/refunded
		$coupons = $order->get_coupon_codes();
		if ( ! empty( $coupons ) && is_array( $coupons ) ) {
			foreach ( $coupons as $code ) {
				$meta_key        = '_inward_loyalty_coupon_deducted_' . sanitize_title( $code );
				$legacy_meta_key = '_il_coupon_deducted_' . sanitize_title( $code );
				$was_deducted    = ( '1' === $order->get_meta( $meta_key ) || '1' === $order->get_meta( $legacy_meta_key ) );
				$points_cost     = intval( $order->get_meta( '_Inward_Loyalty_Points_redeemed_cost_' . sanitize_title( $code ) ) ?: ( $order->get_meta( '_Inward_Loyalty_Points_redeemed_cost_' . sanitize_title( $code ) ) ?: $order->get_meta( '_il_points_redeemed_cost_' . sanitize_title( $code ) ) ) );

				if ( $was_deducted && $points_cost > 0 ) {
					$desc = sprintf(
						/* translators: 1: Points amount, 2: Order number, 3: Coupon code */
						__( 'Restored %1$d redeemed points due to refunded/cancelled Order #%2$s (Coupon: %3$s)', 'inward-loyalty-rewards-hub' ),
						$points_cost,
						$order->get_order_number(),
						$code
					);

					Inward_Loyalty_Customers::adjust_points( $user_id, $points_cost, 'earn', $desc, $order_id );

					$order->update_meta_data( $meta_key, '0' );
					$order->update_meta_data( $legacy_meta_key, '0' );
					$order->save();
				}
			}
		}
	}
}

if ( ! class_exists( 'Infinity_Loyalty_Orders' ) ) {
	class_alias( 'Inward_Loyalty_Orders', 'Infinity_Loyalty_Orders' );
}
if ( ! class_exists( 'Inward_Loyalty_Orders' ) ) {
	class_alias( 'Inward_Loyalty_Orders', 'Inward_Loyalty_Orders' );
}


