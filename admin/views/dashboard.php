<?php
/**
 * Admin Dashboard View - Modern Enterprise SaaS Look.
 *
 * @package Inward_Loyalty_Rewards_Hub
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.I18n.TextDomainMismatch, WordPress.Security.EscapeOutput.OutputNotEscaped

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You do not have permission to access this page.', 'inward-loyalty-rewards-hub' ) );
}

$stats                   = Inward_Loyalty_Admin_Dashboard::get_stats();
$top_members             = Inward_Loyalty_Admin_Dashboard::get_top_customers( 5 );
$recent_activity         = Inward_Loyalty_Admin_Dashboard::get_recent_activity( 6 );
$currency                = Inward_Loyalty_Settings::get( 'currency_symbol', 'LKR' );
$points_label            = Inward_Loyalty_Settings::get( 'points_label', 'Inward Points' );
$earn_ratio_amount       = floatval( Inward_Loyalty_Settings::get( 'earn_ratio_amount', 100 ) );
$earn_ratio_points       = floatval( Inward_Loyalty_Settings::get( 'earn_ratio_points', 1 ) );
$redemption_ratio_points = floatval( Inward_Loyalty_Settings::get( 'redemption_ratio_points', 1 ) );
$min_points_to_redeem    = intval( Inward_Loyalty_Settings::get( 'min_points_to_redeem', 50 ) );
$enable_tiers            = intval( Inward_Loyalty_Settings::get( 'enable_tiers', 1 ) );

$discount_per_point      = ( $redemption_ratio_points > 0 ) ? ( 1.0 / $redemption_ratio_points ) : 1.0;
$all_tiers               = Inward_Loyalty_Admin_Settings::get_tiers();
$active_tier_names       = array();
foreach ( $all_tiers as $t ) {
	if ( isset( $t->status ) && 'active' === $t->status ) {
		$active_tier_names[] = $t->name;
	}
}
$tier_summary_text       = ! empty( $active_tier_names ) ? implode( ', ', $active_tier_names ) . ' ' . __( 'Multipliers', 'inward-loyalty-rewards-hub' ) : __( 'Bronze, Silver, Gold, Platinum Multipliers', 'inward-loyalty-rewards-hub' );

$total_earned            = max( 1, $stats['total_earned'] );
$total_redeemed          = $stats['total_redeemed'];
$redeem_percentage       = min( 100, round( ( $total_redeemed / $total_earned ) * 100, 1 ) );
?>

<div class="il-dashboard-view">
	
	<!-- Page Header Strip -->
	<div class="il-hero-banner il-dashboard-hero">
		<div class="il-hero-text">
			<h2>
				<span class="dashicons dashicons-dashboard"></span>
				<?php esc_html_e( 'Inward Loyalty Overview', 'inward-loyalty-rewards-hub' ); ?>
			</h2>
			<p>
				<?php esc_html_e( 'Monitor real-time point generation, customer redemption metrics, tier velocities, and automated store rewards across your WooCommerce store.', 'inward-loyalty-rewards-hub' ); ?>
			</p>
		</div>
		<div class="il-hero-actions">
			<button type="button" id="il_btn_sync_db_data" class="il-hero-btn il-hero-btn-secondary">
				<span class="dashicons dashicons-update"></span> <?php esc_html_e( 'Sync WP Database', 'inward-loyalty-rewards-hub' ); ?>
			</button>
		</div>
	</div>

	<!-- Metric KPI Cards Grid -->
	<div class="il-stats-grid">
		
		<!-- Card 1: Total Points Issued -->
		<div class="il-stat-card il-card-primary">
			<div class="il-stat-icon-wrapper">
				<span class="dashicons dashicons-awards"></span>
			</div>
			<div class="il-stat-details">
				<span class="il-stat-label"><?php esc_html_e( 'Total Points Issued', 'inward-loyalty-rewards-hub' ); ?></span>
				<h3 class="il-stat-value"><?php echo esc_html( number_format( $stats['total_earned'] ) ); ?></h3>
				<span class="il-stat-sub text-success">
					<span class="dashicons dashicons-arrow-up-alt2"></span>
					<?php
					/* translators: %s: Custom points branding label */
					printf( esc_html__( 'Lifetime %s', 'inward-loyalty-rewards-hub' ), esc_html( $points_label ) );
					?>
				</span>
			</div>
		</div>

		<!-- Card 2: Total Points Redeemed -->
		<div class="il-stat-card il-card-danger">
			<div class="il-stat-icon-wrapper">
				<span class="dashicons dashicons-cart"></span>
			</div>
			<div class="il-stat-details">
				<span class="il-stat-label"><?php esc_html_e( 'Points Redeemed', 'inward-loyalty-rewards-hub' ); ?></span>
				<h3 class="il-stat-value"><?php echo esc_html( number_format( $stats['total_redeemed'] ) ); ?></h3>
				<span class="il-stat-sub text-danger">
					<span class="dashicons dashicons-tag"></span>
					<?php
					/* translators: %s: Currency symbol */
					printf( esc_html__( '%s Total Savings', 'inward-loyalty-rewards-hub' ), esc_html( $currency ) );
					?>
				</span>
			</div>
		</div>

		<!-- Card 3: Loyalty Members -->
		<div class="il-stat-card il-card-success">
			<div class="il-stat-icon-wrapper">
				<span class="dashicons dashicons-groups"></span>
			</div>
			<div class="il-stat-details">
				<span class="il-stat-label"><?php esc_html_e( 'Loyalty Members', 'inward-loyalty-rewards-hub' ); ?></span>
				<h3 class="il-stat-value"><?php echo esc_html( number_format( $stats['total_members'] ) ); ?></h3>
				<span class="il-stat-sub text-success">
					<span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Enrolled Accounts', 'inward-loyalty-rewards-hub' ); ?>
				</span>
			</div>
		</div>

		<!-- Card 4: Active Outstanding Balance -->
		<div class="il-stat-card il-card-warning">
			<div class="il-stat-icon-wrapper">
				<span class="dashicons dashicons-vault"></span>
			</div>
			<div class="il-stat-details">
				<span class="il-stat-label"><?php esc_html_e( 'Outstanding Balance', 'inward-loyalty-rewards-hub' ); ?></span>
				<h3 class="il-stat-value"><?php echo esc_html( number_format( $stats['total_active_balance'] ) ); ?></h3>
				<span class="il-stat-sub text-warning">
					<span class="dashicons dashicons-clock"></span> <?php esc_html_e( 'Unredeemed Balance', 'inward-loyalty-rewards-hub' ); ?>
				</span>
			</div>
		</div>
	</div>

	<!-- Points Vault Redemption Bar -->
	<div class="il-redemption-vault-bar">
		<div class="il-vault-header">
			<div class="il-vault-info">
				<h4>
					<span class="dashicons dashicons-analytics" style="color: var(--il-primary);"></span>
					<?php esc_html_e( 'Points Redemption Velocity Ratio', 'inward-loyalty-rewards-hub' ); ?>
				</h4>
				<p><?php esc_html_e( 'Proportion of store-issued points successfully redeemed by customers for order discounts.', 'inward-loyalty-rewards-hub' ); ?></p>
			</div>
			<div class="il-vault-metric">
				<strong><?php echo esc_html( $redeem_percentage ); ?>%</strong> 
				<span><?php esc_html_e( 'Redemption Velocity', 'inward-loyalty-rewards-hub' ); ?></span>
			</div>
		</div>
		<div class="il-progress-bar-bg">
			<div class="il-progress-bar-fill" style="width: <?php echo esc_attr( max( 2, $redeem_percentage ) ); ?>%;"></div>
		</div>
	</div>

	<!-- Full Width Prominent Analytics Chart Panel -->
	<div class="il-panel" style="margin-bottom: 24px;">
		<div class="il-panel-header">
			<h3>
				<?php esc_html_e( 'Points Activity Analytics', 'inward-loyalty-rewards-hub' ); ?>
			</h3>
			
			<!-- Interactive Period Filter Dropdown -->
			<div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
				<select id="il_graph_period_select" class="il-filter-select">
					<option value="today"><?php esc_html_e( 'Today (Hourly)', 'inward-loyalty-rewards-hub' ); ?></option>
					<option value="yesterday"><?php esc_html_e( 'Yesterday', 'inward-loyalty-rewards-hub' ); ?></option>
					<option value="7days"><?php esc_html_e( 'Last 7 Days', 'inward-loyalty-rewards-hub' ); ?></option>
					<option value="30days" selected><?php esc_html_e( 'Last 30 Days', 'inward-loyalty-rewards-hub' ); ?></option>
					<option value="1year"><?php esc_html_e( 'Last 12 Months', 'inward-loyalty-rewards-hub' ); ?></option>
					<option value="custom"><?php esc_html_e( 'Custom Range', 'inward-loyalty-rewards-hub' ); ?></option>
				</select>

				<div id="il_custom_date_container" style="display: none; align-items: center; gap: 6px;">
					<input type="date" id="il_graph_start_date" class="il-form-control" style="padding: 6px 10px;" />
					<span style="font-size: 12px; color: var(--il-text-muted); font-weight: 600;"><?php esc_html_e( 'to', 'inward-loyalty-rewards-hub' ); ?></span>
					<input type="date" id="il_graph_end_date" class="il-form-control" style="padding: 6px 10px;" />
					<button type="button" id="il_btn_apply_custom_date" class="il-hero-btn il-hero-btn-primary" style="padding: 6px 12px; font-size: 12px;"><?php esc_html_e( 'Apply', 'inward-loyalty-rewards-hub' ); ?></button>
				</div>
			</div>
		</div>
		<div class="il-panel-body">
			<div style="height: 360px; width: 100%; position: relative;">
				<canvas id="ilPointsActivityChart"></canvas>
			</div>
		</div>
	</div>

	<!-- 2-Column Side-by-Side Row: Top Customer Members & Active Earning Rules -->
	<div class="il-dashboard-grid-layout">
		
		<!-- Left: Top Loyalty Members Panel -->
		<div class="il-panel" style="display: flex; flex-direction: column; height: 100%;">
			<div class="il-panel-header" style="min-height: 60px;">
				<h3>
					<span class="dashicons dashicons-star-filled" style="color: #f59e0b;"></span>
					<?php esc_html_e( 'Top Customer Members', 'inward-loyalty-rewards-hub' ); ?>
				</h3>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=infinity-loyalty-customers' ) ); ?>" class="il-btn-link">
					<?php esc_html_e( 'View All Customers', 'inward-loyalty-rewards-hub' ); ?> &rarr;
				</a>
			</div>
			<div class="il-panel-body p-0" style="flex: 1; display: flex; flex-direction: column;">
				<div class="il-table-responsive">
					<table class="il-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Member', 'inward-loyalty-rewards-hub' ); ?></th>
								<th><?php esc_html_e( 'Current Balance', 'inward-loyalty-rewards-hub' ); ?></th>
								<th><?php esc_html_e( 'Tier Level', 'inward-loyalty-rewards-hub' ); ?></th>
								<th><?php esc_html_e( 'Total Spent', 'inward-loyalty-rewards-hub' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php if ( ! empty( $top_members ) ) : ?>
								<?php foreach ( $top_members as $member ) : ?>
									<?php
									$user = get_userdata( $member->user_id );
									$tier = Inward_Loyalty_Customers::get_tier_by_id( $member->current_tier_id );
									?>
									<tr>
										<td data-label="<?php esc_attr_e( 'Member', 'inward-loyalty-rewards-hub' ); ?>">
											<div class="il-user-cell">
												<div class="il-avatar">
													<?php echo esc_html( strtoupper( substr( $user ? $user->user_login : 'U', 0, 1 ) ) ); ?>
												</div>
												<div style="display: flex; flex-direction: column;">
													<strong style="color: var(--il-text-main); font-weight: 600; font-size: 13px;"><?php echo esc_html( $user ? $user->display_name : 'Customer' ); ?></strong>
													<span style="color: var(--il-text-muted); font-size: 11px;"><?php echo esc_html( $user ? $user->user_email : '' ); ?></span>
												</div>
											</div>
										</td>
										<td data-label="<?php esc_attr_e( 'Current Balance', 'inward-loyalty-rewards-hub' ); ?>">
											<span class="il-badge-balance">
												<?php echo esc_html( number_format( $member->points_balance ) ); ?> Pts
											</span>
										</td>
										<td data-label="<?php esc_attr_e( 'Tier Level', 'inward-loyalty-rewards-hub' ); ?>">
											<?php if ( $tier ) : ?>
												<span class="il-badge" style="background-color: <?php echo esc_attr( $tier->badge_color ); ?>;">
													<?php echo esc_html( $tier->name ); ?>
												</span>
											<?php else : ?>
												<span style="color: var(--il-text-muted); font-size: 12px;"><?php esc_html_e( 'Standard Member', 'inward-loyalty-rewards-hub' ); ?></span>
											<?php endif; ?>
										</td>
										<td data-label="<?php esc_attr_e( 'Total Spent', 'inward-loyalty-rewards-hub' ); ?>">
											<strong style="color: var(--il-text-main); font-weight: 700;">
												<?php echo esc_html( $currency ); ?> <?php echo esc_html( number_format( Inward_Loyalty_Customers::get_total_spend( $member->user_id ), 2 ) ); ?>
											</strong>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php else : ?>
								<tr>
									<td colspan="4" style="text-align: center; padding: 28px; color: var(--il-text-muted);"><?php esc_html_e( 'No customer activity recorded yet.', 'inward-loyalty-rewards-hub' ); ?></td>
								</tr>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>

		<!-- Right: Quick Active Earning Rules Summary Card -->
		<div class="il-panel" style="display: flex; flex-direction: column; height: 100%;">
			<div class="il-panel-header" style="min-height: 60px;">
				<h3>
					<span class="dashicons dashicons-admin-settings" style="color: var(--il-primary);"></span>
					<?php esc_html_e( 'Active Earning Rules', 'inward-loyalty-rewards-hub' ); ?>
				</h3>
			</div>
			<div class="il-panel-body" style="flex: 1; display: flex; flex-direction: column; justify-content: space-between; gap: 10px;">
				
				<div class="il-rule-card">
					<div class="il-rule-icon">
						<span class="dashicons dashicons-cart"></span>
					</div>
					<div class="il-rule-details">
						<span class="il-rule-title"><?php esc_html_e( 'Earning Rate', 'inward-loyalty-rewards-hub' ); ?></span>
						<strong class="il-rule-highlight">
							<?php
							/* translators: 1: Points ratio, 2: Currency symbol, 3: Amount ratio */
							printf( esc_html__( 'Earn %1$s Pts / %2$s %3$s', 'inward-loyalty-rewards-hub' ), esc_html( number_format( $earn_ratio_points ) ), esc_html( $currency ), esc_html( number_format( $earn_ratio_amount ) ) );
							?>
						</strong>
						<span class="il-rule-sub"><?php esc_html_e( 'Product subtotal minus coupons', 'inward-loyalty-rewards-hub' ); ?></span>
					</div>
				</div>

				<div class="il-rule-card">
					<div class="il-rule-icon">
						<span class="dashicons dashicons-money-alt"></span>
					</div>
					<div class="il-rule-details">
						<span class="il-rule-title"><?php esc_html_e( 'Redemption Value', 'inward-loyalty-rewards-hub' ); ?></span>
						<strong class="il-rule-highlight">
							<?php
							/* translators: 1: Currency symbol, 2: Discount amount per point */
							printf( esc_html__( '1 Pt = %1$s %2$s Discount', 'inward-loyalty-rewards-hub' ), esc_html( $currency ), esc_html( number_format( $discount_per_point, 2 ) ) );
							?>
						</strong>
						<span class="il-rule-sub"><?php esc_html_e( 'Instant dynamic coupon at checkout', 'inward-loyalty-rewards-hub' ); ?></span>
					</div>
				</div>

				<div class="il-rule-card">
					<div class="il-rule-icon">
						<span class="dashicons dashicons-lock"></span>
					</div>
					<div class="il-rule-details">
						<span class="il-rule-title"><?php esc_html_e( 'Min Unlock Threshold', 'inward-loyalty-rewards-hub' ); ?></span>
						<strong class="il-rule-highlight">
							<?php
							/* translators: %d: Minimum required points */
							printf( esc_html__( '%d Points Required', 'inward-loyalty-rewards-hub' ), esc_html( $min_points_to_redeem ) );
							?>
						</strong>
						<span class="il-rule-sub"><?php esc_html_e( 'Minimum customer balance to redeem', 'inward-loyalty-rewards-hub' ); ?></span>
					</div>
				</div>

				<div class="il-rule-card">
					<div class="il-rule-icon" style="<?php echo $enable_tiers ? 'background: #f0fdf4; color: #16a34a;' : 'background: #f1f5f9; color: #64748b;'; ?>">
						<span class="dashicons dashicons-awards"></span>
					</div>
					<div class="il-rule-details">
						<span class="il-rule-title"><?php esc_html_e( 'Tier Multipliers', 'inward-loyalty-rewards-hub' ); ?></span>
						<strong class="il-rule-highlight" style="<?php echo $enable_tiers ? 'color: #16a34a;' : 'color: #64748b;'; ?>">
							<?php echo $enable_tiers ? esc_html__( 'Multi-Tier Bonuses Enabled', 'inward-loyalty-rewards-hub' ) : esc_html__( 'Multi-Tier Bonuses Disabled', 'inward-loyalty-rewards-hub' ); ?>
						</strong>
						<span class="il-rule-sub"><?php echo $enable_tiers ? esc_html( $tier_summary_text ) : esc_html__( 'Standard single-tier earning active', 'inward-loyalty-rewards-hub' ); ?></span>
					</div>
				</div>

				<?php
				$custom_rules = isset( $settings['custom_rules'] ) && is_array( $settings['custom_rules'] ) ? $settings['custom_rules'] : array();
				foreach ( $custom_rules as $rule ) :
					if ( isset( $rule['status'] ) && 'active' !== $rule['status'] ) {
						continue;
					}
					?>
					<div class="il-rule-card">
						<div class="il-rule-icon" style="background: #fffbeb; color: #d97706;">
							<span class="dashicons dashicons-tag"></span>
						</div>
						<div class="il-rule-details">
							<span class="il-rule-title"><?php echo esc_html( $rule['title'] ); ?></span>
							<strong class="il-rule-highlight">
								+<?php echo esc_html( intval( $rule['points'] ) ); ?> <?php echo esc_html( $settings['points_label'] ); ?>
							</strong>
							<span class="il-rule-sub"><?php echo esc_html( $rule['desc'] ); ?></span>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

	</div>
</div>


