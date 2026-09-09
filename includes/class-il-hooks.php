<?php
/**
 * Plugin Custom Action & Filter Hooks.
 *
 * @package    Inward_Loyalty_Rewards_Hub
 * @subpackage Inward_Loyalty_Rewards_Hub/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Inward_Loyalty_Hooks {

	/**
	 * Register custom hooks.
	 */
	public function __construct() {
		// Award signup bonus points on user registration
		add_action( 'user_register', array( $this, 'award_signup_bonus' ), 10, 1 );

		// Auto-apply newly generated loyalty coupon to cart & checkout lifecycle events
		add_action( 'woocommerce_cart_loaded_from_session', array( $this, 'auto_apply_pending_loyalty_coupon' ), 10 );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'auto_apply_pending_loyalty_coupon' ), 10 );
		add_action( 'woocommerce_before_cart', array( $this, 'auto_apply_pending_loyalty_coupon' ), 10 );

		// Clear pending coupon session on coupon removal or order completion
		add_action( 'woocommerce_removed_coupon', array( $this, 'on_coupon_removed' ), 10, 1 );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'clear_pending_loyalty_coupon' ), 10, 3 );
		add_action( 'woocommerce_thankyou', array( $this, 'clear_pending_loyalty_coupon' ), 10, 1 );

		// Product Reviews listener (Star Reviewer System)
		add_action( 'comment_post', array( $this, 'on_comment_post' ), 20, 3 );
		add_action( 'wp_set_comment_status', array( $this, 'on_comment_status_change' ), 20, 2 );
		add_action( 'transition_comment_status', array( $this, 'on_transition_comment_status' ), 20, 3 );

		// Filter for custom point calculations
		add_filter( 'inward_loyalty_calculated_points_earned', array( $this, 'filter_points_earned' ), 10, 2 );

		// Validate loyalty voucher ownership and points balance at checkout/cart
		add_filter( 'woocommerce_coupon_is_valid', array( $this, 'validate_loyalty_coupon' ), 10, 3 );
	}

	/**
	 * Handle manual coupon removal by customer.
	 *
	 * @param string $coupon_code
	 */
	public function on_coupon_removed( $coupon_code = '' ) {
		if ( function_exists( 'WC' ) && WC()->session ) {
			$pending = WC()->session->get( 'inward_loyalty_pending_coupon' ) ?: ( WC()->session->get( 'infinity_loyalty_pending_coupon' ) ?: WC()->session->get( 'il_pending_coupon' ) );
			if ( empty( $coupon_code ) || strcasecmp( $pending, $coupon_code ) === 0 ) {
				WC()->session->__unset( 'inward_loyalty_pending_coupon' );
				WC()->session->__unset( 'infinity_loyalty_pending_coupon' );
				WC()->session->__unset( 'il_pending_coupon' );
			}
			if ( ! empty( $coupon_code ) ) {
				WC()->session->set( 'inward_loyalty_dismissed_' . sanitize_title( $coupon_code ), '1' );
			}
		}
	}

	/**
	 * Automatically award review points when a WooCommerce product review is published.
	 */
	public function on_comment_post( $comment_id, $approved, $commentdata ) {
		if ( 1 === intval( $approved ) || 'approve' === $approved ) {
			if ( class_exists( 'Inward_Loyalty_Reviews' ) ) {
				Inward_Loyalty_Reviews::record_text_review( $comment_id );
			}
		}
	}

	/**
	 * Automatically award review points when comment status changes to approved.
	 */
	public function on_comment_status_change( $comment_id, $status ) {
		if ( 'approve' === $status || '1' === strval( $status ) ) {
			if ( class_exists( 'Inward_Loyalty_Reviews' ) ) {
				Inward_Loyalty_Reviews::record_text_review( $comment_id );
			}
		}
	}

	/**
	 * Handle transition comment status to approved.
	 */
	public function on_transition_comment_status( $new_status, $old_status, $comment ) {
		if ( 'approved' === $new_status && class_exists( 'Inward_Loyalty_Reviews' ) && isset( $comment->comment_ID ) ) {
			Inward_Loyalty_Reviews::record_text_review( $comment->comment_ID );
		}
	}

	/**
	 * Automatically apply pending loyalty voucher to cart & checkout if customer generated one or clicked Apply.
	 */
	public function auto_apply_pending_loyalty_coupon() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}

		// Never re-apply if the current request is explicitly removing a coupon
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only coupon URL parameters from WooCommerce checkout.
		if ( ! empty( $_GET['remove_coupon'] ) ) {
			$this->on_coupon_removed( sanitize_text_field( wp_unslash( $_GET['remove_coupon'] ) ) );
			return;
		}

		$coupon_to_apply = '';

		// 1. Check URL parameters
		if ( ! empty( $_GET['apply_coupon'] ) ) {
			$coupon_to_apply = sanitize_text_field( wp_unslash( $_GET['apply_coupon'] ) );
		} elseif ( ! empty( $_GET['apply_loyalty_coupon'] ) ) {
			$coupon_to_apply = sanitize_text_field( wp_unslash( $_GET['apply_loyalty_coupon'] ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		// 2. Check session if no URL parameter
		if ( empty( $coupon_to_apply ) && WC()->session ) {
			$coupon_to_apply = WC()->session->get( 'inward_loyalty_pending_coupon' );
			if ( empty( $coupon_to_apply ) ) {
				$coupon_to_apply = WC()->session->get( 'infinity_loyalty_pending_coupon' );
			}
			if ( empty( $coupon_to_apply ) ) {
				$coupon_to_apply = WC()->session->get( 'il_pending_coupon' );
			}
		}

		if ( empty( $coupon_to_apply ) ) {
			return;
		}

		// If this coupon was explicitly removed/dismissed by the user in this session, do not re-apply
		if ( WC()->session && WC()->session->get( 'inward_loyalty_dismissed_' . sanitize_title( $coupon_to_apply ) ) ) {
			WC()->session->__unset( 'inward_loyalty_pending_coupon' );
			WC()->session->__unset( 'infinity_loyalty_pending_coupon' );
			WC()->session->__unset( 'il_pending_coupon' );
			return;
		}

		if ( class_exists( 'WC_Coupon' ) ) {
			$coupon = new WC_Coupon( $coupon_to_apply );
			if ( ! $coupon->get_id() ) {
				if ( WC()->session ) {
					WC()->session->__unset( 'inward_loyalty_pending_coupon' );
					WC()->session->__unset( 'infinity_loyalty_pending_coupon' );
					WC()->session->__unset( 'il_pending_coupon' );
				}
				return;
			}

			if ( ! WC()->cart->has_discount( $coupon_to_apply ) ) {
				$applied = WC()->cart->apply_coupon( $coupon_to_apply );
				if ( $applied ) {
					WC()->cart->calculate_totals();
				}
			}

			// Clear the pending queue once applied so it won't re-apply if the user later clicks [x] remove
			if ( WC()->session ) {
				WC()->session->__unset( 'inward_loyalty_pending_coupon' );
				WC()->session->__unset( 'infinity_loyalty_pending_coupon' );
				WC()->session->__unset( 'il_pending_coupon' );
			}
		}
	}

	/**
	 * Clear pending loyalty voucher from session once order is processed.
	 */
	public function clear_pending_loyalty_coupon( $order_id = 0 ) {
		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->__unset( 'inward_loyalty_pending_coupon' );
			WC()->session->__unset( 'infinity_loyalty_pending_coupon' );
			WC()->session->__unset( 'il_pending_coupon' );
		}
	}

	/**
	 * Award signup bonus points when a new user registers.
	 *
	 * @param int $user_id
	 */
	public function award_signup_bonus( $user_id ) {
		$signup_pts = 100;
		if ( class_exists( 'Inward_Loyalty_Settings' ) ) {
			$settings = Inward_Loyalty_Settings::get();
			if ( ! empty( $settings['custom_rules'] ) && is_array( $settings['custom_rules'] ) ) {
				foreach ( $settings['custom_rules'] as $rule ) {
					$title_lower = strtolower( $rule['title'] ?? '' );
					$cat_lower   = strtolower( $rule['category'] ?? '' );
					if ( ( strpos( $title_lower, 'sign-up' ) !== false || strpos( $title_lower, 'welcome' ) !== false || 'gift' === $cat_lower ) && ( 'active' === ( $rule['status'] ?? 'active' ) ) ) {
						$signup_pts = intval( $rule['points'] );
						break;
					}
				}
			}
		}

		$signup_bonus = apply_filters( 'inward_loyalty_signup_bonus_points', $signup_pts );

		if ( $signup_bonus > 0 ) {
			Inward_Loyalty_Customers::adjust_points(
				$user_id,
				$signup_bonus,
				'earn',
				__( 'Welcome Sign-up Bonus Points', 'inward-loyalty-rewards-hub' )
			);
		}
	}

	/**
	 * Allow third-party plugins to filter calculated points.
	 *
	 * @param int $points
	 * @param int $user_id
	 * @return int
	 */
	public function filter_points_earned( $points, $user_id ) {
		return $points;
	}

	/**
	 * Validate that customer has enough points balance and matches ownership when applying a loyalty voucher.
	 *
	 * @param bool      $is_valid
	 * @param WC_Coupon $coupon
	 * @param mixed     $discounts
	 * @return bool
	 * @throws Exception
	 */
	public function validate_loyalty_coupon( $is_valid, $coupon, $discounts = null ) {
		if ( ! $is_valid || ! is_a( $coupon, 'WC_Coupon' ) ) {
			return $is_valid;
		}

		$is_loyalty = $coupon->get_meta( '_inward_loyalty_is_loyalty_coupon' );
		if ( 'yes' !== $is_loyalty ) {
			$is_loyalty = $coupon->get_meta( '_inlty_is_loyalty_coupon' );
		}
		if ( 'yes' !== $is_loyalty ) {
			$is_loyalty = $coupon->get_meta( '_il_is_loyalty_coupon' );
		}

		if ( 'yes' !== $is_loyalty ) {
			return $is_valid;
		}

		$current_user_id = get_current_user_id();
		$coupon_user_id  = intval( $coupon->get_meta( '_inward_loyalty_user_id' ) ?: ( $coupon->get_meta( '_inlty_user_id' ) ?: $coupon->get_meta( '_il_user_id' ) ) );
		$is_pre_deducted = ( 'yes' === $coupon->get_meta( '_inward_loyalty_is_pre_deducted' ) || 'yes' === $coupon->get_meta( '_inlty_is_pre_deducted' ) );
		$points_cost     = $is_pre_deducted ? 0 : intval( $coupon->get_meta( '_inward_loyalty_points_cost' ) ?: ( $coupon->get_meta( '_inlty_points_cost' ) ?: ( $coupon->get_meta( '_Inlty_Points_cost' ) ?: $coupon->get_meta( '_il_points_cost' ) ) ) );

		// For points-deductible vouchers, require login to ensure points can be deducted
		if ( ! $is_pre_deducted && $points_cost > 0 && ! is_user_logged_in() ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			throw new Exception( esc_html__( 'Please log in to your account to use your loyalty points voucher.', 'inward-loyalty-rewards-hub' ) );
		}

		if ( $current_user_id > 0 && $coupon_user_id > 0 && $coupon_user_id !== $current_user_id ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			throw new Exception( esc_html__( 'This loyalty voucher code is linked to a different customer account.', 'inward-loyalty-rewards-hub' ) );
		}

		if ( $points_cost > 0 && $current_user_id > 0 && class_exists( 'Inward_Loyalty_Customers' ) ) {
			$current_balance = Inward_Loyalty_Customers::get_balance( $current_user_id );
			if ( $current_balance < $points_cost ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				throw new Exception(
					esc_html(
						sprintf(
							/* translators: 1: Required points, 2: Available balance */
							__( 'Insufficient points balance to apply this voucher. Required: %1$d Pts (Your Current Balance: %2$d Pts).', 'inward-loyalty-rewards-hub' ),
							intval( $points_cost ),
							intval( $current_balance )
						)
					)
				);
			}
		}

		return true;
	}
}
