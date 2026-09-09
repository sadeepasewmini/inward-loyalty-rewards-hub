<?php
/**
 * Points Calculation and Logic Handler.
 *
 * @package    Inward_Loyalty_Rewards_Hub
 * @subpackage Inward_Loyalty_Rewards_Hub/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Inward_Loyalty_Points {

	/**
	 * Calculate earnable points for a given spend amount and optional user tier multiplier.
	 *
	 * @param float $amount
	 * @param int   $user_id
	 * @return int
	 */
	public static function calculate_points_earned( $amount, $user_id = 0 ) {
		$earn_ratio_amount = floatval( Inward_Loyalty_Settings::get( 'earn_ratio_amount', 100 ) );
		$earn_ratio_points = floatval( Inward_Loyalty_Settings::get( 'earn_ratio_points', 1 ) );

		if ( $earn_ratio_amount <= 0 || $amount <= 0 ) {
			return 0;
		}

		$base_points = ( $amount / $earn_ratio_amount ) * $earn_ratio_points;

		// Apply Tier Multiplier if user provided and tiers enabled
		if ( $user_id > 0 && Inward_Loyalty_Settings::get( 'enable_tiers', 1 ) ) {
			$tier = Inward_Loyalty_Customers::get_tier( $user_id );
			if ( $tier && isset( $tier->points_multiplier ) ) {
				$base_points *= floatval( $tier->points_multiplier );
			}
		}

		return max( 0, (int) floor( $base_points ) );
	}

	/**
	 * Calculate earnable points for a single WC_Product.
	 * Deducts discount from original price (uses active product price), excluding shipping cost.
	 *
	 * @param WC_Product $product
	 * @param int        $user_id
	 * @return int
	 */
	public static function calculate_points_for_product( $product, $user_id = 0 ) {
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return 0;
		}

		// $product->get_price() returns discounted/sale price if discounted (Original Price - Discount), excluding shipping.
		$net_price = floatval( $product->get_price() );

		return self::calculate_points_earned( $net_price, $user_id );
	}

	/**
	 * Calculate earnable points for a WC_Order.
	 * Product prices after discount (original price minus discounts), strictly excluding shipping cost.
	 *
	 * @param WC_Order $order
	 * @param int      $user_id
	 * @return int
	 */
	public static function calculate_points_for_order( $order, $user_id = 0 ) {
		if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
			return 0;
		}

		$subtotal          = floatval( $order->get_subtotal() );
		$discount          = floatval( $order->get_total_discount() );
		$net_product_total = max( 0.0, $subtotal - $discount );

		return self::calculate_points_earned( $net_product_total, $user_id );
	}

	/**
	 * Calculate earnable points for a WC_Cart.
	 * Sum of net product prices (subtotal minus discounts), strictly excluding shipping cost.
	 *
	 * @param WC_Cart $cart
	 * @param int     $user_id
	 * @return int
	 */
	public static function calculate_points_for_cart( $cart, $user_id = 0 ) {
		if ( ! $cart || ! is_a( $cart, 'WC_Cart' ) ) {
			return 0;
		}

		$subtotal          = floatval( $cart->get_subtotal() );
		$discount          = floatval( $cart->get_discount_total() );
		$net_product_total = max( 0.0, $subtotal - $discount );

		return self::calculate_points_earned( $net_product_total, $user_id );
	}

	/**
	 * Convert points into discount amount based on redemption ratio.
	 *
	 * @param int $points
	 * @return float
	 */
	public static function convert_points_to_discount( $points ) {
		$redemption_ratio = floatval( Inward_Loyalty_Settings::get( 'redemption_ratio_points', 1 ) );
		if ( $redemption_ratio <= 0 || $points <= 0 ) {
			return 0.00;
		}
		// Example: 1 Point = 1 LKR discount
		return round( $points / $redemption_ratio, 2 );
	}

	/**
	 * Convert monetary discount amount into required points.
	 *
	 * @param float $discount_amount
	 * @return int
	 */
	public static function convert_discount_to_points( $discount_amount ) {
		$redemption_ratio = floatval( Inward_Loyalty_Settings::get( 'redemption_ratio_points', 1 ) );
		return intval( ceil( $discount_amount * $redemption_ratio ) );
	}

	/**
	 * Fetch transaction history logs for a customer with optional filters.
	 *
	 * @param int    $user_id
	 * @param int    $limit
	 * @param int    $offset
	 * @param string $type
	 * @param string $date_range
	 * @param string $search
	 * @param string $order_by
	 * @return array
	 */
	public static function get_customer_logs( $user_id, $limit = 50, $offset = 0, $type = '', $date_range = '', $search = '', $order_by = 'created_at_desc' ) {
		global $wpdb;
		$table = $wpdb->prefix . 'inward_loyalty_points_log';

		$where = array( 'user_id = %d' );
		$args  = array( $user_id );

		if ( ! empty( $type ) && 'all' !== $type ) {
			if ( 'bonus' === $type ) {
				$where[] = "type IN ('admin_add', 'admin_subtract')";
			} else {
				$where[] = 'type = %s';
				$args[]  = $type;
			}
		}

		if ( ! empty( $date_range ) && 'all' !== $date_range ) {
			switch ( $date_range ) {
				case '7days':
					$where[] = 'created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
					break;
				case '30days':
					$where[] = 'created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
					break;
				case '90days':
					$where[] = 'created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)';
					break;
				case 'year':
					$where[] = 'created_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)';
					break;
			}
		}

		if ( ! empty( $search ) ) {
			$where[] = '(description LIKE %s OR order_id LIKE %s)';
			$like    = '%' . $wpdb->esc_like( $search ) . '%';
			$args[]  = $like;
			$args[]  = $like;
		}

		$where_sql = implode( ' AND ', $where );

		switch ( $order_by ) {
			case 'created_at_asc':
				$order_sql = 'created_at ASC';
				break;
			case 'points_desc':
				$order_sql = 'ABS(points) DESC';
				break;
			case 'points_asc':
				$order_sql = 'ABS(points) ASC';
				break;
			default:
				$order_sql = 'created_at DESC';
				break;
		}

		$sql    = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY {$order_sql} LIMIT %d OFFSET %d";
		$args[] = $limit;
		$args[] = $offset;

		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results( $wpdb->prepare( $sql, $args ) );
		// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $results;
	}

	/**
	 * Get total count of customer points log records matching filters.
	 *
	 * @param int    $user_id
	 * @param string $type
	 * @param string $date_range
	 * @param string $search
	 * @return int
	 */
	public static function get_customer_logs_count( $user_id, $type = '', $date_range = '', $search = '' ) {
		global $wpdb;
		$table = $wpdb->prefix . 'inward_loyalty_points_log';

		$where = array( 'user_id = %d' );
		$args  = array( $user_id );

		if ( ! empty( $type ) && 'all' !== $type ) {
			if ( 'bonus' === $type ) {
				$where[] = "type IN ('admin_add', 'admin_subtract')";
			} else {
				$where[] = 'type = %s';
				$args[]  = $type;
			}
		}

		if ( ! empty( $date_range ) && 'all' !== $date_range ) {
			switch ( $date_range ) {
				case '7days':
					$where[] = 'created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
					break;
				case '30days':
					$where[] = 'created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
					break;
				case '90days':
					$where[] = 'created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)';
					break;
				case 'year':
					$where[] = 'created_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)';
					break;
			}
		}

		if ( ! empty( $search ) ) {
			$where[] = '(description LIKE %s OR order_id LIKE %s)';
			$like    = '%' . $wpdb->esc_like( $search ) . '%';
			$args[]  = $like;
			$args[]  = $like;
		}

		$where_sql = implode( ' AND ', $where );
		$sql       = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";

		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, $args ) );
		// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Build smart sliding window pagination numbers array.
	 *
	 * @param int $current_page
	 * @param int $total_pages
	 * @return array
	 */
	public static function get_pagination_pages( $current_page, $total_pages ) {
		$current_page = max( 1, (int) $current_page );
		$total_pages  = max( 1, (int) $total_pages );

		if ( $total_pages <= 1 ) {
			return array();
		}

		if ( $total_pages <= 7 ) {
			return range( 1, $total_pages );
		}

		$pages = array();

		if ( $current_page <= 4 ) {
			for ( $i = 1; $i <= min( 5, $total_pages ); $i++ ) {
				$pages[] = $i;
			}
			if ( $total_pages > 5 ) {
				$pages[] = '...';
				$pages[] = $total_pages;
			}
		} elseif ( $current_page >= $total_pages - 3 ) {
			$pages[] = 1;
			$pages[] = '...';
			for ( $i = $total_pages - 4; $i <= $total_pages; $i++ ) {
				$pages[] = $i;
			}
		} else {
			$pages[] = 1;
			$pages[] = '...';
			$pages[] = $current_page - 1;
			$pages[] = $current_page;
			$pages[] = $current_page + 1;
			$pages[] = '...';
			$pages[] = $total_pages;
		}

		return $pages;
	}

	/**
	 * Render customer points history pagination HTML with Prev/Next and smart sliding window.
	 *
	 * @param int $current_page
	 * @param int $total_pages
	 * @return string
	 */
	public static function render_pagination_html( $current_page, $total_pages ) {
		$current_page = max( 1, (int) $current_page );
		$total_pages  = max( 1, (int) $total_pages );

		if ( $total_pages <= 1 ) {
			return '';
		}

		$pages = self::get_pagination_pages( $current_page, $total_pages );
		$html  = '<div class="il-pagination" style="display: flex; gap: 6px; justify-content: center; align-items: center; margin-top: 20px; flex-wrap: wrap;">';

		if ( $current_page > 1 ) {
			$html .= '<button type="button" class="il-page-link il-history-page-btn" data-page="' . esc_attr( $current_page - 1 ) . '">&larr; ' . esc_html__( 'Prev', 'inward-loyalty-rewards-hub' ) . '</button>';
		}

		foreach ( $pages as $p ) {
			if ( '...' === $p ) {
				$html .= '<span class="il-page-dots">&hellip;</span>';
			} else {
				$active_cls = ( (int) $p === (int) $current_page ) ? 'active' : '';
				$html      .= '<button type="button" class="il-page-link il-history-page-btn ' . esc_attr( $active_cls ) . '" data-page="' . esc_attr( $p ) . '">' . esc_html( $p ) . '</button>';
			}
		}

		if ( $current_page < $total_pages ) {
			$html .= '<button type="button" class="il-page-link il-history-page-btn" data-page="' . esc_attr( $current_page + 1 ) . '">' . esc_html__( 'Next', 'inward-loyalty-rewards-hub' ) . ' &rarr;</button>';
		}

		$html .= '</div>';

		return $html;
	}
}
