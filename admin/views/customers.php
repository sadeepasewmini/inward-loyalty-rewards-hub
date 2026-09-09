<?php
/**
 * Admin Customer Points View - Modern Enterprise SaaS Look.
 *
 * @package Inward_Loyalty_Rewards_Hub
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.I18n.TextDomainMismatch
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
// phpcs:disable WordPress.Security.NonceVerification.Recommended

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You do not have permission to access this page.', 'inward-loyalty-rewards-hub' ) );
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$page_num = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
$search   = '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( ! empty( $_GET['s'] ) ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$search = sanitize_text_field( wp_unslash( $_GET['s'] ) );
}

$currency  = Inward_Loyalty_Settings::get( 'currency_symbol', 'LKR' );
$data      = Inward_Loyalty_Admin_Customers::get_customers( $page_num, 20, $search );
$customers = $data['items'];
$total     = $data['total'];
$pages     = ceil( $total / 20 );
?>

<div class="il-customers-view">
	<!-- Page Header Strip -->
	<div class="il-hero-banner il-customers-hero">
		<div class="il-hero-text">
			<h2>
				<span class="dashicons dashicons-groups"></span>
				<?php esc_html_e( 'Customer Loyalty Directory', 'inward-loyalty-rewards-hub' ); ?>
			</h2>
			<p><?php esc_html_e( 'Search, inspect, and adjust customer loyalty balances, lifetime earnings, and membership tier levels.', 'inward-loyalty-rewards-hub' ); ?></p>
		</div>
		<div class="il-hero-actions">
			<button type="button" id="il_btn_sync_db_data" class="il-hero-btn il-hero-btn-secondary">
				<span class="dashicons dashicons-update"></span> <?php esc_html_e( 'Sync WP Database', 'inward-loyalty-rewards-hub' ); ?>
			</button>
		</div>
	</div>

	<!-- Filter & Action Controls Bar -->
	<div class="il-filter-bar">
		<form method="get" class="il-search-form" style="display: flex; gap: 8px; align-items: center; flex: 1; min-width: 280px; max-width: 480px;">
			<input type="hidden" name="page" value="infinity-loyalty-customers" />
			<?php wp_nonce_field( 'inward_loyalty_customers_search', '_wpnonce', false ); ?>
			<div style="position: relative; width: 100%;">
				<input type="text" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search by customer name, username, or email...', 'inward-loyalty-rewards-hub' ); ?>" class="il-search-input" style="width: 100%; padding-left: 36px;" />
				<span class="dashicons dashicons-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: var(--il-text-muted); font-size: 16px; width: 16px; height: 16px; line-height: 16px;"></span>
			</div>
			<button type="submit" class="il-hero-btn il-hero-btn-primary" style="padding: 8px 16px;"><?php esc_html_e( 'Search', 'inward-loyalty-rewards-hub' ); ?></button>
		</form>

		<div class="il-bar-actions" style="display: flex; align-items: center; gap: 10px;">
			<span class="il-total-count-badge" style="background: var(--il-bg-subtle); color: var(--il-text-muted); padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; border: 1px solid var(--il-border);">
				<?php
				/* translators: %d: Total number of customer records */
				printf( esc_html__( 'Total Members: %d', 'inward-loyalty-rewards-hub' ), intval( $total ) );
				?>
			</span>
		</div>
	</div>

	<!-- Main Customer Table Panel -->
	<div class="il-panel">
		<div class="il-panel-body p-0">
			<div class="il-table-responsive">
				<table class="il-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Customer', 'inward-loyalty-rewards-hub' ); ?></th>
							<th><?php esc_html_e( 'Email Address', 'inward-loyalty-rewards-hub' ); ?></th>
							<th><?php esc_html_e( 'Current Balance', 'inward-loyalty-rewards-hub' ); ?></th>
							<th><?php esc_html_e( 'Lifetime Points', 'inward-loyalty-rewards-hub' ); ?></th>
							<th><?php esc_html_e( 'Tier Level', 'inward-loyalty-rewards-hub' ); ?></th>
							<th><?php esc_html_e( 'Total Spent', 'inward-loyalty-rewards-hub' ); ?></th>
							<th style="text-align: center;"><?php esc_html_e( 'Actions', 'inward-loyalty-rewards-hub' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( ! empty( $customers ) ) : ?>
							<?php foreach ( $customers as $customer ) : ?>
								<?php 
								$tier        = Inward_Loyalty_Customers::get_tier_by_id( $customer->current_tier_id ); 
								$total_spend = Inward_Loyalty_Customers::get_total_spend( $customer->user_id );
								?>
								<tr>
									<td data-label="<?php esc_attr_e( 'Customer', 'inward-loyalty-rewards-hub' ); ?>">
										<div class="il-user-cell">
											<div class="il-avatar">
												<?php echo esc_html( strtoupper( substr( $customer->user_login ? $customer->user_login : 'U', 0, 1 ) ) ); ?>
											</div>
											<div>
												<strong style="color: var(--il-text-main); display: block; font-size: 13px; font-weight: 600;"><?php echo esc_html( $customer->display_name ? $customer->display_name : $customer->user_login ); ?></strong>
												<span style="font-size: 11px; color: var(--il-text-muted);">
													<?php
													/* translators: %d: User ID */
													printf( esc_html__( 'User ID: #%d', 'inward-loyalty-rewards-hub' ), intval( $customer->user_id ) );
													?>
												</span>
											</div>
										</div>
									</td>
									<td data-label="<?php esc_attr_e( 'Email', 'inward-loyalty-rewards-hub' ); ?>" style="color: var(--il-text-muted); font-size: 13px;"><?php echo esc_html( $customer->user_email ); ?></td>
									<td data-label="<?php esc_attr_e( 'Current Balance', 'inward-loyalty-rewards-hub' ); ?>">
										<span class="il-badge-balance">
											<?php echo esc_html( number_format( $customer->points_balance ) ); ?> Pts
										</span>
									</td>
									<td data-label="<?php esc_attr_e( 'Lifetime Points', 'inward-loyalty-rewards-hub' ); ?>" style="color: var(--il-text-body); font-weight: 600; font-size: 13px;"><?php echo esc_html( number_format( $customer->lifetime_points ) ); ?> Pts</td>
									<td data-label="<?php esc_attr_e( 'Tier Level', 'inward-loyalty-rewards-hub' ); ?>">
										<?php if ( $tier ) : ?>
											<span class="il-badge" style="background-color: <?php echo esc_attr( $tier->badge_color ); ?>;">
												<?php echo esc_html( $tier->name ); ?>
											</span>
										<?php else : ?>
											<span style="color: var(--il-text-muted); font-size: 12px;">-</span>
										<?php endif; ?>
									</td>
									<td data-label="<?php esc_attr_e( 'Total Spent', 'inward-loyalty-rewards-hub' ); ?>">
										<strong style="color: var(--il-text-main); font-size: 13px; font-weight: 700;">
											<?php echo esc_html( $currency ); ?> <?php echo esc_html( number_format( $total_spend, 2 ) ); ?>
										</strong>
									</td>
									<td data-label="<?php esc_attr_e( 'Actions', 'inward-loyalty-rewards-hub' ); ?>" style="text-align: center;">
										<div style="display: inline-flex; gap: 6px; align-items: center; width: 100%; justify-content: flex-end;">
											<button type="button" class="il-btn-adjust il-hero-btn il-hero-btn-secondary" 
												data-user-id="<?php echo esc_attr( $customer->user_id ); ?>" 
												data-user-name="<?php echo esc_attr( $customer->display_name ? $customer->display_name : $customer->user_login ); ?>" 
												data-balance="<?php echo esc_attr( $customer->points_balance ); ?>"
												title="<?php esc_attr_e( 'Adjust Wallet Points', 'inward-loyalty-rewards-hub' ); ?>"
												style="padding: 5px 10px; font-size: 12px;">
												<span class="dashicons dashicons-edit" style="font-size: 13px; width: 13px; height: 13px; line-height: 13px;"></span> <?php esc_html_e( 'Adjust Points', 'inward-loyalty-rewards-hub' ); ?>
											</button>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php else : ?>
							<tr>
								<td colspan="7" style="padding: 40px; text-align: center; color: var(--il-text-muted);">
									<span class="dashicons dashicons-info" style="font-size: 32px; width: 32px; height: 32px; margin: 0 auto 8px auto; display: block; color: #cbd5e1;"></span>
									<?php esc_html_e( 'No loyalty customer records found.', 'inward-loyalty-rewards-hub' ); ?>
								</td>
							</tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>

	<!-- Pagination -->
	<?php if ( $pages > 1 ) : 
		$pagination_pages = Inward_Loyalty_Points::get_pagination_pages( $page_num, $pages );
	?>
		<div class="il-pagination" style="display: flex; gap: 6px; justify-content: center; align-items: center; margin-top: 20px; flex-wrap: wrap;">
			<?php if ( $page_num > 1 ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=infinity-loyalty-customers&paged=' . ( $page_num - 1 ) . '&s=' . urlencode( $search ) ) ); ?>" class="il-page-link" style="padding: 6px 12px; border-radius: 6px; background: #ffffff; color: var(--il-text-body) !important; font-weight: 600; font-size: 13px; text-decoration: none; border: 1px solid var(--il-border);">
					&larr; <?php esc_html_e( 'Prev', 'inward-loyalty-rewards-hub' ); ?>
				</a>
			<?php endif; ?>
			<?php foreach ( $pagination_pages as $p ) : ?>
				<?php if ( '...' === $p ) : ?>
					<span style="color: var(--il-text-muted); font-weight: 700; padding: 0 4px;">&hellip;</span>
				<?php else : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=infinity-loyalty-customers&paged=' . $p . '&s=' . urlencode( $search ) ) ); ?>" class="il-page-link <?php echo ( (int) $p === (int) $page_num ) ? 'active' : ''; ?>" style="padding: 6px 12px; border-radius: 6px; background: <?php echo ( (int) $p === (int) $page_num ) ? 'var(--il-primary)' : '#ffffff'; ?>; color: <?php echo ( (int) $p === (int) $page_num ) ? '#ffffff' : 'var(--il-text-body)'; ?> !important; font-weight: 600; font-size: 13px; text-decoration: none; border: 1px solid var(--il-border);">
						<?php echo esc_html( $p ); ?>
					</a>
				<?php endif; ?>
			<?php endforeach; ?>
			<?php if ( $page_num < $pages ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=infinity-loyalty-customers&paged=' . ( $page_num + 1 ) . '&s=' . urlencode( $search ) ) ); ?>" class="il-page-link" style="padding: 6px 12px; border-radius: 6px; background: #ffffff; color: var(--il-text-body) !important; font-weight: 600; font-size: 13px; text-decoration: none; border: 1px solid var(--il-border);">
					<?php esc_html_e( 'Next', 'inward-loyalty-rewards-hub' ); ?> &rarr;
				</a>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>

<!-- 1. Wallet Points Adjustment Modal -->
<div id="il_adjust_modal" class="il-modal-overlay" style="display:none;">
	<div class="il-modal">
		<div class="il-modal-header">
			<h3>
				<span class="dashicons dashicons-edit" style="color: var(--il-primary);"></span>
				<?php esc_html_e( 'Adjust Customer Points', 'inward-loyalty-rewards-hub' ); ?>
			</h3>
			<button type="button" id="il_modal_close" class="il-modal-close">&times;</button>
		</div>

		<form id="il_adjust_points_form">
			<div class="il-modal-body">
				<input type="hidden" id="modal_user_id" name="user_id" value="" />

				<div style="background: var(--il-bg-subtle); padding: 12px 16px; border-radius: 8px; border: 1px solid var(--il-border); margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center;">
					<div>
						<span style="font-size: 11px; font-weight: 600; color: var(--il-text-muted); text-transform: uppercase; display: block;"><?php esc_html_e( 'Customer', 'inward-loyalty-rewards-hub' ); ?></span>
						<strong id="modal_user_name" style="font-size: 13px; color: var(--il-text-main);">-</strong>
					</div>
					<div style="text-align: right;">
						<span style="font-size: 11px; font-weight: 600; color: var(--il-text-muted); text-transform: uppercase; display: block;"><?php esc_html_e( 'Current Balance', 'inward-loyalty-rewards-hub' ); ?></span>
						<strong id="modal_user_balance" style="font-size: 14px; color: var(--il-primary);">0</strong> <span style="font-size: 12px; color: var(--il-text-muted);">Pts</span>
					</div>
				</div>

				<div class="il-form-group">
					<label for="modal_action_type"><?php esc_html_e( 'Adjustment Action *', 'inward-loyalty-rewards-hub' ); ?></label>
					<select id="modal_action_type" name="action_type" class="il-form-control" style="width: 100%;">
						<option value="admin_add"><?php esc_html_e( 'Credit Points (Add to Balance)', 'inward-loyalty-rewards-hub' ); ?></option>
						<option value="admin_subtract"><?php esc_html_e( 'Debit Points (Subtract from Balance)', 'inward-loyalty-rewards-hub' ); ?></option>
					</select>
				</div>

				<div class="il-form-group">
					<label for="modal_points"><?php esc_html_e( 'Points Amount *', 'inward-loyalty-rewards-hub' ); ?></label>
					<input type="number" id="modal_points" name="points" min="1" step="1" required placeholder="e.g. 500" class="il-form-control" style="width: 100%;" />
				</div>

				<div class="il-form-group" style="margin-bottom: 0;">
					<label for="modal_reason"><?php esc_html_e( 'Adjustment Audit Reason', 'inward-loyalty-rewards-hub' ); ?></label>
					<textarea id="modal_reason" name="reason" rows="2" placeholder="<?php esc_attr_e( 'Reason for points adjustment...', 'inward-loyalty-rewards-hub' ); ?>" class="il-form-control" style="width: 100%; resize: vertical;"></textarea>
				</div>
			</div>

			<div class="il-modal-footer">
				<span id="modal_msg" style="font-size: 13px; font-weight: 600; margin-right: auto;"></span>
				<button type="button" id="il_modal_cancel" class="il-hero-btn il-hero-btn-secondary"><?php esc_html_e( 'Cancel', 'inward-loyalty-rewards-hub' ); ?></button>
				<button type="submit" class="il-hero-btn il-hero-btn-primary"><?php esc_html_e( 'Save Changes', 'inward-loyalty-rewards-hub' ); ?></button>
			</div>
		</form>
	</div>
</div>




