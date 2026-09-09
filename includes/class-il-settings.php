<?php
/**
 * Settings wrapper class for Inward Loyalty.
 *
 * @package    Inward_Loyalty_Rewards_Hub
 * @subpackage Inward_Loyalty_Rewards_Hub/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Inward_Loyalty_Settings {

	/**
	 * Option name in wp_options.
	 */
	const OPTION_NAME = 'inward_loyalty_settings';

	/**
	 * Get default settings array.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		$default_currency = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : 'LKR';
		if ( empty( $default_currency ) ) {
			$default_currency = 'LKR';
		}

		return array(
			'earn_ratio_amount'       => 100, // Spend 100 in store currency
			'earn_ratio_points'       => 1,   // Get 1 Point
			'redemption_ratio_points' => 1,   // 1 Point = 1 discount unit
			'min_points_to_redeem'    => 50,  // Minimum points to unlock redemption
			'max_points_per_order'    => 0,   // 0 = No artificial cap (max allowed is customer available balance)
			'enable_tiers'            => 1,
			'points_label'            => 'Inward Points',
			'currency_symbol'         => $default_currency,
			'delete_data_on_uninstall'=> 0,
			'star_1_points'           => 5,
			'star_2_points'           => 15,
			'star_3_points'           => 30,
			'star_4_points'           => 60,
			'star_5_points'           => 120,
			'text_review_star_points' => 1,
			'video_review_star_points'=> 2,
			'enable_product_page_notice' => 1,
			'enable_cart_banners'        => 1,
			'enable_checkout_banners'    => 1,
			'enable_thankyou_banner'     => 1,
			'enable_myaccount_banner'    => 1,
			'banner_icon'             => 'star',
			'banner_custom_svg'       => '',
			'banner_bg_color'         => '#d31a1a',
			'banner_text_color'       => '#ffffff',
			'banner_border_radius'    => 6,
			'banner_link_text'        => 'Click Here',
			'cart_earn_notice_text'   => 'Complete your purchase now to earn {points} {points_label}!',
			'cart_banner_earn_text'   => 'Complete your order and earn {points} points & rewards for a discount on a future purchase',
			'cart_banner_balance_text'=> 'You have {balance} points earned choose your rewards {link}',
			'thankyou_banner_text'    => 'You have earned {points} points for this order. You have a total of {balance}.',
			'rewards_page_url'        => '',
			'banner_templates'        => self::get_default_banner_templates(),
			'custom_banner_templates' => array(),
			'custom_rules'            => array(
				array(
					'id'       => 101,
					'title'    => 'Product Text Review',
					'points'   => 50,
					'desc'     => 'Standard text review submitted on product page',
					'category' => 'review',
					'status'   => 'active',
				),
				array(
					'id'       => 102,
					'title'    => 'TikTok / Facebook Video Review',
					'points'   => 100,
					'desc'     => 'Automatic bonus points for verified video review links',
					'category' => 'video',
					'status'   => 'active',
				),
				array(
					'id'       => 103,
					'title'    => 'Welcome Account Sign-Up Bonus',
					'points'   => 100,
					'desc'     => 'One-time bonus credited upon customer account creation',
					'category' => 'gift',
					'status'   => 'active',
				),
			),
		);
	}

	/**
	 * Get standard default banner templates.
	 *
	 * @return array
	 */
	public static function get_default_banner_templates() {
		return array(
			array(
				'id'       => 'tpl_cart_notice',
				'title'    => __( 'Cart Checkmark Notice', 'inward-loyalty-rewards-hub' ),
				'location' => 'cart_notice',
				'text'     => 'Complete your purchase now to earn {points} {points_label}!',
				'enabled'  => 1,
			),
			array(
				'id'       => 'tpl_cart_earn',
				'title'    => __( 'Promotional Banner 1 (Earn Future Discount)', 'inward-loyalty-rewards-hub' ),
				'location' => 'cart_checkout_earn',
				'text'     => 'Complete your order and earn {points} points & rewards for a discount on a future purchase',
				'enabled'  => 1,
			),
			array(
				'id'       => 'tpl_cart_balance',
				'title'    => __( 'Promotional Banner 2 (Customer Points Balance)', 'inward-loyalty-rewards-hub' ),
				'location' => 'cart_checkout_balance',
				'text'     => 'You have {balance} points earned choose your rewards {link}',
				'enabled'  => 1,
			),
			array(
				'id'       => 'tpl_thankyou',
				'title'    => __( 'Order Received (Thank You) Banner', 'inward-loyalty-rewards-hub' ),
				'location' => 'thankyou',
				'text'     => 'You have earned {points} points for this order. You have a total of {balance}.',
				'enabled'  => 1,
			),
		);
	}

	/**
	 * Get currently active/saved banner templates.
	 *
	 * @return array
	 */
	public static function get_banner_templates() {
		$settings = self::get();
		if ( isset( $settings['banner_templates'] ) && is_array( $settings['banner_templates'] ) ) {
			return $settings['banner_templates'];
		}
		if ( ! empty( $settings['custom_banner_templates'] ) && is_array( $settings['custom_banner_templates'] ) ) {
			return array_merge( self::get_default_banner_templates(), $settings['custom_banner_templates'] );
		}
		return self::get_default_banner_templates();
	}

	/**
	 * Initialize default settings if absent.
	 */
	public static function set_defaults() {
		$existing = get_option( self::OPTION_NAME, false );
		if ( false === $existing ) {
			// Check legacy options
			$legacy = get_option( 'inlty_settings', false );
			if ( false === $legacy ) {
				$legacy = get_option( 'il_settings', false );
			}

			if ( false !== $legacy && is_array( $legacy ) ) {
				update_option( self::OPTION_NAME, $legacy );
			} else {
				update_option( self::OPTION_NAME, self::get_defaults() );
			}
		}
	}

	/**
	 * Get a specific option value or all settings.
	 *
	 * @param string|null $key     Setting key name.
	 * @param mixed       $default Default fallback value.
	 * @return mixed
	 */
	public static function get( $key = null, $default = null ) {
		$settings = get_option( self::OPTION_NAME, false );
		if ( false === $settings ) {
			$settings = get_option( 'inlty_settings', false );
		}
		if ( false === $settings ) {
			$settings = get_option( 'il_settings', self::get_defaults() );
		}

		$settings = wp_parse_args( $settings, self::get_defaults() );

		// Auto Migration: Upgrade existing low default custom rule point amounts
		if ( isset( $settings['custom_rules'] ) && is_array( $settings['custom_rules'] ) ) {
			$rules_updated = false;
			foreach ( $settings['custom_rules'] as $idx => $r ) {
				$title_lower = strtolower( $r['title'] ?? '' );
				if ( strpos( $title_lower, 'text review' ) !== false && intval( $r['points'] ) < 50 ) {
					$settings['custom_rules'][ $idx ]['points'] = 50;
					$rules_updated = true;
				} elseif ( strpos( $title_lower, 'video review' ) !== false && intval( $r['points'] ) < 100 ) {
					$settings['custom_rules'][ $idx ]['points'] = 100;
					$rules_updated = true;
				} elseif ( strpos( $title_lower, 'sign-up' ) !== false && intval( $r['points'] ) < 100 ) {
					$settings['custom_rules'][ $idx ]['points'] = 100;
					$rules_updated = true;
				}
			}
			if ( $rules_updated ) {
				update_option( self::OPTION_NAME, $settings );
			}
		}

		// Auto Migration: Ensure max_points_per_order defaults to 0 (No limit / up to available balance) if it was the old default of 5000
		if ( isset( $settings['max_points_per_order'] ) && 5000 === intval( $settings['max_points_per_order'] ) ) {
			$settings['max_points_per_order'] = 0;
			update_option( self::OPTION_NAME, $settings );
		}

		if ( null === $key ) {
			if ( empty( $settings['currency_symbol'] ) || 'auto' === strtolower( $settings['currency_symbol'] ) ) {
				if ( function_exists( 'get_woocommerce_currency_symbol' ) ) {
					$settings['currency_symbol'] = get_woocommerce_currency_symbol();
				} else {
					$settings['currency_symbol'] = 'LKR';
				}
			}
			return $settings;
		}

		$value = isset( $settings[ $key ] ) ? $settings[ $key ] : $default;

		if ( 'currency_symbol' === $key ) {
			if ( empty( $value ) || 'auto' === strtolower( $value ) ) {
				if ( function_exists( 'get_woocommerce_currency_symbol' ) ) {
					return get_woocommerce_currency_symbol();
				}
				return 'LKR';
			}
		}

		return $value;
	}

	/**
	 * Update settings.
	 *
	 * @param array $new_settings New key-value pairs.
	 * @return bool
	 */
	public static function update( array $new_settings ) {
		$current = self::get();
		$updated = array_merge( $current, $new_settings );
		return update_option( self::OPTION_NAME, $updated );
	}
}
