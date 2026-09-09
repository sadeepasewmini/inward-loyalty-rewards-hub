<?php
/**
 * Frontend Controller & Shortcodes Handler.
 *
 * @package    Inward_Loyalty_Rewards_Hub
 * @subpackage Inward_Loyalty_Rewards_Hub/includes/frontend
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Inward_Loyalty_Frontend {

	/**
	 * Register frontend hooks & shortcodes.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		
		// Single product earn points display
		add_action( 'woocommerce_single_product_summary', array( $this, 'display_product_earn_points_notice' ), 25 );

		// Standard shortcodes
		add_shortcode( 'inward_loyalty_points_balance', array( $this, 'shortcode_points_balance' ) );
		add_shortcode( 'inward_loyalty_points_history', array( $this, 'shortcode_points_history' ) );
		add_shortcode( 'inward_loyalty_redeem_catalog', array( $this, 'shortcode_redeem_catalog' ) );
		add_shortcode( 'inward_loyalty_page', array( $this, 'shortcode_loyalty_page' ) );
		add_shortcode( 'inward_loyalty_dashboard', array( $this, 'shortcode_loyalty_page' ) );
		add_shortcode( 'infinity_loyalty_points_balance', array( $this, 'shortcode_points_balance' ) );
		add_shortcode( 'infinity_loyalty_points_history', array( $this, 'shortcode_points_history' ) );
		add_shortcode( 'infinity_loyalty_redeem_catalog', array( $this, 'shortcode_redeem_catalog' ) );
		add_shortcode( 'infinity_loyalty_page', array( $this, 'shortcode_loyalty_page' ) );
	}

	/**
	 * Enqueue Frontend Scripts & Styles.
	 */
	public function enqueue_frontend_assets() {
		$ver_css = INWARD_LOYALTY_VERSION . '.' . ( file_exists( INWARD_LOYALTY_PATH . 'public/css/frontend.css' ) ? filemtime( INWARD_LOYALTY_PATH . 'public/css/frontend.css' ) : time() );
		$ver_js  = INWARD_LOYALTY_VERSION . '.' . ( file_exists( INWARD_LOYALTY_PATH . 'public/js/frontend.js' ) ? filemtime( INWARD_LOYALTY_PATH . 'public/js/frontend.js' ) : time() );

		wp_enqueue_style(
			'inward-loyalty-frontend-css',
			INWARD_LOYALTY_URL . 'public/css/frontend.css',
			array(),
			$ver_css
		);

		wp_enqueue_script(
			'inward-loyalty-frontend-js',
			INWARD_LOYALTY_URL . 'public/js/frontend.js',
			array( 'jquery' ),
			$ver_js,
			true
		);

		$frontend_data = array(
			'ajax_url'         => admin_url( 'admin-ajax.php' ),
			'nonce'            => wp_create_nonce( 'inward_loyalty_nonce' ),
			'currency'         => Inward_Loyalty_Settings::get( 'currency_symbol', 'LKR' ),
			'redemption_ratio' => floatval( Inward_Loyalty_Settings::get( 'redemption_ratio_points', 1 ) ),
		);

		wp_localize_script(
			'inward-loyalty-frontend-js',
			'inward_loyalty_frontend_obj',
			$frontend_data
		);
	}

	/**
	 * Shortcode: Points Balance widget
	 */
	public function shortcode_points_balance() {
		if ( ! is_user_logged_in() ) {
			return '<div class="il-guest-notice">' . esc_html__( 'Please log in to view your loyalty points balance.', 'inward-loyalty-rewards-hub' ) . '</div>';
		}

		ob_start();
		include INWARD_LOYALTY_PATH . 'public/views/points-balance.php';
		return ob_get_clean();
	}

	/**
	 * Shortcode: Points Transaction History table
	 */
	public function shortcode_points_history() {
		if ( ! is_user_logged_in() ) {
			return '<div class="il-guest-notice">' . esc_html__( 'Please log in to view your points history.', 'inward-loyalty-rewards-hub' ) . '</div>';
		}

		ob_start();
		include INWARD_LOYALTY_PATH . 'public/views/points-history.php';
		return ob_get_clean();
	}

	/**
	 * Shortcode: Redeem Rewards Catalog
	 */
	public function shortcode_redeem_catalog() {
		if ( ! is_user_logged_in() ) {
			return '<div class="il-guest-notice">' . esc_html__( 'Please log in to view and redeem rewards.', 'inward-loyalty-rewards-hub' ) . '</div>';
		}

		ob_start();
		include INWARD_LOYALTY_PATH . 'public/views/redeem-points.php';
		return ob_get_clean();
	}

	/**
	 * Shortcode: Complete Customer Loyalty Dashboard Page
	 */
	public function shortcode_loyalty_page() {
		if ( ! is_user_logged_in() ) {
			ob_start();
			include INWARD_LOYALTY_PATH . 'public/views/guest-loyalty-landing.php';
			return ob_get_clean();
		}

		$user_id         = get_current_user_id();
		$points_balance  = Inward_Loyalty_Customers::get_balance( $user_id );
		$lifetime_points = Inward_Loyalty_Customers::get_lifetime_points( $user_id );
		$currency        = Inward_Loyalty_Settings::get( 'currency_symbol', 'LKR' );
		$points_label    = Inward_Loyalty_Settings::get( 'points_label', 'Inward Points' );
		$tier_info       = Inward_Loyalty_Customers::get_next_tier_info( $user_id );
		$tier            = $tier_info['current_tier'];
		$next_tier       = $tier_info['next_tier'];
		$progress_pct    = $tier_info['progress_pct'];
		$needed_spend    = $tier_info['needed_spend'];

		ob_start();
		?>
		<div class="il-portal-wrapper">
			<div class="il-portal-nav il-frontend-tabs">
				<button type="button" class="il-sub-tab-btn active" data-tab="overview" data-target="overview">
					<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
					<?php esc_html_e( 'Loyalty Dashboard', 'inward-loyalty-rewards-hub' ); ?>
				</button>
				<button type="button" class="il-sub-tab-btn" data-tab="redeem" data-target="redeem">
					<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>
					<?php esc_html_e( 'Redeem Rewards', 'inward-loyalty-rewards-hub' ); ?>
				</button>
				<button type="button" class="il-sub-tab-btn" data-tab="history" data-target="history">
					<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
					<?php esc_html_e( 'Transaction History', 'inward-loyalty-rewards-hub' ); ?>
				</button>
			</div>

			<div id="il_tab_overview" class="il-portal-tab il-fe-tab-content active">
				<?php include INWARD_LOYALTY_PATH . 'public/views/points-balance.php'; ?>
			</div>

			<div id="il_tab_redeem" class="il-portal-tab il-fe-tab-content" style="display: none;">
				<?php include INWARD_LOYALTY_PATH . 'public/views/redeem-points.php'; ?>
			</div>

			<div id="il_tab_history" class="il-portal-tab il-fe-tab-content" style="display: none;">
				<?php include INWARD_LOYALTY_PATH . 'public/views/points-history.php'; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Display points that will be earned on Single Product Page.
	 */
	public function display_product_earn_points_notice() {
		if ( intval( Inward_Loyalty_Settings::get( 'enable_product_page_notice', 1 ) ) !== 1 ) {
			return;
		}

		global $product;
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return;
		}

		$user_id       = get_current_user_id();
		$points_earned = Inward_Loyalty_Points::calculate_points_for_product( $product, $user_id );
		$points_label  = Inward_Loyalty_Settings::get( 'points_label', 'Inward Points' );
		$icon_key      = Inward_Loyalty_Settings::get( 'banner_icon', 'star' );
		$icon_svg      = Inward_Loyalty_Checkout::get_banner_icon_svg( $icon_key );

		if ( $points_earned <= 0 ) {
			return;
		}

		?>
		<div class="il-product-earn-notice-wrap" style="margin: 16px 0;">
			<div class="il-product-earn-notice" style="padding: 10px 16px; background: var(--il-fe-primary-light, #eff6ff); border: 1px solid var(--il-fe-primary-border, #bfdbfe); border-radius: 9999px; display: inline-flex; align-items: center; gap: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
				<?php if ( ! empty( $icon_svg ) ) : ?>
					<div class="il-notice-icon" style="color: var(--il-fe-primary, #3b82f6); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
						<?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				<?php endif; ?>
				<div class="il-notice-text" style="font-size: 13.5px; color: var(--il-fe-text, #1e293b); font-weight: 500;">
					<?php
					/* translators: 1: Points earned number, 2: Points label */
					printf( esc_html__( 'Earn %1$s %2$s with this purchase!', 'inward-loyalty-rewards-hub' ), '<strong style="color: #10b981; font-weight: 700;">' . esc_html( number_format( $points_earned ) ) . '</strong>', esc_html( $points_label ) );
					?>
				</div>
			</div>
		</div>
		<?php
	}
}
