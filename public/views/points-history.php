<?php
/**
 * Public Recent Activity & Transaction History View - Simple & Professional Clean UI.
 *
 * @package Inward_Loyalty_Rewards_Hub
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.I18n.TextDomainMismatch, WordPress.Security.EscapeOutput.OutputNotEscaped

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$user_id     = get_current_user_id();
$per_page    = 10;
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination parameter.
$current_pg  = isset( $_GET['history_paged'] ) ? max( 1, intval( $_GET['history_paged'] ) ) : 1;
$total_count = Inward_Loyalty_Points::get_customer_logs_count( $user_id );
$total_pages = max( 1, (int) ceil( $total_count / $per_page ) );
$offset      = ( $current_pg - 1 ) * $per_page;

$logs = Inward_Loyalty_Points::get_customer_logs( $user_id, $per_page, $offset );

// Lifetime totals calculation
$all_logs           = Inward_Loyalty_Points::get_customer_logs( $user_id, 1000, 0 );
$total_earned_sum   = 0;
$total_redeemed_sum = 0;
foreach ( $all_logs as $l ) {
	if ( $l->points > 0 ) {
		$total_earned_sum += $l->points;
	} else {
		$total_redeemed_sum += abs( $l->points );
	}
}
$points_balance = Inward_Loyalty_Customers::get_balance( $user_id );
$points_label   = Inward_Loyalty_Settings::get( 'points_label', 'Inward Points' );
?>

<div class="il-public-history-container">

	<!-- 1. Header & Summary Stats -->
	<div class="il-card il-history-card">
		<div class="il-card-header">
			<div class="il-card-title-wrap">
				<h3 class="il-card-title"><?php esc_html_e( 'Points Activity & Transaction Ledger', 'inward-loyalty-rewards-hub' ); ?></h3>
				<p class="il-card-desc"><?php esc_html_e( 'A complete log of points earned on orders, promotional credits, and redeemed discounts.', 'inward-loyalty-rewards-hub' ); ?></p>
			</div>
			<span class="il-badge-count" id="il_history_count">
				<?php echo esc_html( (string) intval( $total_count ) ); ?> <?php esc_html_e( 'Records', 'inward-loyalty-rewards-hub' ); ?>
			</span>
		</div>

		<!-- 3-Pillar Summary Stats -->
		<div class="il-summary-stats-bar">
			<div class="il-sum-stat">
				<span class="il-sum-label"><?php esc_html_e( 'Total Earned', 'inward-loyalty-rewards-hub' ); ?></span>
				<strong class="il-sum-val il-text-green">+<?php echo number_format( $total_earned_sum ); ?> <span class="il-sum-unit">Pts</span></strong>
			</div>
			<div class="il-sum-stat">
				<span class="il-sum-label"><?php esc_html_e( 'Total Redeemed', 'inward-loyalty-rewards-hub' ); ?></span>
				<strong class="il-sum-val il-text-amber">-<?php echo number_format( $total_redeemed_sum ); ?> <span class="il-sum-unit">Pts</span></strong>
			</div>
			<div class="il-sum-stat">
				<span class="il-sum-label"><?php esc_html_e( 'Available Balance', 'inward-loyalty-rewards-hub' ); ?></span>
				<strong class="il-sum-val il-text-indigo"><?php echo number_format( $points_balance ); ?> <span class="il-sum-unit">Pts</span></strong>
			</div>
		</div>
	</div>

	<!-- 2. Filters & Search Bar -->
	<div class="il-card il-filters-card">
		<div class="il-filters-grid">
			<!-- Activity Type -->
			<div class="il-filter-item">
				<label for="il_filter_type" class="il-filter-label"><?php esc_html_e( 'Activity Type', 'inward-loyalty-rewards-hub' ); ?></label>
				<select id="il_filter_type" class="il-select">
					<option value="all"><?php esc_html_e( 'All Activity Types', 'inward-loyalty-rewards-hub' ); ?></option>
					<option value="earn"><?php esc_html_e( 'Points Earned on Orders', 'inward-loyalty-rewards-hub' ); ?></option>
					<option value="redeem"><?php esc_html_e( 'Vouchers Redeemed', 'inward-loyalty-rewards-hub' ); ?></option>
					<option value="bonus"><?php esc_html_e( 'Bonus & Adjustments', 'inward-loyalty-rewards-hub' ); ?></option>
				</select>
			</div>

			<!-- Date Range -->
			<div class="il-filter-item">
				<label for="il_filter_date" class="il-filter-label"><?php esc_html_e( 'Time Range', 'inward-loyalty-rewards-hub' ); ?></label>
				<select id="il_filter_date" class="il-select">
					<option value="all"><?php esc_html_e( 'All Time', 'inward-loyalty-rewards-hub' ); ?></option>
					<option value="7days"><?php esc_html_e( 'Last 7 Days', 'inward-loyalty-rewards-hub' ); ?></option>
					<option value="30days"><?php esc_html_e( 'Last 30 Days', 'inward-loyalty-rewards-hub' ); ?></option>
					<option value="90days"><?php esc_html_e( 'Last 90 Days', 'inward-loyalty-rewards-hub' ); ?></option>
					<option value="year"><?php esc_html_e( 'This Year', 'inward-loyalty-rewards-hub' ); ?></option>
				</select>
			</div>

			<!-- Order By -->
			<div class="il-filter-item">
				<label for="il_filter_order" class="il-filter-label"><?php esc_html_e( 'Sort Order', 'inward-loyalty-rewards-hub' ); ?></label>
				<select id="il_filter_order" class="il-select">
					<option value="created_at_desc"><?php esc_html_e( 'Newest First', 'inward-loyalty-rewards-hub' ); ?></option>
					<option value="created_at_asc"><?php esc_html_e( 'Oldest First', 'inward-loyalty-rewards-hub' ); ?></option>
					<option value="points_desc"><?php esc_html_e( 'Highest Points', 'inward-loyalty-rewards-hub' ); ?></option>
					<option value="points_asc"><?php esc_html_e( 'Lowest Points', 'inward-loyalty-rewards-hub' ); ?></option>
				</select>
			</div>

			<!-- Search -->
			<div class="il-filter-item il-search-item">
				<label for="il_filter_search" class="il-filter-label"><?php esc_html_e( 'Search Transactions', 'inward-loyalty-rewards-hub' ); ?></label>
				<input type="text" id="il_filter_search" class="il-input-text" placeholder="<?php esc_attr_e( 'Search description, order #...', 'inward-loyalty-rewards-hub' ); ?>">
			</div>
		</div>
	</div>

	<!-- 3. Transaction Activity Ledger Table -->
	<div class="il-card il-table-card">
		<div class="il-table-responsive">
			<table class="il-activity-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Date & Time', 'inward-loyalty-rewards-hub' ); ?></th>
						<th><?php esc_html_e( 'Type', 'inward-loyalty-rewards-hub' ); ?></th>
						<th><?php esc_html_e( 'Details & Description', 'inward-loyalty-rewards-hub' ); ?></th>
						<th style="text-align: right;"><?php esc_html_e( 'Points Delta', 'inward-loyalty-rewards-hub' ); ?></th>
					</tr>
				</thead>
				<tbody id="il_history_tbody">
					<?php if ( ! empty( $logs ) ) : ?>
						<?php foreach ( $logs as $log ) : 
							$is_positive    = ( $log->points > 0 );
							$formatted_pts  = ( $is_positive ? '+' : '' ) . number_format( $log->points ) . ' Pts';
							$date_formatted = Inward_Loyalty_Customers::format_datetime( $log->created_at, 'date' );
							$time_formatted = Inward_Loyalty_Customers::format_datetime( $log->created_at, 'time' );
							
							$type_label  = __( 'Activity', 'inward-loyalty-rewards-hub' );
							$badge_class = 'il-badge-info';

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
									$badge_class = 'il-badge-info';
									break;
								case 'admin_subtract':
									$type_label  = __( 'Adjustment', 'inward-loyalty-rewards-hub' );
									$badge_class = 'il-badge-danger';
									break;
							}
						?>
							<tr data-type="<?php echo esc_attr( $log->type ); ?>" data-pts="<?php echo esc_attr( $log->points ); ?>" data-date="<?php echo esc_attr( $log->created_at ); ?>">
								<!-- Date & Time -->
								<td data-label="<?php esc_attr_e( 'Date & Time', 'inward-loyalty-rewards-hub' ); ?>" class="il-col-date">
									<strong class="il-date-str"><?php echo esc_html( $date_formatted ); ?></strong>
									<span class="il-time-str"><?php echo esc_html( $time_formatted ); ?></span>
								</td>

								<!-- Activity Type Badge -->
								<td data-label="<?php esc_attr_e( 'Type', 'inward-loyalty-rewards-hub' ); ?>" class="il-col-type">
									<span class="il-type-badge <?php echo esc_attr( $badge_class ); ?>">
										<?php echo esc_html( $type_label ); ?>
									</span>
								</td>

								<!-- Description & Order Link -->
								<td data-label="<?php esc_attr_e( 'Details', 'inward-loyalty-rewards-hub' ); ?>" class="il-col-desc">
									<div class="il-desc-main"><?php echo esc_html( $log->description ); ?></div>
									<?php if ( ! empty( $log->order_id ) && function_exists( 'wc_get_order' ) ) : 
										$order = wc_get_order( $log->order_id );
										if ( $order ) : ?>
											<div class="il-order-wrap">
												<a href="<?php echo esc_url( $order->get_view_order_url() ); ?>" class="il-order-btn-link" target="_blank">
													<?php echo esc_html__( 'Order', 'inward-loyalty-rewards-hub' ); ?> #<?php echo esc_html( $log->order_id ); ?> &rarr;
												</a>
											</div>
										<?php endif;
									endif; ?>
								</td>

								<!-- Points Delta Pill -->
								<td data-label="<?php esc_attr_e( 'Points Delta', 'inward-loyalty-rewards-hub' ); ?>" class="il-col-pts" style="text-align: right;">
									<span class="il-pts-pill <?php echo $is_positive ? 'il-pill-green' : 'il-pill-red'; ?>">
										<?php echo esc_html( $formatted_pts ); ?>
									</span>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php else : ?>
						<tr>
							<td colspan="4" class="il-empty-msg">
								<div class="il-empty-state">
									<h4 class="il-empty-title"><?php esc_html_e( 'No Transactions Found', 'inward-loyalty-rewards-hub' ); ?></h4>
									<p class="il-empty-desc"><?php esc_html_e( 'When you earn or redeem points, your transaction ledger will display here.', 'inward-loyalty-rewards-hub' ); ?></p>
								</div>
							</td>
						</tr>
					<?php endif; ?>
				</tbody>
			</table>
		</div>

		<!-- Pagination Controls Container -->
		<div id="il_history_pagination">
			<?php echo Inward_Loyalty_Points::render_pagination_html( $current_pg, $total_pages ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	</div>

</div>
