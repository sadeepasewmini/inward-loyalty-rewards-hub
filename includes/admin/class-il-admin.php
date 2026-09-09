<?php
/**
 * Admin Controller and Menu Handler.
 *
 * @package    Inward_Loyalty_Rewards_Hub
 * @subpackage Inward_Loyalty_Rewards_Hub/includes/admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Inward_Loyalty_Admin {

	/**
	 * Register Admin Hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Add menu pages in WP Admin sidebar.
	 */
	public function add_admin_menu() {
		$capability = 'manage_woocommerce';

		// Main Top-Level Menu
		add_menu_page(
			__( 'Inward Loyalty', 'inward-loyalty-rewards-hub' ),
			__( 'Inward Loyalty', 'inward-loyalty-rewards-hub' ),
			$capability,
			'inward-loyalty-rewards-hub',
			array( $this, 'render_dashboard_page' ),
			'dashicons-awards',
			56
		);

		add_submenu_page(
			'inward-loyalty-rewards-hub',
			__( 'Dashboard', 'inward-loyalty-rewards-hub' ),
			__( 'Dashboard', 'inward-loyalty-rewards-hub' ),
			$capability,
			'inward-loyalty-rewards-hub',
			array( $this, 'render_dashboard_page' )
		);

		add_submenu_page(
			'inward-loyalty-rewards-hub',
			__( 'Customer Points', 'inward-loyalty-rewards-hub' ),
			__( 'Customer Points', 'inward-loyalty-rewards-hub' ),
			$capability,
			'infinity-loyalty-customers',
			array( $this, 'render_customers_page' )
		);

		add_submenu_page(
			'inward-loyalty-rewards-hub',
			__( 'Transactions Log', 'inward-loyalty-rewards-hub' ),
			__( 'Transactions', 'inward-loyalty-rewards-hub' ),
			$capability,
			'infinity-loyalty-transactions',
			array( $this, 'render_transactions_page' )
		);

		add_submenu_page(
			'inward-loyalty-rewards-hub',
			__( 'Promotional Banners', 'inward-loyalty-rewards-hub' ),
			__( 'Promotional Banners', 'inward-loyalty-rewards-hub' ),
			$capability,
			'infinity-loyalty-banners',
			array( $this, 'render_banners_page' )
		);

		add_submenu_page(
			'inward-loyalty-rewards-hub',
			__( 'Loyalty Settings', 'inward-loyalty-rewards-hub' ),
			__( 'Settings & Tiers', 'inward-loyalty-rewards-hub' ),
			$capability,
			'infinity-loyalty-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Enqueue Admin CSS & JS.
	 *
	 * @param string $hook
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( strpos( $hook, 'inward-loyalty' ) === false && strpos( $hook, 'infinity-loyalty' ) === false && strpos( $hook, 'inlty' ) === false ) {
			return;
		}

		$ver_css = INWARD_LOYALTY_VERSION . '.' . ( file_exists( INWARD_LOYALTY_PATH . 'admin/css/admin.css' ) ? filemtime( INWARD_LOYALTY_PATH . 'admin/css/admin.css' ) : time() );
		$ver_js  = INWARD_LOYALTY_VERSION . '.' . ( file_exists( INWARD_LOYALTY_PATH . 'admin/js/admin.js' ) ? filemtime( INWARD_LOYALTY_PATH . 'admin/js/admin.js' ) : time() );

		// CSS
		wp_enqueue_style(
			'inward-loyalty-admin-css',
			INWARD_LOYALTY_URL . 'admin/css/admin.css',
			array(),
			$ver_css
		);

		// Chart.js local file
		wp_enqueue_script(
			'inward-loyalty-chartjs',
			INWARD_LOYALTY_URL . 'admin/js/chart.min.js',
			array(),
			'4.5.1',
			true
		);

		// JS
		wp_enqueue_script(
			'inward-loyalty-admin-js',
			INWARD_LOYALTY_URL . 'admin/js/admin.js',
			array( 'jquery', 'inward-loyalty-chartjs' ),
			$ver_js,
			true
		);

		$admin_data = array(
			'ajax_url'   => admin_url( 'admin-ajax.php' ),
			'nonce'      => wp_create_nonce( 'inward_loyalty_admin_nonce' ),
			'currency'   => Inward_Loyalty_Settings::get( 'currency_symbol', 'LKR' ),
			'chart_data' => Inward_Loyalty_Admin_Dashboard::get_chart_data(),
		);

		wp_localize_script(
			'inward-loyalty-admin-js',
			'inward_loyalty_admin_obj',
			$admin_data
		);
	}

	/**
	 * Render Sticky Header Layout Wrapper.
	 *
	 * @param string $active_tab
	 * @param string $view_file
	 */
	public function render_admin_view( $active_tab, $view_file ) {
		echo '<div class="il-admin-wrapper">';
		
		// Sticky Admin Header & Navbar Navigation
		include INWARD_LOYALTY_PATH . 'admin/views/header-nav.php';

		echo '<div class="il-admin-body">';
		if ( file_exists( $view_file ) ) {
			include $view_file;
		}
		echo '</div>'; // .il-admin-body
		echo '</div>'; // .il-admin-wrapper
	}

	public function render_dashboard_page() {
		$this->render_admin_view( 'dashboard', INWARD_LOYALTY_PATH . 'admin/views/dashboard.php' );
	}

	public function render_customers_page() {
		$this->render_admin_view( 'customers', INWARD_LOYALTY_PATH . 'admin/views/customers.php' );
	}

	public function render_transactions_page() {
		$this->render_admin_view( 'transactions', INWARD_LOYALTY_PATH . 'admin/views/transactions.php' );
	}

	public function render_banners_page() {
		if ( isset( $_POST['inward_loyalty_banners_form_submitted'] ) && ( current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' ) ) ) {
			check_admin_referer( 'inward_loyalty_save_banners_action', 'inward_loyalty_banners_nonce' );

			$clean_settings = array(
				'enable_product_page_notice' => isset( $_POST['enable_product_page_notice'] ) ? 1 : 0,
				'enable_cart_banners'        => isset( $_POST['enable_cart_banners'] ) ? 1 : 0,
				'enable_checkout_banners'    => isset( $_POST['enable_checkout_banners'] ) ? 1 : 0,
				'enable_thankyou_banner'     => isset( $_POST['enable_thankyou_banner'] ) ? 1 : 0,
				'banner_icon'              => isset( $_POST['banner_icon'] ) ? sanitize_text_field( wp_unslash( $_POST['banner_icon'] ) ) : 'star',
				'banner_custom_svg'        => isset( $_POST['banner_custom_svg'] ) ? wp_kses( wp_unslash( $_POST['banner_custom_svg'] ), array(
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
				) ) : '',
				'banner_bg_color'          => ( isset( $_POST['banner_bg_color'] ) && sanitize_hex_color( wp_unslash( $_POST['banner_bg_color'] ) ) ) ? sanitize_hex_color( wp_unslash( $_POST['banner_bg_color'] ) ) : '#d31a1a',
				'banner_text_color'        => ( isset( $_POST['banner_text_color'] ) && sanitize_hex_color( wp_unslash( $_POST['banner_text_color'] ) ) ) ? sanitize_hex_color( wp_unslash( $_POST['banner_text_color'] ) ) : '#ffffff',
				'banner_border_radius'     => isset( $_POST['banner_border_radius'] ) ? max( 0, min( 50, intval( $_POST['banner_border_radius'] ) ) ) : 6,
				'banner_link_text'         => isset( $_POST['banner_link_text'] ) ? sanitize_text_field( wp_unslash( $_POST['banner_link_text'] ) ) : 'Click Here',
				'cart_earn_notice_text'    => isset( $_POST['cart_earn_notice_text'] ) ? sanitize_text_field( wp_unslash( $_POST['cart_earn_notice_text'] ) ) : 'Complete your purchase now to earn {points} {points_label}!',
				'cart_banner_earn_text'    => isset( $_POST['cart_banner_earn_text'] ) ? sanitize_text_field( wp_unslash( $_POST['cart_banner_earn_text'] ) ) : 'Complete your order and earn {points} points & rewards for a discount on a future purchase',
				'cart_banner_balance_text' => isset( $_POST['cart_banner_balance_text'] ) ? sanitize_text_field( wp_unslash( $_POST['cart_banner_balance_text'] ) ) : 'You have {balance} points earned choose your rewards {link}',
				'thankyou_banner_text'     => isset( $_POST['thankyou_banner_text'] ) ? sanitize_text_field( wp_unslash( $_POST['thankyou_banner_text'] ) ) : 'You have earned {points} points for this order. You have a total of {balance}.',
				'rewards_page_url'         => isset( $_POST['rewards_page_url'] ) ? esc_url_raw( wp_unslash( $_POST['rewards_page_url'] ) ) : '',
			);

			$clean_banner_templates = array();
			if ( isset( $_POST['banner_templates'] ) && is_array( $_POST['banner_templates'] ) ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$raw_templates = wp_unslash( $_POST['banner_templates'] );
				if ( is_array( $raw_templates ) ) {
					$valid_locations = array( 'cart_notice', 'cart_checkout_earn', 'cart_checkout_balance', 'cart', 'checkout', 'thankyou', 'all' );
					foreach ( $raw_templates as $tpl ) {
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
			}
			$clean_settings['banner_templates'] = $clean_banner_templates;

			Inward_Loyalty_Settings::update( $clean_settings );
		}

		$this->render_admin_view( 'banners', INWARD_LOYALTY_PATH . 'admin/views/banners.php' );
	}

	public function render_settings_page() {
		if ( isset( $_POST['inward_loyalty_settings_form_submitted'] ) && ( current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' ) ) ) {
			check_admin_referer( 'inward_loyalty_save_settings_action', 'inward_loyalty_settings_nonce' );

			$clean_settings = array(
				'earn_ratio_amount'        => max( 1, floatval( $_POST['earn_ratio_amount'] ?? 100 ) ),
				'earn_ratio_points'        => max( 1, floatval( $_POST['earn_ratio_points'] ?? 1 ) ),
				'redemption_ratio_points'  => max( 1, floatval( $_POST['redemption_ratio_points'] ?? 1 ) ),
				'min_points_to_redeem'     => max( 0, intval( $_POST['min_points_to_redeem'] ?? 50 ) ),
				'max_points_per_order'     => max( 0, intval( $_POST['max_points_per_order'] ?? 5000 ) ),
				'enable_tiers'             => isset( $_POST['enable_tiers'] ) ? 1 : 0,
				'points_label'             => isset( $_POST['points_label'] ) ? sanitize_text_field( wp_unslash( $_POST['points_label'] ) ) : 'Inward Points',
				'currency_symbol'          => isset( $_POST['currency_symbol'] ) ? sanitize_text_field( wp_unslash( $_POST['currency_symbol'] ) ) : 'LKR',
				'delete_data_on_uninstall' => isset( $_POST['delete_data_on_uninstall'] ) ? 1 : 0,
			);

			Inward_Loyalty_Settings::update( $clean_settings );
		}

		$this->render_admin_view( 'settings', INWARD_LOYALTY_PATH . 'admin/views/settings.php' );
	}
}
