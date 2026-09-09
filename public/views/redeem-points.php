<?php
/**
 * Public Redeem Points & Custom Voucher Generator View - Simple & Professional Clean UI.
 *
 * @package Inward_Loyalty_Rewards_Hub
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.I18n.TextDomainMismatch, WordPress.Security.EscapeOutput.OutputNotEscaped

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$user_id       = get_current_user_id();
$balance       = Inward_Loyalty_Customers::get_balance( $user_id );
$rewards       = Inward_Loyalty_Rewards::get_rewards( 'active' );
$currency      = Inward_Loyalty_Settings::get( 'currency_symbol', 'LKR' );
$points_label  = Inward_Loyalty_Settings::get( 'points_label', 'Inward Points' );
$min_points    = intval( Inward_Loyalty_Settings::get( 'min_points_to_redeem', 50 ) );
$default_input = max( $min_points, min( $balance, 100 ) );
$default_worth = Inward_Loyalty_Points::convert_points_to_discount( $default_input );
$effective_max = $balance;
?>

<div class="il-public-redeem-container">

	<!-- Hidden Configuration Fields for JS AJAX Engine -->
	<input type="hidden" id="il_nonce_field" value="<?php echo esc_attr( wp_create_nonce( 'inlty_nonce' ) ); ?>">
	<input type="hidden" id="il_ajax_url_field" value="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
	<input type="hidden" id="il_redemption_ratio_field" value="<?php echo esc_attr( floatval( Inward_Loyalty_Settings::get( 'redemption_ratio_points', 1 ) ) ); ?>">
	<input type="hidden" id="il_cart_url_field" value="<?php echo esc_url( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '/cart' ); ?>">
	<input type="hidden" id="il_checkout_url_field" value="<?php echo esc_url( function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : '/checkout' ); ?>">

	<!-- 1. Header Card with Available Balance -->
	<div class="il-card il-redeem-header-card">
		<div class="il-redeem-header-left">
			<h3 class="il-card-title"><?php esc_html_e( 'Redeem Rewards & Vouchers', 'inward-loyalty-rewards-hub' ); ?></h3>
			<p class="il-card-desc"><?php esc_html_e( 'Convert your earned points into instant store discount coupons or claim featured vouchers.', 'inward-loyalty-rewards-hub' ); ?></p>
		</div>
		<div class="il-header-balance-chip">
			<span class="il-chip-lbl"><?php esc_html_e( 'Available Balance:', 'inward-loyalty-rewards-hub' ); ?></span>
			<strong class="il-chip-pts"><?php echo number_format( $balance ); ?> <?php echo esc_html( $points_label ); ?></strong>
		</div>
	</div>

	<!-- Dynamic Success Alert Banner -->
	<div id="il_redeem_result_banner" class="il-alert-banner il-alert-success" style="display:none;">
		<div class="il-alert-icon">
			<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
		</div>
		<div class="il-alert-content">
			<h4 class="il-alert-heading"><?php esc_html_e( 'Voucher Code Generated Successfully!', 'inward-loyalty-rewards-hub' ); ?></h4>
			<p id="il_banner_msg" class="il-alert-text"></p>
			<div class="il-coupon-action-group">
				<code id="il_coupon_code_display" class="il-coupon-code-badge"></code>
				<button type="button" id="il_btn_copy_coupon" class="il-btn il-btn-primary il-btn-sm">
					<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
					<span><?php esc_html_e( 'Copy Code', 'inward-loyalty-rewards-hub' ); ?></span>
				</button>
				<a id="il_banner_checkout_btn" href="<?php echo esc_url( function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : '/checkout' ); ?>" class="il-btn il-btn-success il-btn-sm">
					<span><?php esc_html_e( 'Go to Checkout &rarr;', 'inward-loyalty-rewards-hub' ); ?></span>
				</a>
			</div>
		</div>
	</div>

	<!-- 2. ACTIVE GENERATED COUPONS LIST -->
	<?php
	// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_query
	$raw_user_coupons = get_posts( array(
		'post_type'      => 'shop_coupon',
		'post_status'    => 'publish',
		'posts_per_page' => 20,
		'meta_query'     => array(
			'relation' => 'AND',
			array(
				'relation' => 'OR',
				array( 'key' => '_inward_loyalty_is_loyalty_coupon', 'value' => 'yes', 'compare' => '=' ),
				array( 'key' => '_inlty_is_loyalty_coupon', 'value' => 'yes', 'compare' => '=' ),
				array( 'key' => '_il_is_loyalty_coupon', 'value' => 'yes', 'compare' => '=' ),
			),
			array(
				'relation' => 'OR',
				array( 'key' => '_inward_loyalty_user_id', 'value' => $user_id, 'compare' => '=' ),
				array( 'key' => '_inlty_user_id', 'value' => $user_id, 'compare' => '=' ),
				array( 'key' => '_il_user_id', 'value' => $user_id, 'compare' => '=' ),
			),
		),
	) );
	// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_query

	$user_active_coupons = array();
	if ( ! empty( $raw_user_coupons ) ) {
		foreach ( $raw_user_coupons as $c_post ) {
			$c_obj = new WC_Coupon( $c_post->ID );
			if ( ! $c_obj->get_id() || 'publish' !== $c_obj->get_status() ) {
				continue;
			}
			$usage_count = $c_obj->get_usage_count();
			$usage_limit = $c_obj->get_usage_limit();
			$c_status    = $c_obj->get_meta( '_inward_loyalty_status' ) ?: ( $c_obj->get_meta( '_inlty_status' ) ?: $c_obj->get_meta( '_il_status' ) );

			if ( 'used' === $c_status || 'expired' === $c_status || ( $usage_limit > 0 && $usage_count >= $usage_limit ) || ( $usage_count >= 1 ) ) {
				if ( 'used' !== $c_status ) {
					$c_obj->update_meta_data( '_inward_loyalty_status', 'used' );
					$c_obj->update_meta_data( '_inlty_status', 'used' );
					$c_obj->update_meta_data( '_il_status', 'used' );
					$c_obj->save();
				}
				continue;
			}

			$user_active_coupons[] = $c_obj;
		}
	}
	?>

	<?php if ( ! empty( $user_active_coupons ) ) : ?>
		<div class="il-card il-active-coupons-card">
			<div class="il-card-header">
				<div class="il-card-title-wrap">
					<h4 class="il-card-title"><?php esc_html_e( 'My Active Generated Vouchers', 'inward-loyalty-rewards-hub' ); ?></h4>
					<p class="il-card-desc"><?php esc_html_e( 'These coupon codes are active and ready to use. Points are only deducted when you complete an order.', 'inward-loyalty-rewards-hub' ); ?></p>
				</div>
				<span class="il-badge-count"><?php echo count( $user_active_coupons ); ?> <?php esc_html_e( 'Active', 'inward-loyalty-rewards-hub' ); ?></span>
			</div>

			<div class="il-coupons-list">
				<?php foreach ( $user_active_coupons as $c_obj ) : 
					$c_code = $c_obj->get_code();
					$c_pts_meta = $c_obj->get_meta( '_inward_loyalty_points_cost' );
					if ( '' === $c_pts_meta ) {
						$c_pts_meta = $c_obj->get_meta( '_inlty_points_cost' );
					}
					if ( '' === $c_pts_meta ) {
						$c_pts_meta = $c_obj->get_meta( '_il_points_cost' );
					}
					$c_pts  = intval( $c_pts_meta );
					$c_type = $c_obj->get_discount_type();
					$c_amt  = $c_obj->get_amount();
					$is_free_ship = $c_obj->get_free_shipping();
					$is_pre_deducted = ( 'yes' === $c_obj->get_meta( '_inward_loyalty_is_pre_deducted' ) );
					$orig_pts = intval( $c_obj->get_meta( '_inward_loyalty_original_points_cost' ) );

					if ( $is_free_ship && empty( $c_amt ) ) {
						$formatted_val = __( 'FREE SHIPPING', 'inward-loyalty-rewards-hub' );
					} elseif ( 'percent' === $c_type ) {
						$formatted_val = $c_amt . '% OFF';
					} else {
						$formatted_val = $currency . ' ' . number_format( $c_amt, 2 ) . ' OFF';
					}

					$pts_subtext = $is_pre_deducted ? ( ( $orig_pts > 0 ? number_format( $orig_pts ) . ' Pts ' : '' ) . __( 'Pre-redeemed', 'inward-loyalty-rewards-hub' ) ) : ( number_format( $c_pts ) . ' ' . __( 'Pts deducted at checkout', 'inward-loyalty-rewards-hub' ) );
					$checkout_apply_url = function_exists( 'wc_get_checkout_url' ) ? ( wc_get_checkout_url() . '?apply_coupon=' . rawurlencode( strtoupper( $c_code ) ) ) : ( '/checkout/?apply_coupon=' . rawurlencode( strtoupper( $c_code ) ) );
				?>
					<div class="il-coupon-row">
						<div class="il-coupon-left">
							<code class="il-code-text"><?php echo esc_html( strtoupper( $c_code ) ); ?></code>
							<div class="il-coupon-meta">
								<strong class="il-coupon-val"><?php echo esc_html( $formatted_val ); ?></strong> &bull; 
								<span class="il-coupon-pts-info"><?php echo esc_html( $pts_subtext ); ?></span>
							</div>
						</div>
						<div class="il-coupon-right">
							<button type="button" class="il-btn il-btn-secondary il-btn-sm il-btn-copy-individual il-btn-copy-ticket" data-code="<?php echo esc_attr( strtoupper( $c_code ) ); ?>">
								<?php esc_html_e( 'Copy Code', 'inward-loyalty-rewards-hub' ); ?>
							</button>
							<a href="<?php echo esc_url( $checkout_apply_url ); ?>" class="il-btn il-btn-primary il-btn-sm il-btn-apply-ticket" data-code="<?php echo esc_attr( strtoupper( $c_code ) ); ?>">
								<?php esc_html_e( 'Apply to Checkout →', 'inward-loyalty-rewards-hub' ); ?>
							</a>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<!-- 3. CONVERT CUSTOM POINTS CONSOLE -->
	<div class="il-card il-converter-card">
		<div class="il-card-header">
			<div class="il-card-title-wrap">
				<h4 class="il-card-title"><?php esc_html_e( 'Convert Custom Points to Discount Voucher', 'inward-loyalty-rewards-hub' ); ?></h4>
				<p class="il-card-desc"><?php esc_html_e( 'Enter the amount of points you wish to convert into a WooCommerce coupon code.', 'inward-loyalty-rewards-hub' ); ?></p>
			</div>
		</div>

		<div class="il-converter-form-wrap">
			<div class="il-converter-fields-row">
				<!-- Input Field -->
				<div class="il-field-group">
					<label for="il_custom_points_input" class="il-field-label">
						<?php esc_html_e( 'Points Amount to Convert:', 'inward-loyalty-rewards-hub' ); ?>
					</label>
					<div class="il-input-group">
						<input type="number" id="il_custom_points_input" class="il-input-text" min="<?php echo esc_attr( $min_points ); ?>" max="<?php echo esc_attr( $effective_max ); ?>" value="<?php echo esc_attr( min( $default_input, $effective_max ) ); ?>" placeholder="100">
						<span class="il-input-addon"><?php echo esc_html( $points_label ); ?></span>
					</div>
				</div>

				<!-- Live Preview Badge -->
				<div class="il-preview-box">
					<span class="il-preview-caption"><?php esc_html_e( 'Discount Worth:', 'inward-loyalty-rewards-hub' ); ?></span>
					<strong id="il_calc_discount_preview" class="il-preview-amount">
						<?php echo esc_html( $currency ); ?> <?php echo number_format( $default_worth, 2 ); ?> OFF
					</strong>
				</div>
			</div>

			<!-- Preset Quick Select Buttons -->
			<div class="il-presets-row">
				<span class="il-presets-label"><?php esc_html_e( 'Quick Select:', 'inward-loyalty-rewards-hub' ); ?></span>
				<div class="il-chips-list">
					<button type="button" class="il-chip-btn" data-pts="50">50 Pts</button>
					<button type="button" class="il-chip-btn" data-pts="100">100 Pts</button>
					<button type="button" class="il-chip-btn" data-pts="250">250 Pts</button>
					<button type="button" class="il-chip-btn" data-pts="500">500 Pts</button>
					<?php if ( $effective_max >= $min_points ) : ?>
						<button type="button" class="il-chip-btn il-chip-max" data-pts="<?php echo esc_attr( $effective_max ); ?>">
							<?php
							/* translators: %s: Maximum points formatted */
							printf( esc_html__( 'All (%s Pts)', 'inward-loyalty-rewards-hub' ), esc_html( number_format( $effective_max ) ) );
							?>
						</button>
					<?php endif; ?>
				</div>
			</div>

			<!-- Generate Button -->
			<div class="il-converter-btn-wrap">
				<?php if ( $balance >= $min_points ) : ?>
					<button type="button" id="il_btn_generate_voucher" class="il-btn il-btn-primary il-btn-lg il-btn-full">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>
						<span><?php esc_html_e( 'Generate Discount Voucher Code', 'inward-loyalty-rewards-hub' ); ?></span>
					</button>
				<?php else : ?>
					<button type="button" class="il-btn il-btn-disabled il-btn-lg il-btn-full" disabled>
						<?php
						/* translators: %d: Minimum points required */
						printf( esc_html__( 'Minimum %d points required to convert', 'inward-loyalty-rewards-hub' ), intval( $min_points ) );
						?>
					</button>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<!-- 4. FEATURED REWARDS CATALOG -->
	<?php if ( ! empty( $rewards ) ) : ?>
		<div class="il-card il-catalog-card">
			<div class="il-card-header">
				<div class="il-card-title-wrap">
					<h4 class="il-card-title"><?php esc_html_e( 'Featured Reward Vouchers', 'inward-loyalty-rewards-hub' ); ?></h4>
					<p class="il-card-desc"><?php esc_html_e( 'Exchange points for pre-configured percentage coupons, discounts, and store benefits.', 'inward-loyalty-rewards-hub' ); ?></p>
				</div>
			</div>

			<div class="il-rewards-grid">
				<?php foreach ( $rewards as $reward ) : 
					$can_redeem = ( $balance >= $reward->points_required );
					$cost_diff  = max( 0, $reward->points_required - $balance );
					
					$reward_type_label = '';
					$badge_style_cls   = 'il-badge-tier';

					if ( 'percent_discount' === $reward->reward_type ) {
						$reward_type_label = $reward->discount_value . '% OFF';
					} elseif ( 'free_shipping' === $reward->reward_type ) {
						$reward_type_label = __( 'Free Shipping', 'inward-loyalty-rewards-hub' );
					} else {
						$reward_type_label = $currency . ' ' . number_format( $reward->discount_value, 2 ) . ' OFF';
					}
				?>
					<div class="il-reward-box <?php echo $can_redeem ? 'is-redeemable' : 'is-unreachable'; ?>">
						<div class="il-reward-head">
							<span class="il-reward-pill"><?php echo esc_html( $reward_type_label ); ?></span>
							<span class="il-reward-pts-cost"><strong><?php echo number_format( $reward->points_required ); ?></strong> pts</span>
						</div>

						<div class="il-reward-info">
							<h5 class="il-reward-name"><?php echo esc_html( $reward->title ); ?></h5>
							<p class="il-reward-summary"><?php echo esc_html( $reward->description ); ?></p>
						</div>

						<div class="il-reward-action">
							<?php if ( $can_redeem ) : ?>
								<button type="button" class="il-btn il-btn-primary il-btn-sm il-btn-full il-btn-redeem-voucher" data-reward-id="<?php echo esc_attr( $reward->id ); ?>">
									<?php esc_html_e( 'Redeem Voucher', 'inward-loyalty-rewards-hub' ); ?>
								</button>
							<?php else : ?>
								<button type="button" class="il-btn il-btn-disabled il-btn-sm il-btn-full" disabled>
									<?php
									/* translators: %d: Additional points needed */
									printf( esc_html__( 'Need %d More Pts', 'inward-loyalty-rewards-hub' ), intval( $cost_diff ) );
									?>
								</button>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

</div>
