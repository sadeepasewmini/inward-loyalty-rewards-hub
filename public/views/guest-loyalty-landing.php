<?php
/**
 * Public Guest Loyalty Program Landing Page View - Simple & Professional Clean UI.
 *
 * @package Inward_Loyalty_Rewards_Hub
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.I18n.TextDomainMismatch

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$earn_amount    = Inward_Loyalty_Settings::get( 'earn_ratio_amount', 100 );
$earn_pts       = Inward_Loyalty_Settings::get( 'earn_ratio_points', 1 );
$currency       = Inward_Loyalty_Settings::get( 'currency_symbol', 'LKR' );
$points_label   = Inward_Loyalty_Settings::get( 'points_label', 'Inward Points' );
$my_account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
$shop_url       = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
?>

<div class="il-guest-landing-hub">

	<!-- 1. CLEAN HERO BANNER -->
	<div class="il-card il-guest-hero-card">
		<div class="il-guest-hero-content">
			<div class="il-badge-tag-wrap">
				<span class="il-pro-badge il-badge-tier">
					<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
					<?php esc_html_e( 'Customer Loyalty & Rewards Program', 'inward-loyalty-rewards-hub' ); ?>
				</span>
			</div>

			<h1 class="il-guest-hero-title"><?php esc_html_e( 'Earn Points. Unlock Perks. Save Money.', 'inward-loyalty-rewards-hub' ); ?></h1>
			
			<p class="il-guest-hero-sub">
				<?php 
				printf( 
					wp_kses_post( 
						/* translators: 1: Points earned HTML, 2: Currency symbol, 3: Spend amount HTML */
						__( 'Join our loyalty program today! Earn %1$s for every %2$s %3$s spent, level up membership tiers for bonus multiplier boosts, and redeem instant discounts at checkout.', 'inward-loyalty-rewards-hub' ) 
					), 
					'<strong>' . esc_html( $earn_pts . ' ' . $points_label ) . '</strong>', 
					esc_html( $currency ), 
					'<strong>' . esc_html( number_format( $earn_amount ) ) . '</strong>' 
				); 
				?>
			</p>

			<div class="il-guest-hero-actions">
				<a href="<?php echo esc_url( $my_account_url ); ?>" class="il-btn il-btn-primary il-btn-lg">
					<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
					<span><?php esc_html_e( 'Sign In to My Account', 'inward-loyalty-rewards-hub' ); ?></span>
				</a>
				<a href="<?php echo esc_url( $my_account_url ); ?>" class="il-btn il-btn-secondary il-btn-lg">
					<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
					<span><?php esc_html_e( 'Create Free Account', 'inward-loyalty-rewards-hub' ); ?></span>
				</a>
			</div>
		</div>
	</div>

	<!-- 2. 3-STEP ONBOARDING GUIDE -->
	<div class="il-card il-guest-steps-card">
		<div class="il-card-header" style="text-align: center; justify-content: center;">
			<div class="il-card-title-wrap" style="text-align: center;">
				<h3 class="il-card-title"><?php esc_html_e( 'How the Program Works', 'inward-loyalty-rewards-hub' ); ?></h3>
				<p class="il-card-desc"><?php esc_html_e( 'Start earning rewards on every store purchase in 3 easy steps.', 'inward-loyalty-rewards-hub' ); ?></p>
			</div>
		</div>

		<div class="il-guest-steps-grid">
			<!-- Step 1 -->
			<div class="il-guest-step-item">
				<div class="il-step-number">1</div>
				<h4 class="il-step-title"><?php esc_html_e( 'Shop & Earn Points', 'inward-loyalty-rewards-hub' ); ?></h4>
				<p class="il-step-desc"><?php esc_html_e( 'Place orders on our store and accumulate reward points in your account automatically.', 'inward-loyalty-rewards-hub' ); ?></p>
			</div>

			<!-- Step 2 -->
			<div class="il-guest-step-item">
				<div class="il-step-number">2</div>
				<h4 class="il-step-title"><?php esc_html_e( 'Level Up Tiers', 'inward-loyalty-rewards-hub' ); ?></h4>
				<p class="il-step-desc"><?php esc_html_e( 'Climb membership tiers as you spend to unlock points multiplier boosts up to 2.0x.', 'inward-loyalty-rewards-hub' ); ?></p>
			</div>

			<!-- Step 3 -->
			<div class="il-guest-step-item">
				<div class="il-step-number">3</div>
				<h4 class="il-step-title"><?php esc_html_e( 'Redeem Vouchers', 'inward-loyalty-rewards-hub' ); ?></h4>
				<p class="il-step-desc"><?php esc_html_e( 'Convert your points into instant discount coupons or apply points directly at checkout.', 'inward-loyalty-rewards-hub' ); ?></p>
			</div>
		</div>
	</div>

</div>
