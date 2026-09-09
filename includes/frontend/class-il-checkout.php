<?php
/**
 * WooCommerce Checkout, Cart & Order Received Loyalty Banners Integration.
 *
 * @package Inward_Loyalty_Rewards_Hub
 * @subpackage Inward_Loyalty_Rewards_Hub/includes/frontend
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Inward_Loyalty_Checkout {

	/**
	 * Track if thankyou banner was already rendered to avoid duplicate outputs.
	 *
	 * @var bool
	 */
	private static $thankyou_rendered = false;

	/**
	 * Register hooks for checkout, cart & order received (thank you) pages.
	 */
	public function __construct() {
		// Cart page banners
		add_action( 'woocommerce_before_cart', array( $this, 'display_cart_loyalty_banners' ), 10 );

		// Checkout page banners & redemption widget
		add_action( 'woocommerce_before_checkout_form', array( $this, 'display_checkout_loyalty_banners' ), 5 );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'display_checkout_redemption_widget' ), 10 );

		// Order received (Thank You) page banner
		add_action( 'woocommerce_before_thankyou', array( $this, 'display_thankyou_loyalty_banner' ), 5, 1 );
		add_action( 'woocommerce_thankyou', array( $this, 'display_thankyou_loyalty_banner' ), 5, 1 );
	}

	/**
	 * Return the selected banner SVG icon based on configuration.
	 *
	 * @param string|null $icon_key
	 * @return string
	 */
	public static function get_banner_icon_svg( $icon_key = null ) {
		if ( empty( $icon_key ) ) {
			$icon_key = Inward_Loyalty_Settings::get( 'banner_icon', 'star' );
		}

		switch ( $icon_key ) {
			case 'star-filled':
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="currentColor" stroke="none" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>';

			case 'coins':
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="8" r="6"></circle><path d="M18.09 10.37A6 6 0 1 1 10.34 18"></path><path d="M7 6h1v4"></path><path d="M16.7 13.8A4.5 4.5 0 0 0 13.5 13"></path></svg>';

			case 'diamond':
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12l4 6-10 12L2 9z"></path><path d="M11 3 8 9l4 12 4-12-3-6"></path><path d="M2 9h20"></path></svg>';

			case 'crown':
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"></path></svg>';

			case 'fire':
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"></path></svg>';

			case 'zap':
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>';

			case 'bag':
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>';

			case 'cart':
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>';

			case 'rocket':
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"></path><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"></path><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"></path><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"></path></svg>';

			case 'badge':
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76z"></path><path d="m9 12 2 2 4-4"></path></svg>';

			case 'percent':
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="5" x2="5" y2="19"></line><circle cx="6.5" cy="6.5" r="2.5"></circle><circle cx="17.5" cy="17.5" r="2.5"></circle></svg>';

			case 'thumbs-up':
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 10v12"></path><path d="M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h3"></path></svg>';

			case 'gift':
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 12 20 22 4 22 4 12"></polyline><rect x="2" y="7" width="20" height="5"></rect><line x1="12" y1="22" x2="12" y2="7"></line><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"></path><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"></path></svg>';

			case 'trophy':
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path><path d="M4 22h16"></path><path d="M10 14.66V17c0 .55-.45 1-1 1H8c-.55 0-1 .45-1 1v1c0 .55.45 1 1 1h8c.55 0 1-.45 1-1v-1c0-.55-.45-1-1-1h-1c-.55 0-1-.45-1-1v-2.34"></path><path d="M18 4H6v7a6 6 0 0 0 12 0V4z"></path></svg>';

			case 'medal':
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="6"></circle><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"></path></svg>';

			case 'tag':
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>';

			case 'sparkle':
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"></path></svg>';

			case 'heart':
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>';

			case 'check-circle':
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>';

			case 'custom':
				$custom_svg = Inward_Loyalty_Settings::get( 'banner_custom_svg', '' );
				if ( ! empty( $custom_svg ) ) {
					return $custom_svg;
				}
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>';

			case 'none':
				return '';

			case 'star':
			default:
				return '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>';
		}
	}

	/**
	 * Backwards compatible star SVG icon helper.
	 *
	 * @return string
	 */
	public static function get_star_icon_svg() {
		return self::get_banner_icon_svg();
	}

	/**
	 * Get the customer's rewards / loyalty redemption URL.
	 *
	 * @return string
	 */
	public static function get_rewards_url() {
		$custom_url = Inward_Loyalty_Settings::get( 'rewards_page_url', '' );
		if ( ! empty( $custom_url ) ) {
			return esc_url( $custom_url );
		}

		if ( function_exists( 'wc_get_account_endpoint_url' ) ) {
			$redeem_url = wc_get_account_endpoint_url( 'redeem-rewards' );
			if ( ! empty( $redeem_url ) ) {
				return $redeem_url;
			}
			$loyalty_url = wc_get_account_endpoint_url( 'loyalty-points' );
			if ( ! empty( $loyalty_url ) ) {
				return $loyalty_url;
			}
		}

		if ( function_exists( 'wc_get_page_permalink' ) ) {
			return wc_get_page_permalink( 'myaccount' );
		}

		return '#';
	}

	/**
	 * Helper to format template text with variables.
	 *
	 * @param string $template
	 * @param array  $replacements
	 * @return string
	 */
	public static function format_banner_template( $template, $replacements = array() ) {
		foreach ( $replacements as $key => $value ) {
			$template = str_replace( '{' . $key . '}', $value, $template );
		}
		return $template;
	}

	/**
	 * Render active custom banner templates for a specific location.
	 *
	 * @param string $location 'cart' | 'checkout' | 'thankyou'
	 * @param array  $vars Replacement variables array
	 * @param string $icon_svg SVG markup for banner icon
	 */
	public static function render_custom_banner_templates( $location, $vars = array(), $icon_svg = '' ) {
		$custom_templates = Inward_Loyalty_Settings::get( 'custom_banner_templates', array() );
		if ( empty( $custom_templates ) || ! is_array( $custom_templates ) ) {
			return;
		}

		foreach ( $custom_templates as $tpl ) {
			if ( empty( $tpl['enabled'] ) || empty( $tpl['text'] ) ) {
				continue;
			}

			$tpl_location = $tpl['location'] ?? 'cart';
			if ( 'all' !== $tpl_location && $tpl_location !== $location ) {
				continue;
			}

			$formatted_text = self::format_banner_template( $tpl['text'], $vars );
			?>
			<div class="il-loyalty-banner il-loyalty-banner-red il-custom-banner-item" style="margin-top: 8px;">
				<div class="il-banner-icon-col">
					<?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="il-banner-text-col">
					<?php echo wp_kses_post( $formatted_text ); ?>
				</div>
			</div>
			<?php
		}
	}

	/**
	 * Display loyalty points promotional notices and banners on Cart page.
	 */
	public function display_cart_loyalty_banners() {
		if ( ! Inward_Loyalty_Settings::get( 'enable_cart_banners', 1 ) ) {
			return;
		}

		if ( null === WC()->cart ) {
			return;
		}

		$user_id          = get_current_user_id();
		$potential_points = Inward_Loyalty_Points::calculate_points_for_cart( WC()->cart, $user_id );
		$user_balance     = $user_id ? Inward_Loyalty_Customers::get_balance( $user_id ) : 0;
		$points_label     = Inward_Loyalty_Settings::get( 'points_label', 'Inward Points' );
		$rewards_url      = self::get_rewards_url();
		$bg_color         = Inward_Loyalty_Settings::get( 'banner_bg_color', '#d31a1a' );
		$text_color       = Inward_Loyalty_Settings::get( 'banner_text_color', '#ffffff' );
		$border_radius    = intval( Inward_Loyalty_Settings::get( 'banner_border_radius', 6 ) );
		$link_text        = Inward_Loyalty_Settings::get( 'banner_link_text', 'Click Here' );
		$icon_key         = Inward_Loyalty_Settings::get( 'banner_icon', 'star' );
		$icon_svg         = self::get_banner_icon_svg( $icon_key );

		$link_html = '<a href="' . esc_url( $rewards_url ) . '" class="il-banner-link">' . esc_html( $link_text ) . '</a>';

		$templates = Inward_Loyalty_Settings::get_banner_templates();
		if ( empty( $templates ) || ! is_array( $templates ) ) {
			return;
		}

		$rendered_any = false;
		ob_start();
		?>
		<div class="il-cart-banners-wrap" style="--il-banner-bg: <?php echo esc_attr( $bg_color ); ?>; --il-banner-color: <?php echo esc_attr( $text_color ); ?>; --il-banner-radius: <?php echo esc_attr( $border_radius ); ?>px;">
			<?php
			foreach ( $templates as $tpl ) {
				if ( empty( $tpl['enabled'] ) || empty( $tpl['text'] ) ) {
					continue;
				}
				$loc = $tpl['location'] ?? 'cart_checkout_earn';

				// 1. Cart Top Notice
				if ( 'cart_notice' === $loc ) {
					if ( $potential_points > 0 ) {
						$formatted_notice = self::format_banner_template(
							$tpl['text'],
							array(
								'points'       => '<strong class="il-highlight-points">' . number_format( $potential_points ) . '</strong>',
								'points_label' => '<strong class="il-highlight-points-label">' . esc_html( $points_label ) . '</strong>',
							)
						);
						?>
						<div class="il-earn-notice-check">
							<span class="il-notice-icon-badge"><svg class="il-check-anim-svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></span>
							<span class="il-notice-text-content"><?php echo wp_kses_post( $formatted_notice ); ?></span>
						</div>
						<?php
						$rendered_any = true;
					}
				} elseif ( 'cart_checkout_earn' === $loc || 'cart' === $loc ) {
					if ( $potential_points > 0 ) {
						$formatted_earn = self::format_banner_template(
							$tpl['text'],
							array(
								'points'       => number_format( $potential_points ),
								'points_label' => esc_html( $points_label ),
								'balance'      => number_format( $user_balance ),
								'link'         => $link_html,
							)
						);
						?>
						<div class="il-loyalty-banner il-loyalty-banner-red">
							<div class="il-banner-icon-col"><?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
							<div class="il-banner-text-col"><?php echo wp_kses_post( $formatted_earn ); ?></div>
						</div>
						<?php
						$rendered_any = true;
					}
				} elseif ( 'cart_checkout_balance' === $loc ) {
					if ( $user_id > 0 && $user_balance > 0 ) {
						$formatted_bal = self::format_banner_template(
							$tpl['text'],
							array(
								'balance'    => number_format( $user_balance ),
								'link'       => $link_html,
								'link_open'  => '<a href="' . esc_url( $rewards_url ) . '" class="il-banner-link">',
								'link_close' => '</a>',
							)
						);
						?>
						<div class="il-loyalty-banner il-loyalty-banner-red">
							<div class="il-banner-icon-col"><?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
							<div class="il-banner-text-col"><?php echo wp_kses_post( $formatted_bal ); ?></div>
						</div>
						<?php
						$rendered_any = true;
					}
				} elseif ( 'all' === $loc ) {
					$formatted_all = self::format_banner_template(
						$tpl['text'],
						array(
							'points'       => number_format( $potential_points ),
							'points_label' => esc_html( $points_label ),
							'balance'      => number_format( $user_balance ),
							'link'         => $link_html,
						)
					);
					?>
					<div class="il-loyalty-banner il-loyalty-banner-red">
						<div class="il-banner-icon-col"><?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
						<div class="il-banner-text-col"><?php echo wp_kses_post( $formatted_all ); ?></div>
					</div>
					<?php
					$rendered_any = true;
				}
			}
			?>
		</div>
		<?php
		$output = ob_get_clean();
		if ( $rendered_any ) {
			echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Display loyalty points notices on Checkout page.
	 */
	public function display_checkout_loyalty_banners() {
		if ( ! Inward_Loyalty_Settings::get( 'enable_checkout_banners', 1 ) ) {
			return;
		}

		if ( null === WC()->cart ) {
			return;
		}

		$user_id          = get_current_user_id();
		$potential_points = Inward_Loyalty_Points::calculate_points_for_cart( WC()->cart, $user_id );
		$user_balance     = $user_id ? Inward_Loyalty_Customers::get_balance( $user_id ) : 0;
		$points_label     = Inward_Loyalty_Settings::get( 'points_label', 'Inward Points' );
		$rewards_url      = self::get_rewards_url();
		$bg_color         = Inward_Loyalty_Settings::get( 'banner_bg_color', '#d31a1a' );
		$text_color       = Inward_Loyalty_Settings::get( 'banner_text_color', '#ffffff' );
		$border_radius    = intval( Inward_Loyalty_Settings::get( 'banner_border_radius', 6 ) );
		$link_text        = Inward_Loyalty_Settings::get( 'banner_link_text', 'Click Here' );
		$icon_key         = Inward_Loyalty_Settings::get( 'banner_icon', 'star' );
		$icon_svg         = self::get_banner_icon_svg( $icon_key );

		$link_html = '<a href="' . esc_url( $rewards_url ) . '" class="il-banner-link">' . esc_html( $link_text ) . '</a>';

		$templates = Inward_Loyalty_Settings::get_banner_templates();
		if ( empty( $templates ) || ! is_array( $templates ) ) {
			return;
		}

		$rendered_any = false;
		ob_start();
		?>
		<div class="il-checkout-banners-wrap" style="--il-banner-bg: <?php echo esc_attr( $bg_color ); ?>; --il-banner-color: <?php echo esc_attr( $text_color ); ?>; --il-banner-radius: <?php echo esc_attr( $border_radius ); ?>px;">
			<?php
			foreach ( $templates as $tpl ) {
				if ( empty( $tpl['enabled'] ) || empty( $tpl['text'] ) ) {
					continue;
				}
				$loc = $tpl['location'] ?? 'cart_checkout_earn';

				if ( 'cart_checkout_earn' === $loc || 'checkout' === $loc ) {
					if ( $potential_points > 0 ) {
						$formatted_earn = self::format_banner_template(
							$tpl['text'],
							array(
								'points'       => number_format( $potential_points ),
								'points_label' => esc_html( $points_label ),
								'balance'      => number_format( $user_balance ),
								'link'         => $link_html,
							)
						);
						?>
						<div class="il-loyalty-banner il-loyalty-banner-red">
							<div class="il-banner-icon-col"><?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
							<div class="il-banner-text-col"><?php echo wp_kses_post( $formatted_earn ); ?></div>
						</div>
						<?php
						$rendered_any = true;
					}
				} elseif ( 'cart_checkout_balance' === $loc ) {
					if ( $user_id > 0 && $user_balance > 0 ) {
						$formatted_bal = self::format_banner_template(
							$tpl['text'],
							array(
								'balance'    => number_format( $user_balance ),
								'link'       => $link_html,
								'link_open'  => '<a href="' . esc_url( $rewards_url ) . '" class="il-banner-link">',
								'link_close' => '</a>',
							)
						);
						?>
						<div class="il-loyalty-banner il-loyalty-banner-red">
							<div class="il-banner-icon-col"><?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
							<div class="il-banner-text-col"><?php echo wp_kses_post( $formatted_bal ); ?></div>
						</div>
						<?php
						$rendered_any = true;
					}
				} elseif ( 'all' === $loc ) {
					$formatted_all = self::format_banner_template(
						$tpl['text'],
						array(
							'points'       => number_format( $potential_points ),
							'points_label' => esc_html( $points_label ),
							'balance'      => number_format( $user_balance ),
							'link'         => $link_html,
						)
					);
					?>
					<div class="il-loyalty-banner il-loyalty-banner-red">
						<div class="il-banner-icon-col"><?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
						<div class="il-banner-text-col"><?php echo wp_kses_post( $formatted_all ); ?></div>
					</div>
					<?php
					$rendered_any = true;
				}
			}
			?>
		</div>
		<?php
		$output = ob_get_clean();
		if ( $rendered_any ) {
			echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Display loyalty points banner on Order Received / Thank You page.
	 *
	 * @param int $order_id
	 */
	public function display_thankyou_loyalty_banner( $order_id ) {
		if ( self::$thankyou_rendered ) {
			return;
		}

		if ( ! Inward_Loyalty_Settings::get( 'enable_thankyou_banner', 1 ) ) {
			return;
		}

		if ( empty( $order_id ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$user_id = $order->get_user_id();
		if ( ! $user_id ) {
			$billing_email = $order->get_billing_email();
			if ( ! empty( $billing_email ) ) {
				$user = get_user_by( 'email', $billing_email );
				if ( $user && isset( $user->ID ) ) {
					$user_id = $user->ID;
				}
			}
		}

		// Calculate points earned for this order
		$points_earned = intval(
			$order->get_meta( '_Inward_Loyalty_Points_awarded_amount' ) ?: (
				$order->get_meta( '_Inward_Loyalty_Points_awarded_amount' ) ?: (
					$order->get_meta( '_il_points_awarded_amount' ) ?: Inward_Loyalty_Points::calculate_points_for_order( $order, $user_id )
				)
			)
		);

		if ( $points_earned <= 0 ) {
			return;
		}

		// Calculate current total points balance for customer
		$total_balance = ( $user_id > 0 ) ? Inward_Loyalty_Customers::get_balance( $user_id ) : $points_earned;
		$points_label  = Inward_Loyalty_Settings::get( 'points_label', 'Inward Points' );
		$bg_color      = Inward_Loyalty_Settings::get( 'banner_bg_color', '#d31a1a' );
		$text_color    = Inward_Loyalty_Settings::get( 'banner_text_color', '#ffffff' );
		$border_radius = intval( Inward_Loyalty_Settings::get( 'banner_border_radius', 6 ) );
		$icon_key      = Inward_Loyalty_Settings::get( 'banner_icon', 'star' );
		$icon_svg      = self::get_banner_icon_svg( $icon_key );

		$templates = Inward_Loyalty_Settings::get_banner_templates();
		if ( empty( $templates ) || ! is_array( $templates ) ) {
			return;
		}

		self::$thankyou_rendered = true;
		$rendered_any = false;
		ob_start();
		?>
		<div class="il-thankyou-banner-wrap" style="--il-banner-bg: <?php echo esc_attr( $bg_color ); ?>; --il-banner-color: <?php echo esc_attr( $text_color ); ?>; --il-banner-radius: <?php echo esc_attr( $border_radius ); ?>px; margin-bottom: 20px;">
			<?php
			foreach ( $templates as $tpl ) {
				if ( empty( $tpl['enabled'] ) || empty( $tpl['text'] ) ) {
					continue;
				}
				$loc = $tpl['location'] ?? 'thankyou';
				if ( 'thankyou' !== $loc && 'all' !== $loc ) {
					continue;
				}

				$formatted_thankyou = self::format_banner_template(
					$tpl['text'],
					array(
						'points'       => number_format( $points_earned ),
						'points_label' => esc_html( $points_label ),
						'balance'      => number_format( $total_balance ),
					)
				);
				?>
				<div class="il-loyalty-banner il-loyalty-banner-red il-banner-thankyou" style="margin-bottom: 8px;">
					<div class="il-banner-icon-col"><?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
					<div class="il-banner-text-col"><?php echo wp_kses_post( $formatted_thankyou ); ?></div>
				</div>
				<?php
				$rendered_any = true;
			}
			?>
		</div>
		<?php
		$output = ob_get_clean();
		if ( $rendered_any ) {
			echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Backwards-compatible alias for display_cart_loyalty_banners.
	 */
	public function display_earn_points_notice() {
		$this->display_cart_loyalty_banners();
	}

	/**
	 * Render Checkout Points Redemption Widget box.
	 */
	public function display_checkout_redemption_widget() {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$user_id          = get_current_user_id();
		$user_balance     = Inward_Loyalty_Customers::get_balance( $user_id );
		$min_points       = intval( Inward_Loyalty_Settings::get( 'min_points_to_redeem', 50 ) );
		$max_points       = intval( Inward_Loyalty_Settings::get( 'max_points_per_order', 0 ) );
		$currency_symbol  = Inward_Loyalty_Settings::get( 'currency_symbol', 'LKR' );

		if ( $user_balance < $min_points ) {
			return; // Customer does not meet minimum threshold to redeem
		}

		$max_allowed_redemption = ( $max_points > 0 ) ? min( $user_balance, $max_points ) : $user_balance;
		$max_discount_value     = Inward_Loyalty_Points::convert_points_to_discount( $max_allowed_redemption );

		?>
		<div class="il-checkout-redeem-box">
			<div class="il-redeem-header">
				<div class="il-redeem-title">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:inline-block; vertical-align:middle; margin-right:4px;"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
					<strong><?php esc_html_e( 'Redeem Loyalty Points for Discount', 'inward-loyalty-rewards-hub' ); ?></strong>
				</div>
				<span class="il-balance-tag"><?php 
					/* translators: %d: User points balance */
					printf( esc_html__( 'Your Balance: %d Points', 'inward-loyalty-rewards-hub' ), intval( $user_balance ) ); 
				?></span>
			</div>
			<div class="il-redeem-body">
				<p class="il-redeem-desc">
					<?php 
					printf( 
						/* translators: 1: Max allowed redemption points, 2: Currency symbol, 3: Max discount value */
						esc_html__( 'You can redeem up to %1$d points for an instant %2$s %3$s discount on this order.', 'inward-loyalty-rewards-hub' ), 
						intval( $max_allowed_redemption ), 
						esc_html( $currency_symbol ), 
						esc_html( number_format( $max_discount_value, 2 ) ) 
					); 
					?>
				</p>
				<div class="il-redeem-input-group">
					<input type="number" id="il_checkout_points_input" min="<?php echo esc_attr( $min_points ); ?>" max="<?php echo esc_attr( $max_allowed_redemption ); ?>" value="<?php echo esc_attr( $min_points ); ?>" step="10" />
					<button type="button" id="il_apply_points_btn" class="button alt il-btn-apply"><?php esc_html_e( 'Apply Discount', 'inward-loyalty-rewards-hub' ); ?></button>
				</div>
				<div id="il_checkout_msg" class="il-checkout-msg"></div>
			</div>
		</div>
		<?php
	}
}

if ( ! class_exists( 'Infinity_Loyalty_Checkout' ) ) {
	class_alias( 'Inward_Loyalty_Checkout', 'Infinity_Loyalty_Checkout' );
}
if ( ! class_exists( 'Inward_Loyalty_Checkout' ) ) {
	class_alias( 'Inward_Loyalty_Checkout', 'Inward_Loyalty_Checkout' );
}


