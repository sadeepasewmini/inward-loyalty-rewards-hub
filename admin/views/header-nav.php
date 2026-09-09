<?php
/**
 * Sticky Admin Header & Navbar Navigation Template.
 *
 * @package Inward_Loyalty_Rewards_Hub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : 'inward-loyalty-rewards-hub';
?>
<div class="il-sticky-header">
	<div class="il-header-container">
		<div class="il-brand">
			<div class="il-brand-logo">
				<span class="dashicons dashicons-awards"></span>
			</div>
			<div class="il-brand-text">
				<h2>Inward Loyalty</h2>
			</div>
		</div>

		<nav class="il-nav-menu">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=inward-loyalty-rewards-hub' ) ); ?>" class="il-nav-item <?php echo ( 'inward-loyalty-rewards-hub' === $page ) ? 'active' : ''; ?>">
				<span class="dashicons dashicons-dashboard"></span> <?php esc_html_e( 'Dashboard', 'inward-loyalty-rewards-hub' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=infinity-loyalty-customers' ) ); ?>" class="il-nav-item <?php echo ( 'infinity-loyalty-customers' === $page ) ? 'active' : ''; ?>">
				<span class="dashicons dashicons-groups"></span> <?php esc_html_e( 'Customer Points', 'inward-loyalty-rewards-hub' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=infinity-loyalty-transactions' ) ); ?>" class="il-nav-item <?php echo ( 'infinity-loyalty-transactions' === $page ) ? 'active' : ''; ?>">
				<span class="dashicons dashicons-list-view"></span> <?php esc_html_e( 'Transactions', 'inward-loyalty-rewards-hub' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=infinity-loyalty-banners' ) ); ?>" class="il-nav-item <?php echo ( 'infinity-loyalty-banners' === $page ) ? 'active' : ''; ?>">
				<span class="dashicons dashicons-megaphone"></span> <?php esc_html_e( 'Promotional Banners', 'inward-loyalty-rewards-hub' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=infinity-loyalty-settings' ) ); ?>" class="il-nav-item <?php echo ( 'infinity-loyalty-settings' === $page ) ? 'active' : ''; ?>">
				<span class="dashicons dashicons-admin-settings"></span> <?php esc_html_e( 'Settings & Tiers', 'inward-loyalty-rewards-hub' ); ?>
			</a>
		</nav>
	</div>
</div>
