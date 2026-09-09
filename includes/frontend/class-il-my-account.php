<?php
/**
 * WooCommerce My Account Custom Tab Integration.
 *
 * @package Inward_Loyalty_Rewards_Hub
 * @subpackage Inward_Loyalty_Rewards_Hub/includes/frontend
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Inward_Loyalty_My_Account {

	/**
	 * Endpoint keys.
	 */
	const ENDPOINT_LOYALTY = 'loyalty-points';
	const ENDPOINT_REDEEM  = 'redeem-rewards';
	const ENDPOINT_HISTORY = 'loyalty-history';

	/**
	 * Register hooks.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'add_endpoints' ) );
		add_filter( 'query_vars', array( $this, 'add_query_vars' ), 0 );
		add_filter( 'woocommerce_get_query_vars', array( $this, 'add_wc_query_vars' ) );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'add_menu_items' ) );
		add_filter( 'woocommerce_get_endpoint_url', array( $this, 'filter_endpoint_url' ), 10, 4 );

		// Endpoints rendering & titles
		add_action( 'woocommerce_account_' . self::ENDPOINT_LOYALTY . '_endpoint', array( $this, 'render_loyalty_endpoint' ) );
		add_action( 'woocommerce_account_' . self::ENDPOINT_REDEEM . '_endpoint', array( $this, 'render_redeem_endpoint' ) );
		add_action( 'woocommerce_account_' . self::ENDPOINT_HISTORY . '_endpoint', array( $this, 'render_history_endpoint' ) );

		add_filter( 'woocommerce_endpoint_' . self::ENDPOINT_LOYALTY . '_title', array( $this, 'loyalty_endpoint_title' ) );
		add_filter( 'woocommerce_endpoint_' . self::ENDPOINT_REDEEM . '_title', array( $this, 'redeem_endpoint_title' ) );
		add_filter( 'woocommerce_endpoint_' . self::ENDPOINT_HISTORY . '_title', array( $this, 'history_endpoint_title' ) );

		// Query fallback for plain or cached permalinks
		add_action( 'template_redirect', array( $this, 'handle_endpoint_fallback' ), 1 );
	}

	/**
	 * Add rewrite endpoints.
	 */
	public function add_endpoints() {
		add_rewrite_endpoint( self::ENDPOINT_LOYALTY, EP_ROOT | EP_PAGES );
		add_rewrite_endpoint( self::ENDPOINT_REDEEM, EP_ROOT | EP_PAGES );
		add_rewrite_endpoint( self::ENDPOINT_HISTORY, EP_ROOT | EP_PAGES );

		if ( get_option( 'inward_loyalty_flush_rewrite_needed', '1' ) === '1' ) {
			flush_rewrite_rules();
			update_option( 'inward_loyalty_flush_rewrite_needed', '0' );
		}
	}

	/**
	 * Add custom endpoints to WooCommerce query vars.
	 *
	 * @param array $vars
	 * @return array
	 */
	public function add_wc_query_vars( $vars ) {
		$vars[ self::ENDPOINT_LOYALTY ] = self::ENDPOINT_LOYALTY;
		$vars[ self::ENDPOINT_REDEEM ]  = self::ENDPOINT_REDEEM;
		$vars[ self::ENDPOINT_HISTORY ] = self::ENDPOINT_HISTORY;
		return $vars;
	}

	/**
	 * Fallback query var injector for plain URLs or non-flushed rewrites.
	 */
	public function handle_endpoint_fallback() {
		if ( ! is_user_logged_in() && ! is_account_page() ) {
			return;
		}

		global $wp_query;
		if ( ! $wp_query ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only query var fallback for endpoint navigation.
		if ( isset( $_GET[ self::ENDPOINT_LOYALTY ] ) || ( isset( $_GET['tab'] ) && $_GET['tab'] === self::ENDPOINT_LOYALTY ) ) {
			$wp_query->set( self::ENDPOINT_LOYALTY, '1' );
		}
		if ( isset( $_GET[ self::ENDPOINT_REDEEM ] ) || ( isset( $_GET['tab'] ) && $_GET['tab'] === self::ENDPOINT_REDEEM ) ) {
			$wp_query->set( self::ENDPOINT_REDEEM, '1' );
		}
		if ( isset( $_GET[ self::ENDPOINT_HISTORY ] ) || ( isset( $_GET['tab'] ) && $_GET['tab'] === self::ENDPOINT_HISTORY ) ) {
			$wp_query->set( self::ENDPOINT_HISTORY, '1' );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Filter endpoint URL to ensure accurate permalinks across server environments.
	 *
	 * @param string $url
	 * @param string $endpoint
	 * @param string $value
	 * @param string $permalink
	 * @return string
	 */
	public function filter_endpoint_url( $url, $endpoint, $value, $permalink ) {
		if ( in_array( $endpoint, array( self::ENDPOINT_LOYALTY, self::ENDPOINT_REDEEM, self::ENDPOINT_HISTORY ), true ) ) {
			if ( get_option( 'permalink_structure' ) ) {
				$url = trailingslashit( $permalink ) . $endpoint;
				if ( ! empty( $value ) ) {
					$url .= '/' . $value;
				}
				$url = trailingslashit( $url );
			} else {
				$url = add_query_arg( $endpoint, $value ? $value : '1', $permalink );
			}
		}
		return $url;
	}

	/**
	 * Set page titles for endpoints.
	 *
	 * @param string $title
	 * @return string
	 */
	public function loyalty_endpoint_title( $title ) {
		return __( 'Loyalty Points & Rewards', 'inward-loyalty-rewards-hub' );
	}

	/**
	 * Set page title for Redeem Rewards endpoint.
	 *
	 * @param string $title
	 * @return string
	 */
	public function redeem_endpoint_title( $title ) {
		return __( 'Redeem Rewards', 'inward-loyalty-rewards-hub' );
	}

	/**
	 * Set page title for Transaction History endpoint.
	 *
	 * @param string $title
	 * @return string
	 */
	public function history_endpoint_title( $title ) {
		return __( 'Transaction History', 'inward-loyalty-rewards-hub' );
	}

	/**
	 * Add query vars for endpoints.
	 *
	 * @param array $vars
	 * @return array
	 */
	public function add_query_vars( $vars ) {
		$vars[] = self::ENDPOINT_LOYALTY;
		$vars[] = self::ENDPOINT_REDEEM;
		$vars[] = self::ENDPOINT_HISTORY;
		return $vars;
	}

	/**
	 * Insert single unified Loyalty Points & Rewards tab into WooCommerce My Account menu.
	 *
	 * @param array $items
	 * @return array
	 */
	public function add_menu_items( $items ) {
		$new_items = array();

		foreach ( $items as $key => $value ) {
			$new_items[ $key ] = $value;

			// Insert single tab after orders tab
			if ( 'orders' === $key ) {
				$new_items[ self::ENDPOINT_LOYALTY ] = __( 'Loyalty Points & Rewards', 'inward-loyalty-rewards-hub' );
			}
		}

		if ( ! isset( $new_items[ self::ENDPOINT_LOYALTY ] ) ) {
			$new_items[ self::ENDPOINT_LOYALTY ] = __( 'Loyalty Points & Rewards', 'inward-loyalty-rewards-hub' );
		}

		return $new_items;
	}

	/**
	 * Render content of the Loyalty Dashboard My Account tab.
	 */
	public function render_loyalty_endpoint() {
		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			if ( file_exists( INWARD_LOYALTY_PATH . 'public/views/guest-loyalty-landing.php' ) ) {
				include INWARD_LOYALTY_PATH . 'public/views/guest-loyalty-landing.php';
			}
			return;
		}

		echo '<div class="il-my-account-hub">';
		
		// Render sub-navigation tab bar
		$this->render_sub_navigation( self::ENDPOINT_LOYALTY );

		// Points Balance & Tier Badges
		include INWARD_LOYALTY_PATH . 'public/views/points-balance.php';

		echo '</div>'; // .il-my-account-hub
	}

	/**
	 * Render content of the standalone Redeem Rewards My Account tab.
	 */
	public function render_redeem_endpoint() {
		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			if ( file_exists( INWARD_LOYALTY_PATH . 'public/views/guest-loyalty-landing.php' ) ) {
				include INWARD_LOYALTY_PATH . 'public/views/guest-loyalty-landing.php';
			}
			return;
		}

		echo '<div class="il-my-account-hub">';

		// Render sub-navigation tab bar
		$this->render_sub_navigation( self::ENDPOINT_REDEEM );

		// Redeem Points Catalog & Voucher Converter
		include INWARD_LOYALTY_PATH . 'public/views/redeem-points.php';

		echo '</div>'; // .il-my-account-hub
	}

	/**
	 * Render content of the standalone Transaction History My Account tab.
	 */
	public function render_history_endpoint() {
		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			if ( file_exists( INWARD_LOYALTY_PATH . 'public/views/guest-loyalty-landing.php' ) ) {
				include INWARD_LOYALTY_PATH . 'public/views/guest-loyalty-landing.php';
			}
			return;
		}

		echo '<div class="il-my-account-hub">';

		// Render sub-navigation tab bar
		$this->render_sub_navigation( self::ENDPOINT_HISTORY );

		// Render dedicated standalone Transaction History view
		include INWARD_LOYALTY_PATH . 'public/views/points-history.php';

		echo '</div>'; // .il-my-account-hub
	}

	/**
	 * Render Sub-Navigation bar between Loyalty Dashboard, Redeem Rewards, & Transaction History.
	 *
	 * @param string $active_endpoint
	 */
	private function render_sub_navigation( $active_endpoint ) {
		$loyalty_url = wc_get_account_endpoint_url( self::ENDPOINT_LOYALTY );
		$redeem_url  = wc_get_account_endpoint_url( self::ENDPOINT_REDEEM );
		$history_url = wc_get_account_endpoint_url( self::ENDPOINT_HISTORY );
		?>
		<div class="il-sub-nav-tabs">
			<a href="<?php echo esc_url( $loyalty_url ); ?>" class="il-sub-tab-btn <?php echo ( self::ENDPOINT_LOYALTY === $active_endpoint ) ? 'active' : ''; ?>">
				<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle;"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
				<?php esc_html_e( 'Loyalty Dashboard', 'inward-loyalty-rewards-hub' ); ?>
			</a>
			<a href="<?php echo esc_url( $redeem_url ); ?>" class="il-sub-tab-btn <?php echo ( self::ENDPOINT_REDEEM === $active_endpoint ) ? 'active' : ''; ?>">
				<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle;"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>
				<?php esc_html_e( 'Redeem Rewards', 'inward-loyalty-rewards-hub' ); ?>
			</a>
			<a href="<?php echo esc_url( $history_url ); ?>" class="il-sub-tab-btn <?php echo ( self::ENDPOINT_HISTORY === $active_endpoint ) ? 'active' : ''; ?>">
				<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle;"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
				<?php esc_html_e( 'Transaction History', 'inward-loyalty-rewards-hub' ); ?>
			</a>
		</div>
		<?php
	}
}

if ( ! class_exists( 'Infinity_Loyalty_My_Account' ) ) {
	class_alias( 'Inward_Loyalty_My_Account', 'Infinity_Loyalty_My_Account' );
}
if ( ! class_exists( 'Inward_Loyalty_My_Account' ) ) {
	class_alias( 'Inward_Loyalty_My_Account', 'Inward_Loyalty_My_Account' );
}


