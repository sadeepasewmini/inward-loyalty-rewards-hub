<?php
/**
 * Admin Transactions Audit Log View - Modern Enterprise SaaS Look.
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
$page_num    = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
$type_filter = '';

// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( ! empty( $_GET['type'] ) ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$type_filter = sanitize_text_field( wp_unslash( $_GET['type'] ) );
}

$data         = Inward_Loyalty_Admin_Transactions::get_transactions( $page_num, 20, $type_filter );
$transactions = $data['items'];
$total        = $data['total'];
$pages        = ceil( $total / 20 );
?>

<div class="il-transactions-view">
	<!-- Page Header Strip -->
	<div class="il-hero-banner il-transactions-hero">
		<div class="il-hero-text">
			<h2>
				<span class="dashicons dashicons-list-view"></span>
				<?php esc_html_e( 'Points Audit Trail & Logs', 'inward-loyalty-rewards-hub' ); ?>
			</h2>
			<p><?php esc_html_e( 'Comprehensive ledger of all earned, redeemed, and admin-adjusted points transactions.', 'inward-loyalty-rewards-hub' ); ?></p>
		</div>
	</div>

	<!-- Filter Bar -->
	<div class="il-filter-bar">
		<form method="get" class="il-type-filter-form" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
			<input type="hidden" name="page" value="infinity-loyalty-transactions" />
			<?php wp_nonce_field( 'inward_loyalty_transactions_filter', '_wpnonce', false ); ?>
			<select name="type" class="il-filter-select">
				<option value=""><?php esc_html_e( 'All Transaction Types', 'inward-loyalty-rewards-hub' ); ?></option>
				<option value="earn" <?php selected( 'earn', $type_filter ); ?>><?php esc_html_e( 'Points Earned (Orders)', 'inward-loyalty-rewards-hub' ); ?></option>
				<option value="redeem" <?php selected( 'redeem', $type_filter ); ?>><?php esc_html_e( 'Points Redeemed (Checkout/Vouchers)', 'inward-loyalty-rewards-hub' ); ?></option>
				<option value="admin_add" <?php selected( 'admin_add', $type_filter ); ?>><?php esc_html_e( 'Admin Credit Adjustments', 'inward-loyalty-rewards-hub' ); ?></option>
				<option value="admin_subtract" <?php selected( 'admin_subtract', $type_filter ); ?>><?php esc_html_e( 'Admin Debit Adjustments', 'inward-loyalty-rewards-hub' ); ?></option>
			</select>
			<button type="submit" class="il-hero-btn il-hero-btn-primary" style="padding: 8px 16px;"><?php esc_html_e( 'Filter Logs', 'inward-loyalty-rewards-hub' ); ?></button>
		</form>

		<span class="il-total-count-badge" style="background: var(--il-bg-subtle); color: var(--il-text-muted); padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; border: 1px solid var(--il-border);">
			<?php
			/* translators: %d: Total number of log items */
			printf( esc_html__( 'Total Log Entries: %d', 'inward-loyalty-rewards-hub' ), intval( $total ) );
			?>
		</span>
	</div>

	<!-- Main Log Table Panel -->
	<div class="il-panel">
		<div class="il-panel-body p-0">
			<div class="il-table-responsive">
				<table class="il-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Date & Time', 'inward-loyalty-rewards-hub' ); ?></th>
							<th><?php esc_html_e( 'Customer', 'inward-loyalty-rewards-hub' ); ?></th>
							<th><?php esc_html_e( 'Order ID', 'inward-loyalty-rewards-hub' ); ?></th>
							<th><?php esc_html_e( 'Type', 'inward-loyalty-rewards-hub' ); ?></th>
							<th><?php esc_html_e( 'Points Delta', 'inward-loyalty-rewards-hub' ); ?></th>
							<th><?php esc_html_e( 'Description / Note', 'inward-loyalty-rewards-hub' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( ! empty( $transactions ) ) : ?>
							<?php foreach ( $transactions as $tx ) : ?>
								<?php $is_positive = $tx->points > 0; ?>
								<tr>
									<td data-label="<?php esc_attr_e( 'Date & Time', 'inward-loyalty-rewards-hub' ); ?>" style="white-space: nowrap;">
										<strong style="font-size: 13px; font-weight: 600; color: var(--il-text-main); display: block;"><?php echo esc_html( Inward_Loyalty_Customers::format_datetime( $tx->created_at, 'date' ) ); ?></strong>
										<span style="font-size: 11px; color: var(--il-text-muted);">
											<?php echo esc_html( Inward_Loyalty_Customers::format_datetime( $tx->created_at, 'time' ) ); ?>
										</span>
									</td>
									<td data-label="<?php esc_attr_e( 'Customer', 'inward-loyalty-rewards-hub' ); ?>">
										<strong style="color: var(--il-text-main); display: block; font-size: 13px; font-weight: 600;"><?php echo esc_html( $tx->display_name ? $tx->display_name : $tx->user_login ); ?></strong>
										<span style="font-size: 11px; color: var(--il-text-muted);"><?php echo esc_html( $tx->user_email ); ?></span>
									</td>
									<td data-label="<?php esc_attr_e( 'Order ID', 'inward-loyalty-rewards-hub' ); ?>">
										<?php if ( $tx->order_id > 0 ) : ?>
											<a href="<?php echo esc_url( admin_url( 'post.php?post=' . $tx->order_id . '&action=edit' ) ); ?>" class="il-btn-link" style="font-weight: 600;">
												#<?php echo esc_html( $tx->order_id ); ?>
											</a>
										<?php else : ?>
											<span style="color: var(--il-text-muted);">-</span>
										<?php endif; ?>
									</td>
									<td data-label="<?php esc_attr_e( 'Type', 'inward-loyalty-rewards-hub' ); ?>">
										<?php
										switch ( $tx->type ) {
											case 'earn':
												echo '<span class="il-type-badge il-badge-success">' . esc_html__( 'Earn', 'inward-loyalty-rewards-hub' ) . '</span>';
												break;
											case 'redeem':
												echo '<span class="il-type-badge il-badge-danger">' . esc_html__( 'Redeem', 'inward-loyalty-rewards-hub' ) . '</span>';
												break;
											case 'admin_add':
												echo '<span class="il-type-badge il-badge-primary">' . esc_html__( 'Admin Credit', 'inward-loyalty-rewards-hub' ) . '</span>';
												break;
											case 'admin_subtract':
												echo '<span class="il-type-badge il-badge-warning">' . esc_html__( 'Admin Debit', 'inward-loyalty-rewards-hub' ) . '</span>';
												break;
											default:
												echo '<span class="il-type-badge">' . esc_html( strtoupper( $tx->type ) ) . '</span>';
												break;
										}
										?>
									</td>
									<td data-label="<?php esc_attr_e( 'Points Delta', 'inward-loyalty-rewards-hub' ); ?>">
										<span class="il-points-pill <?php echo $is_positive ? 'positive' : 'negative'; ?>">
											<?php echo $is_positive ? '+' : ''; ?><?php echo esc_html( number_format( $tx->points ) ); ?> Pts
										</span>
									</td>
									<td data-label="<?php esc_attr_e( 'Description', 'inward-loyalty-rewards-hub' ); ?>" style="color: var(--il-text-body); font-size: 13px; max-width: 320px; line-height: 1.4;">
										<?php echo esc_html( $tx->description ); ?>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php else : ?>
							<tr>
								<td colspan="6" style="padding: 40px; text-align: center; color: var(--il-text-muted);">
									<span class="dashicons dashicons-info" style="font-size: 32px; width: 32px; height: 32px; margin: 0 auto 8px auto; display: block; color: #cbd5e1;"></span>
									<?php esc_html_e( 'No transaction log entries found matching criteria.', 'inward-loyalty-rewards-hub' ); ?>
								</td>
							</tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>

	<!-- Pagination Bar -->
	<?php if ( $pages > 1 ) : 
		$pagination_pages = Inward_Loyalty_Points::get_pagination_pages( $page_num, $pages );
	?>
		<div class="il-pagination" style="display: flex; gap: 6px; justify-content: center; align-items: center; margin-top: 20px; flex-wrap: wrap;">
			<?php if ( $page_num > 1 ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=infinity-loyalty-transactions&paged=' . ( $page_num - 1 ) . '&type=' . urlencode( $type_filter ) ) ); ?>" class="il-page-link" style="padding: 6px 12px; border-radius: 6px; background: #ffffff; color: var(--il-text-body) !important; font-weight: 600; font-size: 13px; text-decoration: none; border: 1px solid var(--il-border);">
					&larr; <?php esc_html_e( 'Prev', 'inward-loyalty-rewards-hub' ); ?>
				</a>
			<?php endif; ?>
			<?php foreach ( $pagination_pages as $p ) : ?>
				<?php if ( '...' === $p ) : ?>
					<span style="color: var(--il-text-muted); font-weight: 700; padding: 0 4px;">&hellip;</span>
				<?php else : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=infinity-loyalty-transactions&paged=' . $p . '&type=' . urlencode( $type_filter ) ) ); ?>" class="il-page-link <?php echo ( (int) $p === (int) $page_num ) ? 'active' : ''; ?>" style="padding: 6px 12px; border-radius: 6px; background: <?php echo ( (int) $p === (int) $page_num ) ? 'var(--il-primary)' : '#ffffff'; ?>; color: <?php echo ( (int) $p === (int) $page_num ) ? '#ffffff' : 'var(--il-text-body)'; ?> !important; font-weight: 600; font-size: 13px; text-decoration: none; border: 1px solid var(--il-border);">
						<?php echo esc_html( $p ); ?>
					</a>
				<?php endif; ?>
			<?php endforeach; ?>
			<?php if ( $page_num < $pages ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=infinity-loyalty-transactions&paged=' . ( $page_num + 1 ) . '&type=' . urlencode( $type_filter ) ) ); ?>" class="il-page-link" style="padding: 6px 12px; border-radius: 6px; background: #ffffff; color: var(--il-text-body) !important; font-weight: 600; font-size: 13px; text-decoration: none; border: 1px solid var(--il-border);">
					<?php esc_html_e( 'Next', 'inward-loyalty-rewards-hub' ); ?> &rarr;
				</a>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>


