<?php
/**
 * Public Points Balance & Summary View - Simple & Professional Clean UI.
 *
 * @package Inward_Loyalty_Rewards_Hub
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.I18n.TextDomainMismatch, WordPress.Security.EscapeOutput.OutputNotEscaped

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$user_id         = get_current_user_id();
$user            = get_userdata( $user_id );
$points_balance  = Inward_Loyalty_Customers::get_balance( $user_id );
$lifetime_points = Inward_Loyalty_Customers::get_lifetime_points( $user_id );
$total_redeemed  = Inward_Loyalty_Customers::get_total_redeemed( $user_id );
$point_value     = Inward_Loyalty_Points::convert_points_to_discount( $points_balance );
$currency        = Inward_Loyalty_Settings::get( 'currency_symbol', 'LKR' );
$points_label    = Inward_Loyalty_Settings::get( 'points_label', 'Inward Points' );
$earn_amount     = floatval( Inward_Loyalty_Settings::get( 'earn_ratio_amount', 100 ) );
$earn_pts        = floatval( Inward_Loyalty_Settings::get( 'earn_ratio_points', 1 ) );
$tier_info       = Inward_Loyalty_Customers::get_next_tier_info( $user_id );
$tier            = $tier_info['current_tier'];
$next_tier       = $tier_info['next_tier'];
$progress_pct    = $tier_info['progress_pct'];
$needed_spend    = $tier_info['needed_spend'];
$total_spend     = $tier_info['total_spend'];

// User display info
$user_display_name = $user ? ( ! empty( $user->display_name ) ? $user->display_name : ( ! empty( $user->first_name ) ? $user->first_name . ' ' . $user->last_name : $user->user_login ) ) : __( 'Valued Customer', 'inward-loyalty-rewards-hub' );
$initials          = strtoupper( substr( trim( $user_display_name ), 0, 1 ) );
$member_since      = ( $user && ! empty( $user->user_registered ) ) ? date_i18n( 'F Y', strtotime( $user->user_registered ) ) : date_i18n( 'F Y' );

// URLs
$redeem_url  = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( Inward_Loyalty_My_Account::ENDPOINT_REDEEM ) : '#il_tab_redeem';
$history_url = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( Inward_Loyalty_My_Account::ENDPOINT_HISTORY ) : '#il_tab_history';
$shop_url    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );

// Active tiers
$all_tiers = Inward_Loyalty_Customers::get_all_tiers( 'active' );
if ( empty( $all_tiers ) && $tier ) {
	$all_tiers = array( $tier );
}

$tier_color = ( $tier && ! empty( $tier->badge_color ) ) ? $tier->badge_color : '#4f46e5';
$tier_name  = ( $tier && ! empty( $tier->name ) ) ? $tier->name : __( 'Standard', 'inward-loyalty-rewards-hub' );
$multiplier = ( $tier && ! empty( $tier->points_multiplier ) ) ? floatval( $tier->points_multiplier ) : 1.00;
?>

<div class="il-public-balance-container">

	<!-- 1. CLEAN & PROFESSIONAL MEMBERSHIP OVERVIEW CARD -->
	<div class="il-card il-overview-card">
		<div class="il-overview-main">
			<!-- Left Column: User & Membership Details -->
			<div class="il-overview-user">
				<div class="il-avatar-initials" style="background-color: <?php echo esc_attr( $tier_color ); ?>;">
					<?php echo esc_html( $initials ); ?>
				</div>
				<div class="il-user-details">
					<div class="il-badge-tag-wrap">
						<span class="il-pro-badge il-badge-tier" style="border-color: <?php echo esc_attr( $tier_color ); ?>40; color: <?php echo esc_attr( $tier_color ); ?>; background: <?php echo esc_attr( $tier_color ); ?>12;">
							<span class="il-dot" style="background-color: <?php echo esc_attr( $tier_color ); ?>;"></span>
							<?php echo esc_html( $tier_name ); ?> Tier &bull; <?php echo esc_html( number_format( $multiplier, 2 ) ); ?>x Multiplier
						</span>
					</div>
					<h2 class="il-user-heading"><?php echo esc_html( $user_display_name ); ?></h2>
					<p class="il-user-meta-sub">
						<?php
						/* translators: %s: Registration date */
						printf( esc_html__( 'Member since %s', 'inward-loyalty-rewards-hub' ), esc_html( $member_since ) );
						?> &bull; 
						<?php
						/* translators: %d: User ID */
						printf( esc_html__( 'ID: #%d', 'inward-loyalty-rewards-hub' ), intval( $user_id ) );
						?>
					</p>
				</div>
			</div>

			<!-- Right Column: Current Balance Stat Box -->
			<div class="il-overview-balance-box">
				<span class="il-balance-caption"><?php esc_html_e( 'Available Points Balance', 'inward-loyalty-rewards-hub' ); ?></span>
				<div class="il-balance-display">
					<span class="il-balance-number"><?php echo number_format( $points_balance ); ?></span>
					<span class="il-balance-unit"><?php echo esc_html( $points_label ); ?></span>
				</div>
				<div class="il-balance-discount-equiv">
					<span>= <strong><?php echo esc_html( $currency ); ?> <?php echo number_format( $point_value, 2 ); ?></strong> <?php esc_html_e( 'Store Discount Value', 'inward-loyalty-rewards-hub' ); ?></span>
				</div>
			</div>
		</div>
	</div>

	<!-- 2. CLEAN TIER PROGRESSION CARD -->
	<div class="il-card il-tier-card">
		<div class="il-card-header">
			<div class="il-card-title-wrap">
				<h3 class="il-card-title"><?php esc_html_e( 'Membership Tier & Multipliers', 'inward-loyalty-rewards-hub' ); ?></h3>
				<p class="il-card-desc"><?php esc_html_e( 'Spend more on our store to climb tiers and unlock higher point multipliers on every order.', 'inward-loyalty-rewards-hub' ); ?></p>
			</div>
			<div class="il-tier-status-pill">
				<span>
					<?php
					/* translators: %s: Current tier name */
					printf( esc_html__( 'Current Tier: %s', 'inward-loyalty-rewards-hub' ), '<strong>' . esc_html( $tier_name ) . '</strong>' );
					?>
				</span>
			</div>
		</div>

		<!-- Progress Bar Track -->
		<div class="il-tier-progress-box">
			<div class="il-progress-meta-row">
				<span class="il-progress-spent">
					<?php
					/* translators: 1: Currency symbol, 2: Total spend amount */
					printf( esc_html__( 'Total Spend: %1$s %2$s', 'inward-loyalty-rewards-hub' ), esc_html( $currency ), '<strong>' . esc_html( number_format( $total_spend, 2 ) ) . '</strong>' );
					?>
				</span>
				<span class="il-progress-target">
					<?php if ( $next_tier ) : ?>
						<?php
						/* translators: 1: Progress percentage, 2: Next tier name, 3: Multiplier value */
						printf( esc_html__( '%1$d%% towards %2$s Tier (%3$sx Multiplier)', 'inward-loyalty-rewards-hub' ), intval( $progress_pct ), esc_html( $next_tier->name ), esc_html( number_format( $next_tier->points_multiplier, 2 ) ) );
						?>
					<?php else : ?>
						<strong style="color: #15803d;"><?php esc_html_e( 'Highest Tier Achieved', 'inward-loyalty-rewards-hub' ); ?></strong>
					<?php endif; ?>
				</span>
			</div>

			<div class="il-progress-track">
				<div class="il-progress-bar" data-pct="<?php echo intval( $progress_pct ); ?>" style="width: <?php echo intval( $progress_pct ); ?>%; background-color: <?php echo esc_attr( $tier_color ); ?>;"></div>
			</div>

			<div class="il-progress-note">
				<?php if ( $next_tier ) : ?>
					<span class="il-note-text">
						<?php 
						/* translators: 1: Currency symbol, 2: Needed spend amount, 3: Next tier name */
						printf( esc_html__( 'Spend %1$s %2$s more to unlock %3$s Tier benefits.', 'inward-loyalty-rewards-hub' ), esc_html( $currency ), '<strong>' . esc_html( number_format( $needed_spend, 2 ) ) . '</strong>', '<strong>' . esc_html( $next_tier->name ) . '</strong>' ); 
						?>
					</span>
				<?php else : ?>
					<span class="il-note-text" style="color: #15803d; font-weight: 600;">
						<?php esc_html_e( 'You are enjoying top tier benefits and maximum points multipliers on all purchases.', 'inward-loyalty-rewards-hub' ); ?>
					</span>
				<?php endif; ?>
			</div>
		</div>

		<!-- Tiers Comparison Row -->
		<?php if ( ! empty( $all_tiers ) && count( $all_tiers ) > 1 ) : ?>
			<div class="il-tiers-grid">
				<?php foreach ( $all_tiers as $t_item ) : 
					$is_curr = ( $tier && (int) $tier->id === (int) $t_item->id );
					$is_unlocked = ( $total_spend >= floatval( $t_item->min_spend ) );
					$item_color = ! empty( $t_item->badge_color ) ? $t_item->badge_color : '#4f46e5';
				?>
					<div class="il-tier-col <?php echo $is_curr ? 'is-active-tier' : ( $is_unlocked ? 'is-unlocked-tier' : '' ); ?>">
						<div class="il-tier-col-header">
							<span class="il-tier-col-name"><?php echo esc_html( $t_item->name ); ?></span>
							<?php if ( $is_curr ) : ?>
								<span class="il-tier-col-badge"><?php esc_html_e( 'Current', 'inward-loyalty-rewards-hub' ); ?></span>
							<?php endif; ?>
						</div>
						<div class="il-tier-col-mult">
							<strong><?php echo esc_html( number_format( $t_item->points_multiplier, 2 ) ); ?>x</strong> <?php esc_html_e( 'Points', 'inward-loyalty-rewards-hub' ); ?>
						</div>
						<div class="il-tier-col-spend">
							<?php if ( floatval( $t_item->min_spend ) <= 0 ) : ?>
								<?php esc_html_e( 'Starting Tier', 'inward-loyalty-rewards-hub' ); ?>
							<?php else : ?>
								<?php
								/* translators: 1: Currency symbol, 2: Minimum spend amount */
								printf( esc_html__( 'Spend %1$s %2$s+', 'inward-loyalty-rewards-hub' ), esc_html( $currency ), esc_html( number_format( $t_item->min_spend, 0 ) ) );
								?>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>

	<!-- 3. 4-CARD SIMPLE STATS GRID -->
	<div class="il-stats-grid">
		<!-- 1. Current Balance -->
		<div class="il-stat-card">
			<div class="il-stat-icon il-icon-indigo">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg>
			</div>
			<div class="il-stat-content">
				<span class="il-stat-label"><?php esc_html_e( 'Current Balance', 'inward-loyalty-rewards-hub' ); ?></span>
				<strong class="il-stat-val il-text-indigo"><?php echo number_format( $points_balance ); ?></strong>
				<span class="il-stat-desc"><?php echo esc_html( $points_label ); ?></span>
			</div>
		</div>

		<!-- 2. Store Credit Value -->
		<div class="il-stat-card">
			<div class="il-stat-icon il-icon-green">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
			</div>
			<div class="il-stat-content">
				<span class="il-stat-label"><?php esc_html_e( 'Discount Value', 'inward-loyalty-rewards-hub' ); ?></span>
				<strong class="il-stat-val il-text-green"><?php echo esc_html( $currency ); ?> <?php echo number_format( $point_value, 2 ); ?></strong>
				<span class="il-stat-desc"><?php esc_html_e( 'Available to Redeem', 'inward-loyalty-rewards-hub' ); ?></span>
			</div>
		</div>

		<!-- 3. Lifetime Earned -->
		<div class="il-stat-card">
			<div class="il-stat-icon il-icon-blue">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline><polyline points="17 6 23 6 23 12"></polyline></svg>
			</div>
			<div class="il-stat-content">
				<span class="il-stat-label"><?php esc_html_e( 'Lifetime Earned', 'inward-loyalty-rewards-hub' ); ?></span>
				<strong class="il-stat-val"><?php echo number_format( $lifetime_points ); ?></strong>
				<span class="il-stat-desc"><?php esc_html_e( 'Total Accumulated', 'inward-loyalty-rewards-hub' ); ?></span>
			</div>
		</div>

		<!-- 4. Total Redeemed -->
		<div class="il-stat-card">
			<div class="il-stat-icon il-icon-amber">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>
			</div>
			<div class="il-stat-content">
				<span class="il-stat-label"><?php esc_html_e( 'Total Redeemed', 'inward-loyalty-rewards-hub' ); ?></span>
				<strong class="il-stat-val"><?php echo number_format( $total_redeemed ); ?></strong>
				<span class="il-stat-desc"><?php esc_html_e( 'Points Redeemed', 'inward-loyalty-rewards-hub' ); ?></span>
			</div>
		</div>
	</div>

	<!-- 4. HOW TO EARN & BENEFIT SUMMARY -->
	<div class="il-card il-info-card">
		<div class="il-card-header">
			<div class="il-card-title-wrap">
				<h3 class="il-card-title"><?php esc_html_e( 'How to Earn & Use Points', 'inward-loyalty-rewards-hub' ); ?></h3>
				<p class="il-card-desc"><?php esc_html_e( 'Earn points with every order, level up your tier for bonus multipliers, and redeem instant discounts at checkout.', 'inward-loyalty-rewards-hub' ); ?></p>
			</div>
		</div>

		<div class="il-rules-row">
			<div class="il-rule-item">
				<div class="il-rule-num">1</div>
				<div class="il-rule-body">
					<h4><?php esc_html_e( 'Shop & Earn', 'inward-loyalty-rewards-hub' ); ?></h4>
					<p>
						<?php
						/* translators: 1: Points earned text, 2: Currency symbol, 3: Spend amount */
						printf( esc_html__( 'Earn %1$s for every %2$s %3$s spent on store products automatically.', 'inward-loyalty-rewards-hub' ), '<strong>' . esc_html( $earn_pts . ' ' . $points_label ) . '</strong>', esc_html( $currency ), '<strong>' . esc_html( number_format( $earn_amount ) ) . '</strong>' );
						?>
					</p>
				</div>
			</div>

			<div class="il-rule-item">
				<div class="il-rule-num">2</div>
				<div class="il-rule-body">
					<h4><?php esc_html_e( 'Boost Multipliers', 'inward-loyalty-rewards-hub' ); ?></h4>
					<p><?php esc_html_e( 'Higher membership tiers grant automatic bonus multipliers up to 2.0x on all completed orders.', 'inward-loyalty-rewards-hub' ); ?></p>
				</div>
			</div>

			<div class="il-rule-item">
				<div class="il-rule-num">3</div>
				<div class="il-rule-body">
					<h4><?php esc_html_e( 'Leave Product Reviews', 'inward-loyalty-rewards-hub' ); ?></h4>
					<p><?php esc_html_e( 'Receive bonus reward points when you submit verified ratings and reviews on purchased items.', 'inward-loyalty-rewards-hub' ); ?></p>
				</div>
			</div>

			<div class="il-rule-item">
				<div class="il-rule-num">4</div>
				<div class="il-rule-body">
					<h4><?php esc_html_e( 'Redeem at Checkout', 'inward-loyalty-rewards-hub' ); ?></h4>
					<p><?php esc_html_e( 'Convert points into instant discount coupon codes or apply points directly during checkout.', 'inward-loyalty-rewards-hub' ); ?></p>
				</div>
			</div>
		</div>
	</div>

</div>
