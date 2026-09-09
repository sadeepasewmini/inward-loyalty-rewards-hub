<?php
/**
 * AJAX Requests Handler.
 *
 * @package    Inward_Loyalty_Rewards_Hub
 * @subpackage Inward_Loyalty_Rewards_Hub/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Inward_Loyalty_Ajax {

	/**
	 * Register AJAX hooks.
	 */
	public function __construct() {
		$actions = array(
			'redeem_points_checkout',
			'redeem_reward_voucher',
			'convert_custom_points_voucher',
			'filter_customer_points_history',
			'admin_adjust_points',
			'admin_save_settings',
			'admin_sync_database_data',
			'admin_get_chart_data',
			'admin_save_tier',
			'admin_delete_tier',
			'admin_save_custom_rule',
			'admin_delete_custom_rule',
			'admin_save_reward',
			'admin_delete_reward',
			'submit_video_review',
			'admin_adjust_star_points',
		);

		foreach ( $actions as $action ) {
			add_action( 'wp_ajax_inward_loyalty_' . $action, array( $this, $action ) );
		}
	}

	/**
	 * Submit a video review link for Star Reviewer points.
	 */
	public function submit_video_review() {
		check_ajax_referer( 'inward_loyalty_nonce', 'security' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => esc_html__( 'You must be logged in to submit video reviews.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$user_id    = get_current_user_id();
		$video_url  = isset( $_POST['video_url'] ) ? sanitize_text_field( wp_unslash( $_POST['video_url'] ) ) : '';
		$product_id = isset( $_POST['product_id'] ) ? intval( $_POST['product_id'] ) : 0;
		$notes      = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';

		if ( empty( $video_url ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please provide a valid video review URL (TikTok / Facebook / Instagram / YouTube).', 'inward-loyalty-rewards-hub' ) ) );
		}

		if ( ! class_exists( 'Inward_Loyalty_Reviews' ) ) {
			require_once INWARD_LOYALTY_PATH . 'includes/class-il-reviews.php';
		}

		$result = Inward_Loyalty_Reviews::submit_video_review( $user_id, $product_id, $video_url, $notes );

		if ( $result['success'] ) {
			wp_send_json_success( $result );
		} else {
			wp_send_json_error( $result );
		}
	}

	/**
	 * Apply points redemption discount directly to cart at checkout.
	 */
	public function redeem_points_checkout() {
		check_ajax_referer( 'inward_loyalty_nonce', 'security' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => esc_html__( 'You must be logged in to redeem points.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$user_id          = get_current_user_id();
		$points_to_redeem = isset( $_POST['points'] ) ? intval( $_POST['points'] ) : 0;
		$user_balance     = Inward_Loyalty_Customers::get_balance( $user_id );
		$min_required     = intval( Inward_Loyalty_Settings::get( 'min_points_to_redeem', 50 ) );

		if ( $points_to_redeem <= 0 ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please enter a valid amount of points.', 'inward-loyalty-rewards-hub' ) ) );
		}

		if ( $points_to_redeem < $min_required ) {
			/* translators: %d: Minimum required points */
			wp_send_json_error( array( 'message' => sprintf( esc_html__( 'Minimum points required for redemption is %d.', 'inward-loyalty-rewards-hub' ), $min_required ) ) );
		}

		if ( $points_to_redeem > $user_balance ) {
			wp_send_json_error( array( 'message' => esc_html__( 'You do not have enough points balance.', 'inward-loyalty-rewards-hub' ) ) );
		}

		// Convert points to discount value
		$discount_amount = Inward_Loyalty_Points::convert_points_to_discount( $points_to_redeem );

		if ( $discount_amount <= 0 ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid discount amount.', 'inward-loyalty-rewards-hub' ) ) );
		}

		// Generate dynamic coupon code
		$coupon_code = 'INFINITY-DISC-' . strtoupper( wp_generate_password( 6, false ) );

		$coupon = new WC_Coupon();
		$coupon->set_code( $coupon_code );
		$coupon->set_status( 'publish' );
		$coupon->set_discount_type( 'fixed_cart' );
		$coupon->set_amount( $discount_amount );
		$coupon->set_individual_use( false );
		$coupon->set_exclude_sale_items( false );
		$coupon->set_usage_limit( 1 );
		/* translators: %d: User ID */
		$coupon->set_description( sprintf( esc_html__( 'Dynamic points redemption coupon for User #%d', 'inward-loyalty-rewards-hub' ), $user_id ) );
		$coupon->update_meta_data( '_inward_loyalty_is_loyalty_coupon', 'yes' );
		$coupon->update_meta_data( '_inlty_is_loyalty_coupon', 'yes' );
		$coupon->update_meta_data( '_il_is_loyalty_coupon', 'yes' );
		$coupon->update_meta_data( '_inward_loyalty_user_id', $user_id );
		$coupon->update_meta_data( '_inlty_user_id', $user_id );
		$coupon->update_meta_data( '_il_user_id', $user_id );
		$coupon->update_meta_data( '_inward_loyalty_points_cost', $points_to_redeem );
		$coupon->update_meta_data( '_inlty_points_cost', $points_to_redeem );
		$coupon->update_meta_data( '_il_points_cost', $points_to_redeem );
		$coupon->update_meta_data( '_inward_loyalty_status', 'active' );
		$coupon->update_meta_data( '_inlty_status', 'active' );
		$coupon->update_meta_data( '_il_status', 'active' );
		$coupon->save();

		// Apply coupon to cart
		if ( WC()->cart->apply_coupon( $coupon_code ) ) {
			wp_send_json_success( array(
				/* translators: 1: Discount price HTML, 2: Points amount */
				'message' => sprintf( esc_html__( 'Successfully applied %1$s discount! (%2$d points will only be deducted when your order is placed).', 'inward-loyalty-rewards-hub' ), wc_price( $discount_amount ), $points_to_redeem ),
				'coupon'  => $coupon_code,
			) );
		} else {
			wp_send_json_error( array( 'message' => esc_html__( 'Could not apply coupon to cart.', 'inward-loyalty-rewards-hub' ) ) );
		}
	}

	/**
	 * Redeem reward voucher from My Account hub.
	 */
	public function redeem_reward_voucher() {
		check_ajax_referer( 'inward_loyalty_nonce', 'security' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => esc_html__( 'You must be logged in to redeem rewards.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$user_id   = get_current_user_id();
		$reward_id = isset( $_POST['reward_id'] ) ? intval( $_POST['reward_id'] ) : 0;

		$result = Inward_Loyalty_Rewards::redeem_reward( $user_id, $reward_id );

		if ( $result['success'] ) {
			wp_send_json_success( $result );
		} else {
			wp_send_json_error( $result );
		}
	}

	/**
	 * Convert custom amount of user points into a discount voucher coupon.
	 */
	public function convert_custom_points_voucher() {
		check_ajax_referer( 'inward_loyalty_nonce', 'security' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => esc_html__( 'You must be logged in to convert points into vouchers.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$user_id           = get_current_user_id();
		$points_to_convert = isset( $_POST['points'] ) ? intval( $_POST['points'] ) : 0;
		$user_balance      = Inward_Loyalty_Customers::get_balance( $user_id );
		$min_required      = intval( Inward_Loyalty_Settings::get( 'min_points_to_redeem', 50 ) );
		$currency_symbol   = Inward_Loyalty_Settings::get( 'currency_symbol', 'LKR' );

		if ( $points_to_convert <= 0 ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please enter a valid amount of points to convert.', 'inward-loyalty-rewards-hub' ) ) );
		}

		if ( $points_to_convert < $min_required ) {
			/* translators: %d: Minimum required points */
			wp_send_json_error( array( 'message' => sprintf( esc_html__( 'Minimum points required to generate a voucher is %d.', 'inward-loyalty-rewards-hub' ), $min_required ) ) );
		}

		if ( $points_to_convert > $user_balance ) {
			/* translators: %s: Available points balance */
			wp_send_json_error( array( 'message' => sprintf( esc_html__( 'Maximum points allowed is your available balance of %s points.', 'inward-loyalty-rewards-hub' ), number_format( $user_balance ) ) ) );
		}

		// Calculate monetary discount amount
		$discount_amount = Inward_Loyalty_Points::convert_points_to_discount( $points_to_convert );

		if ( $discount_amount <= 0 ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid voucher discount amount.', 'inward-loyalty-rewards-hub' ) ) );
		}

		// Ensure WooCommerce Coupon class exists
		if ( ! class_exists( 'WC_Coupon' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'WooCommerce Coupon system is not active.', 'inward-loyalty-rewards-hub' ) ) );
		}

		try {
			// Create dynamic WooCommerce coupon
			$coupon_code = 'INWARD-VOUCHER-' . strtoupper( wp_generate_password( 6, false ) );

			$coupon = new WC_Coupon();
			$coupon->set_code( $coupon_code );
			$coupon->set_status( 'publish' );
			$coupon->set_discount_type( 'fixed_cart' );
			$coupon->set_amount( $discount_amount );
			$coupon->set_individual_use( false );
			$coupon->set_exclude_sale_items( false );
			$coupon->set_usage_limit( 1 );
			/* translators: 1: User ID, 2: Points amount */
			$coupon->set_description( sprintf( esc_html__( 'Voucher generated by User #%1$d from %2$d points', 'inward-loyalty-rewards-hub' ), $user_id, $points_to_convert ) );

			$coupon->update_meta_data( '_inward_loyalty_is_loyalty_coupon', 'yes' );
			$coupon->update_meta_data( '_inlty_is_loyalty_coupon', 'yes' );
			$coupon->update_meta_data( '_il_is_loyalty_coupon', 'yes' );
			$coupon->update_meta_data( '_inward_loyalty_user_id', $user_id );
			$coupon->update_meta_data( '_inlty_user_id', $user_id );
			$coupon->update_meta_data( '_il_user_id', $user_id );
			$coupon->update_meta_data( '_inward_loyalty_points_cost', $points_to_convert );
			$coupon->update_meta_data( '_inlty_points_cost', $points_to_convert );
			$coupon->update_meta_data( '_il_points_cost', $points_to_convert );
			$coupon->update_meta_data( '_inward_loyalty_discount_amount', $discount_amount );
			$coupon->update_meta_data( '_inlty_discount_amount', $discount_amount );
			$coupon->update_meta_data( '_il_discount_amount', $discount_amount );
			$coupon->update_meta_data( '_inward_loyalty_status', 'active' );
			$coupon->update_meta_data( '_inlty_status', 'active' );
			$coupon->update_meta_data( '_il_status', 'active' );
			$coupon->save();

			// Auto-apply generated voucher directly to customer's active WooCommerce cart & session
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
					WC()->session->set( 'infinity_loyalty_pending_coupon', $coupon_code );
					WC()->session->set( 'il_pending_coupon', $coupon_code );
					WC()->session->save_data();
				}
			}

			wp_send_json_success( array(
				/* translators: 1: Points amount, 2: Currency symbol, 3: Discount amount, 4: Coupon code */
				'message'         => sprintf( esc_html__( 'Voucher %4$s generated! (%1$d points will only be deducted when your order is placed).', 'inward-loyalty-rewards-hub' ), $points_to_convert, $currency_symbol, number_format( $discount_amount, 2 ), $coupon_code ),
				'coupon_code'     => $coupon_code,
				'discount_amount' => number_format( $discount_amount, 2 ),
				'points_spent'    => $points_to_convert,
				'new_balance'     => $user_balance,
				'applied_to_cart' => $applied_to_cart,
				'cart_url'        => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '/cart',
				'checkout_url'    => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : '/checkout',
			) );
		} catch ( Exception $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ) );
		}
	}

	/**
	 * Admin manual points adjustment.
	 */
	public function admin_adjust_points() {
		check_ajax_referer( 'inward_loyalty_admin_nonce', 'security' );

		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized access.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$user_id     = isset( $_POST['user_id'] ) ? intval( $_POST['user_id'] ) : 0;
		$points      = isset( $_POST['points'] ) ? intval( $_POST['points'] ) : 0;
		$raw_action  = isset( $_POST['action_type'] ) ? sanitize_text_field( wp_unslash( $_POST['action_type'] ) ) : 'admin_add';
		$reason      = isset( $_POST['reason'] ) ? sanitize_text_field( wp_unslash( $_POST['reason'] ) ) : esc_html__( 'Manual Admin Adjustment', 'inward-loyalty-rewards-hub' );

		$action_type = in_array( $raw_action, array( 'add', 'admin_add', 'earn', 'credit' ), true ) ? 'admin_add' : 'admin_subtract';

		if ( ! $user_id || $points <= 0 ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid parameters.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$success = Inward_Loyalty_Customers::adjust_points( $user_id, $points, $action_type, $reason );

		if ( $success ) {
			$new_balance = Inward_Loyalty_Customers::get_balance( $user_id );
			wp_send_json_success( array(
				'message'     => esc_html__( 'Customer points updated successfully.', 'inward-loyalty-rewards-hub' ),
				'new_balance' => $new_balance,
			) );
		} else {
			wp_send_json_error( array( 'message' => esc_html__( 'Failed to update points.', 'inward-loyalty-rewards-hub' ) ) );
		}
	}

	/**
	 * Admin manual star review points adjustment.
	 */
	public function admin_adjust_star_points() {
		check_ajax_referer( 'inward_loyalty_admin_nonce', 'security' );

		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized access.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$user_id     = isset( $_POST['user_id'] ) ? intval( $_POST['user_id'] ) : 0;
		$points      = isset( $_POST['points'] ) ? intval( $_POST['points'] ) : 0;
		$action_type = isset( $_POST['action_type'] ) ? sanitize_text_field( wp_unslash( $_POST['action_type'] ) ) : 'add';
		$reason      = isset( $_POST['reason'] ) ? sanitize_text_field( wp_unslash( $_POST['reason'] ) ) : '';

		if ( ! $user_id || $points < 0 ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid parameters.', 'inward-loyalty-rewards-hub' ) ) );
		}

		if ( ! class_exists( 'Inward_Loyalty_Reviews' ) ) {
			require_once INWARD_LOYALTY_PATH . 'includes/class-il-reviews.php';
		}

		$success = Inward_Loyalty_Reviews::admin_adjust_star_points( $user_id, $points, $action_type, $reason );

		if ( $success ) {
			$star_info  = Inward_Loyalty_Reviews::get_user_star_info( $user_id );
			$badge_html = Inward_Loyalty_Reviews::render_star_badge_html( $user_id, 'small' );
			wp_send_json_success( array(
				'message'    => esc_html__( 'Customer Star Review Points updated successfully.', 'inward-loyalty-rewards-hub' ),
				'star_info'  => $star_info,
				'badge_html' => $badge_html,
			) );
		} else {
			wp_send_json_error( array( 'message' => esc_html__( 'Failed to update star review points.', 'inward-loyalty-rewards-hub' ) ) );
		}
	}

	/**
	 * Filter customer points transaction history via AJAX.
	 */
	public function filter_customer_points_history() {
		check_ajax_referer( 'inward_loyalty_nonce', 'security' );

		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please log in to view transactions.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$type       = isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : 'all';
		$date_range = isset( $_POST['date_range'] ) ? sanitize_text_field( wp_unslash( $_POST['date_range'] ) ) : 'all';
		$search     = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
		$order_by   = isset( $_POST['order_by'] ) ? sanitize_text_field( wp_unslash( $_POST['order_by'] ) ) : 'created_at_desc';
		$page       = isset( $_POST['page'] ) ? max( 1, intval( $_POST['page'] ) ) : 1;
		$per_page   = isset( $_POST['per_page'] ) ? max( 1, intval( $_POST['per_page'] ) ) : 10;
		$offset     = ( $page - 1 ) * $per_page;

		$total_count = Inward_Loyalty_Points::get_customer_logs_count( $user_id, $type, $date_range, $search );
		$total_pages = max( 1, (int) ceil( $total_count / $per_page ) );

		$logs = Inward_Loyalty_Points::get_customer_logs( $user_id, $per_page, $offset, $type, $date_range, $search, $order_by );

		ob_start();
		if ( ! empty( $logs ) ) {
			foreach ( $logs as $log ) {
				$is_positive    = ( $log->points > 0 );
				$formatted_pts  = ( $is_positive ? '+' : '' ) . number_format( $log->points ) . ' Pts';
				$date_formatted = Inward_Loyalty_Customers::format_datetime( $log->created_at, 'date' );
				$time_formatted = Inward_Loyalty_Customers::format_datetime( $log->created_at, 'time' );

				$type_label  = __( 'Activity', 'inward-loyalty-rewards-hub' );
				$badge_class = 'il-badge-primary';

				switch ( $log->type ) {
					case 'earn':
						$type_label  = __( 'Earned', 'inward-loyalty-rewards-hub' );
						$badge_class = 'il-badge-success';
						break;
					case 'redeem':
						$type_label  = __( 'Redeemed', 'inward-loyalty-rewards-hub' );
						$badge_class = 'il-badge-warning';
						break;
					case 'admin_add':
						$type_label  = __( 'Bonus Credit', 'inward-loyalty-rewards-hub' );
						$badge_class = 'il-badge-primary';
						break;
					case 'admin_subtract':
						$type_label  = __( 'Adjustment', 'inward-loyalty-rewards-hub' );
						$badge_class = 'il-badge-danger';
						break;
				}
				?>
				<tr data-type="<?php echo esc_attr( $log->type ); ?>" data-pts="<?php echo esc_attr( $log->points ); ?>" data-date="<?php echo esc_attr( $log->created_at ); ?>">
					<!-- Date & Time -->
					<td data-label="<?php esc_attr_e( 'Date & Time', 'inward-loyalty-rewards-hub' ); ?>" class="il-col-date" style="white-space: nowrap;">
						<strong style="color: var(--il-fe-text); font-size: 13px; font-weight: 600; display: block;"><?php echo esc_html( $date_formatted ); ?></strong>
						<span style="font-size: 11px; color: var(--il-fe-muted);">
							<?php echo esc_html( $time_formatted ); ?>
						</span>
					</td>

					<!-- Activity Type Badge -->
					<td data-label="<?php esc_attr_e( 'Activity Type', 'inward-loyalty-rewards-hub' ); ?>" class="il-col-type" style="white-space: nowrap;">
						<span class="il-type-badge <?php echo esc_attr( $badge_class ); ?>">
							<?php echo esc_html( $type_label ); ?>
						</span>
					</td>

					<!-- Description & Order Link -->
					<td data-label="<?php esc_attr_e( 'Details', 'inward-loyalty-rewards-hub' ); ?>" class="il-col-desc" style="font-size: 13px; line-height: 1.4;">
						<div><?php echo esc_html( $log->description ); ?></div>
						<?php
						if ( ! empty( $log->order_id ) && function_exists( 'wc_get_order' ) ) :
							$order = wc_get_order( $log->order_id );
							if ( $order ) :
								?>
								<div style="margin-top: 4px;">
									<a href="<?php echo esc_url( $order->get_view_order_url() ); ?>" class="il-order-link" target="_blank">
										<?php echo esc_html__( 'Order', 'inward-loyalty-rewards-hub' ); ?> #<?php echo esc_html( $log->order_id ); ?> &rarr;
									</a>
								</div>
							<?php endif;
						endif; ?>
					</td>

					<!-- Points Delta Pill -->
					<td data-label="<?php esc_attr_e( 'Points Delta', 'inward-loyalty-rewards-hub' ); ?>" class="il-col-pts" style="text-align: right; white-space: nowrap;">
						<span class="il-pts-pill <?php echo $is_positive ? 'il-pill-green' : 'il-pill-red'; ?>">
							<?php echo esc_html( $formatted_pts ); ?>
						</span>
					</td>
				</tr>
				<?php
			}
		} else {
			?>
			<tr>
				<td colspan="4" class="il-empty-msg" style="padding: 36px 20px; text-align: center;">
					<div class="il-empty-state">
						<h4 style="margin: 0 0 4px 0; font-size: 15px; font-weight: 600; color: var(--il-fe-text);"><?php esc_html_e( 'No Matching Transactions Found', 'inward-loyalty-rewards-hub' ); ?></h4>
						<p style="margin: 0; color: var(--il-fe-muted); font-size: 13px;"><?php esc_html_e( 'Try clearing your search query or selecting a different activity filter.', 'inward-loyalty-rewards-hub' ); ?></p>
					</div>
				</td>
			</tr>
			<?php
		}
		$html = ob_get_clean();

		// Generate Pagination HTML
		$pagination_html = Inward_Loyalty_Points::render_pagination_html( $page, $total_pages );

		wp_send_json_success( array(
			'html'            => $html,
			'pagination_html' => $pagination_html,
			'count'           => $total_count,
			'page'            => $page,
			'total_pages'     => $total_pages,
		) );
	}

	/**
	 * Admin save plugin settings.
	 */
	public function admin_save_settings() {
		check_ajax_referer( 'inward_loyalty_admin_nonce', 'security' );

		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized access.', 'inward-loyalty-rewards-hub' ) ) );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$form_raw = isset( $_POST['form_data'] ) ? wp_unslash( $_POST['form_data'] ) : '';
		parse_str( $form_raw, $form_data );

		$clean_settings = array();

		// Check if General / Tiers settings are present
		if ( isset( $form_data['earn_ratio_amount'] ) ) {
			$clean_settings['earn_ratio_amount']       = max( 1, floatval( $form_data['earn_ratio_amount'] ?? 100 ) );
			$clean_settings['earn_ratio_points']       = max( 1, floatval( $form_data['earn_ratio_points'] ?? 1 ) );
			$clean_settings['redemption_ratio_points'] = max( 1, floatval( $form_data['redemption_ratio_points'] ?? 1 ) );
			$clean_settings['min_points_to_redeem']    = max( 0, intval( $form_data['min_points_to_redeem'] ?? 50 ) );
			$clean_settings['max_points_per_order']    = max( 0, intval( $form_data['max_points_per_order'] ?? 5000 ) );
			$clean_settings['enable_tiers']            = isset( $form_data['enable_tiers'] ) ? 1 : 0;
			$clean_settings['points_label']            = sanitize_text_field( $form_data['points_label'] ?? 'Inward Points' );
			$clean_settings['currency_symbol']         = sanitize_text_field( $form_data['currency_symbol'] ?? 'LKR' );
			$clean_settings['delete_data_on_uninstall']= isset( $form_data['delete_data_on_uninstall'] ) ? 1 : 0;
		}

		// Check if Banner Customizer settings are present
		if ( isset( $form_data['banner_icon'] ) || isset( $form_data['banner_bg_color'] ) || isset( $form_data['cart_banner_earn_text'] ) || isset( $form_data['enable_cart_banners'] ) || isset( $form_data['enable_checkout_banners'] ) || isset( $form_data['enable_thankyou_banner'] ) || isset( $form_data['enable_product_page_notice'] ) || isset( $form_data['il_banners_form_submitted'] ) ) {
			$clean_settings['enable_product_page_notice'] = isset( $form_data['enable_product_page_notice'] ) ? 1 : 0;
			$clean_settings['enable_cart_banners']        = isset( $form_data['enable_cart_banners'] ) ? 1 : 0;
			$clean_settings['enable_checkout_banners']    = isset( $form_data['enable_checkout_banners'] ) ? 1 : 0;
			$clean_settings['enable_thankyou_banner']     = isset( $form_data['enable_thankyou_banner'] ) ? 1 : 0;
			$clean_settings['banner_icon']             = sanitize_text_field( $form_data['banner_icon'] ?? 'star' );
			$clean_settings['banner_custom_svg']        = isset( $form_data['banner_custom_svg'] ) ? wp_kses( $form_data['banner_custom_svg'], array(
				'svg'      => array( 'class' => true, 'width' => true, 'height' => true, 'viewbox' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'aria-hidden' => true, 'xmlns' => true, 'style' => true ),
				'path'     => array( 'd' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true ),
				'polygon'  => array( 'points' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true ),
				'polyline' => array( 'points' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true ),
				'rect'     => array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true, 'fill' => true, 'stroke' => true ),
				'circle'   => array( 'cx' => true, 'cy' => true, 'r' => true, 'fill' => true, 'stroke' => true ),
				'line'     => array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true, 'stroke' => true, 'stroke-width' => true ),
				'g'        => array( 'fill' => true, 'stroke' => true ),
				'i'        => array( 'class' => true, 'style' => true ),
				'span'     => array( 'class' => true, 'style' => true ),
			) ) : '';
			$clean_settings['banner_bg_color']         = sanitize_hex_color( $form_data['banner_bg_color'] ?? '#d31a1a' ) ?: '#d31a1a';
			$clean_settings['banner_text_color']       = sanitize_hex_color( $form_data['banner_text_color'] ?? '#ffffff' ) ?: '#ffffff';
			$clean_settings['banner_border_radius']    = max( 0, min( 50, intval( $form_data['banner_border_radius'] ?? 6 ) ) );
			$clean_settings['banner_link_text']        = sanitize_text_field( $form_data['banner_link_text'] ?? 'Click Here' );
			$clean_settings['cart_earn_notice_text']   = sanitize_text_field( $form_data['cart_earn_notice_text'] ?? 'Complete your purchase now to earn {points} {points_label}!' );
			$clean_settings['cart_banner_earn_text']   = sanitize_text_field( $form_data['cart_banner_earn_text'] ?? 'Complete your order and earn {points} points & rewards for a discount on a future purchase' );
			$clean_settings['cart_banner_balance_text']= sanitize_text_field( $form_data['cart_banner_balance_text'] ?? 'You have {balance} points earned choose your rewards {link}' );
			$clean_settings['thankyou_banner_text']    = sanitize_text_field( $form_data['thankyou_banner_text'] ?? 'You have earned {points} points for this order. You have a total of {balance}.' );
			$clean_settings['rewards_page_url']        = esc_url_raw( $form_data['rewards_page_url'] ?? '' );

			$clean_banner_templates = array();
			if ( ! empty( $form_data['banner_templates'] ) && is_array( $form_data['banner_templates'] ) ) {
				$valid_locations = array( 'cart_notice', 'cart_checkout_earn', 'cart_checkout_balance', 'cart', 'checkout', 'thankyou', 'all' );
				foreach ( $form_data['banner_templates'] as $tpl ) {
					if ( ! is_array( $tpl ) || ( empty( $tpl['text'] ) && empty( $tpl['title'] ) ) ) {
						continue;
					}
					$loc = in_array( $tpl['location'] ?? 'cart_checkout_earn', $valid_locations, true ) ? sanitize_text_field( $tpl['location'] ) : 'cart_checkout_earn';
					$clean_banner_templates[] = array(
						'id'       => sanitize_key( $tpl['id'] ?? uniqid( 'tpl_' ) ),
						'title'    => sanitize_text_field( $tpl['title'] ?? '' ),
						'location' => $loc,
						'text'     => sanitize_text_field( $tpl['text'] ?? '' ),
						'enabled'  => ! empty( $tpl['enabled'] ) ? 1 : 0,
					);
				}
			}
			$clean_settings['banner_templates'] = $clean_banner_templates;
		}

		if ( ! empty( $clean_settings ) ) {
			Inward_Loyalty_Settings::update( $clean_settings );
		}

		wp_send_json_success( array( 'message' => esc_html__( 'Settings updated successfully!', 'inward-loyalty-rewards-hub' ) ) );
	}

	/**
	 * Admin trigger sync of WP users & retroactive points calculation for completed WC orders.
	 */
	public function admin_sync_database_data() {
		check_ajax_referer( 'inward_loyalty_admin_nonce', 'security' );

		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized access.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$synced_users  = Inward_Loyalty_Customers::sync_all_wp_users();
		$synced_orders = Inward_Loyalty_Customers::sync_past_completed_orders();

		wp_send_json_success( array(
			/* translators: 1: Number of synced users, 2: Number of synced orders */
			'message' => sprintf( esc_html__( 'Database Sync Complete! Enrolled %1$d users and processed %2$d past completed WooCommerce orders.', 'inward-loyalty-rewards-hub' ), $synced_users, $synced_orders ),
		) );
	}

	/**
	 * AJAX Handler to return chart data based on selected time period.
	 */
	public function admin_get_chart_data() {
		check_ajax_referer( 'inward_loyalty_admin_nonce', 'security' );

		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized access.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$period     = isset( $_POST['period'] ) ? sanitize_text_field( wp_unslash( $_POST['period'] ) ) : '30days';
		$start_date = isset( $_POST['start_date'] ) ? sanitize_text_field( wp_unslash( $_POST['start_date'] ) ) : '';
		$end_date   = isset( $_POST['end_date'] ) ? sanitize_text_field( wp_unslash( $_POST['end_date'] ) ) : '';

		$chart_data = Inward_Loyalty_Admin_Dashboard::get_chart_data( $period, $start_date, $end_date );

		wp_send_json_success( array( 'chart_data' => $chart_data ) );
	}

	/**
	 * Save or Update a Membership Tier via AJAX.
	 */
	public function admin_save_tier() {
		check_ajax_referer( 'inward_loyalty_admin_nonce', 'security' );

		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized access.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$id                 = isset( $_POST['tier_id'] ) ? intval( $_POST['tier_id'] ) : 0;
		$name               = isset( $_POST['tier_name'] ) ? sanitize_text_field( wp_unslash( $_POST['tier_name'] ) ) : '';
		$min_spend          = isset( $_POST['min_spend'] ) ? floatval( $_POST['min_spend'] ) : 0.00;
		$min_orders         = isset( $_POST['min_orders'] ) ? intval( $_POST['min_orders'] ) : 0;
		$points_multiplier = isset( $_POST['points_multiplier'] ) ? floatval( $_POST['points_multiplier'] ) : 1.00;
		$badge_color        = isset( $_POST['badge_color'] ) ? sanitize_text_field( wp_unslash( $_POST['badge_color'] ) ) : '#4f46e5';
		$status             = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : 'active';

		if ( empty( $name ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please enter a valid Tier Name.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$result_id = Inward_Loyalty_Customers::save_tier( array(
			'id'                => $id,
			'name'              => $name,
			'min_spend'         => $min_spend,
			'min_orders'        => $min_orders,
			'points_multiplier' => $points_multiplier,
			'badge_color'       => $badge_color,
			'status'            => $status,
		) );

		if ( $result_id ) {
			wp_send_json_success( array(
				'message' => $id > 0 ? esc_html__( 'Membership Tier updated successfully!', 'inward-loyalty-rewards-hub' ) : esc_html__( 'New Membership Tier created successfully!', 'inward-loyalty-rewards-hub' ),
			) );
		} else {
			wp_send_json_error( array( 'message' => esc_html__( 'Failed to save Membership Tier.', 'inward-loyalty-rewards-hub' ) ) );
		}
	}

	/**
	 * Delete a Membership Tier via AJAX.
	 */
	public function admin_delete_tier() {
		check_ajax_referer( 'inward_loyalty_admin_nonce', 'security' );

		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized access.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$tier_id = isset( $_POST['tier_id'] ) ? intval( $_POST['tier_id'] ) : 0;
		if ( $tier_id <= 0 ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid Tier ID.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$deleted = Inward_Loyalty_Customers::delete_tier( $tier_id );
		if ( $deleted ) {
			wp_send_json_success( array( 'message' => esc_html__( 'Membership Tier deleted successfully!', 'inward-loyalty-rewards-hub' ) ) );
		} else {
			wp_send_json_error( array( 'message' => esc_html__( 'Cannot delete Tier. Ensure at least one tier remains in database.', 'inward-loyalty-rewards-hub' ) ) );
		}
	}

	/**
	 * Save or Update a Custom Earning Rule via AJAX.
	 */
	public function admin_save_custom_rule() {
		check_ajax_referer( 'inward_loyalty_admin_nonce', 'security' );

		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized access.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$rule_id  = isset( $_POST['rule_id'] ) ? intval( $_POST['rule_id'] ) : 0;
		$title    = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$points   = isset( $_POST['points'] ) ? intval( $_POST['points'] ) : 0;
		$desc     = isset( $_POST['desc'] ) ? sanitize_text_field( wp_unslash( $_POST['desc'] ) ) : '';
		$category = isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : 'custom';
		$status   = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : 'active';

		if ( empty( $title ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please enter a valid Rule Title.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$settings = Inward_Loyalty_Settings::get();
		$rules    = isset( $settings['custom_rules'] ) && is_array( $settings['custom_rules'] ) ? $settings['custom_rules'] : array();
		$found    = false;

		if ( $rule_id > 0 ) {
			foreach ( $rules as $idx => $r ) {
				if ( intval( $r['id'] ) === $rule_id ) {
					$rules[ $idx ] = array(
						'id'       => $rule_id,
						'title'    => $title,
						'points'   => $points,
						'desc'     => $desc,
						'category' => $category,
						'status'   => $status,
					);
					$found = true;
					break;
				}
			}
		}

		if ( ! $found && 0 === $rule_id ) {
			$rule_id = time();
			$rules[] = array(
				'id'       => $rule_id,
				'title'    => $title,
				'points'   => $points,
				'desc'     => $desc,
				'category' => $category,
				'status'   => $status,
			);
		}

		Inward_Loyalty_Settings::update( array( 'custom_rules' => $rules ) );

		wp_send_json_success( array(
			'message' => $found ? esc_html__( 'Earning Rule updated successfully!', 'inward-loyalty-rewards-hub' ) : esc_html__( 'New Custom Earning Rule added successfully!', 'inward-loyalty-rewards-hub' ),
		) );
	}

	/**
	 * Delete a Custom Earning Rule via AJAX.
	 */
	public function admin_delete_custom_rule() {
		check_ajax_referer( 'inward_loyalty_admin_nonce', 'security' );

		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized access.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$rule_id = isset( $_POST['rule_id'] ) ? intval( $_POST['rule_id'] ) : 0;
		if ( $rule_id <= 0 ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid Rule ID.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$settings = Inward_Loyalty_Settings::get();
		$rules    = isset( $settings['custom_rules'] ) && is_array( $settings['custom_rules'] ) ? $settings['custom_rules'] : array();
		$filtered = array();

		foreach ( $rules as $r ) {
			if ( intval( $r['id'] ) !== $rule_id ) {
				$filtered[] = $r;
			}
		}

		Inward_Loyalty_Settings::update( array( 'custom_rules' => $filtered ) );

		wp_send_json_success( array( 'message' => esc_html__( 'Earning Rule deleted successfully!', 'inward-loyalty-rewards-hub' ) ) );
	}

	/**
	 * Save or update Featured Reward Voucher via AJAX.
	 */
	public function admin_save_reward() {
		check_ajax_referer( 'inward_loyalty_admin_nonce', 'security' );

		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized access.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$title           = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$points_required = isset( $_POST['points_required'] ) ? intval( $_POST['points_required'] ) : 0;
		$reward_type     = isset( $_POST['reward_type'] ) ? sanitize_text_field( wp_unslash( $_POST['reward_type'] ) ) : 'fixed_discount';
		$discount_value  = isset( $_POST['discount_value'] ) ? floatval( $_POST['discount_value'] ) : 0;
		$description     = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';
		$status          = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : 'active';
		$reward_id       = isset( $_POST['reward_id'] ) ? intval( $_POST['reward_id'] ) : 0;

		if ( empty( $title ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Reward title is required.', 'inward-loyalty-rewards-hub' ) ) );
		}

		if ( $points_required <= 0 ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Points required must be greater than zero.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$data = array(
			'id'              => $reward_id,
			'title'           => $title,
			'description'     => $description,
			'points_required' => $points_required,
			'reward_type'     => $reward_type,
			'discount_value'  => $discount_value,
			'status'          => $status,
		);

		$result = Inward_Loyalty_Rewards::save_reward( $data );
		if ( false !== $result ) {
			wp_send_json_success( array(
				'message' => $reward_id > 0 ? esc_html__( 'Reward Voucher updated successfully!', 'inward-loyalty-rewards-hub' ) : esc_html__( 'New Reward Voucher created successfully!', 'inward-loyalty-rewards-hub' ),
			) );
		} else {
			wp_send_json_error( array( 'message' => esc_html__( 'Failed to save Reward Voucher.', 'inward-loyalty-rewards-hub' ) ) );
		}
	}

	/**
	 * Delete a Featured Reward Voucher via AJAX.
	 */
	public function admin_delete_reward() {
		check_ajax_referer( 'inward_loyalty_admin_nonce', 'security' );

		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized access.', 'inward-loyalty-rewards-hub' ) ) );
		}

		$reward_id = isset( $_POST['reward_id'] ) ? intval( $_POST['reward_id'] ) : 0;
		if ( $reward_id <= 0 ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid Reward ID.', 'inward-loyalty-rewards-hub' ) ) );
		}

		if ( Inward_Loyalty_Rewards::delete_reward( $reward_id ) ) {
			wp_send_json_success( array( 'message' => esc_html__( 'Reward Voucher deleted successfully!', 'inward-loyalty-rewards-hub' ) ) );
		} else {
			wp_send_json_error( array( 'message' => esc_html__( 'Failed to delete Reward Voucher.', 'inward-loyalty-rewards-hub' ) ) );
		}
	}
}
