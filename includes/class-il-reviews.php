<?php
/**
 * Point-Based Star Reviewer System.
 *
 * Tracks customer book/product review points:
 * - Text Review: 1 Point
 * - Video Review (TikTok/FB/Social link): 2 Points
 * Star Levels:
 * - 1 Star: 5 Points
 * - 2 Stars: 15 Points
 * - 3 Stars: 30 Points
 * - 4 Stars: 60 Points
 * - 5 Stars: 120 Points
 *
 * @package Inward_Loyalty_Rewards_Hub
 * @subpackage Inward_Loyalty_Rewards_Hub/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Inward_Loyalty_Reviews {

	/**
	 * Star level requirements.
	 *
	 * @return array
	 */
	public static function get_star_milestones() {
		$star_1 = class_exists( 'Inward_Loyalty_Settings' ) ? intval( Inward_Loyalty_Settings::get( 'star_1_points', 5 ) ) : 5;
		$star_2 = class_exists( 'Inward_Loyalty_Settings' ) ? intval( Inward_Loyalty_Settings::get( 'star_2_points', 15 ) ) : 15;
		$star_3 = class_exists( 'Inward_Loyalty_Settings' ) ? intval( Inward_Loyalty_Settings::get( 'star_3_points', 30 ) ) : 30;
		$star_4 = class_exists( 'Inward_Loyalty_Settings' ) ? intval( Inward_Loyalty_Settings::get( 'star_4_points', 60 ) ) : 60;
		$star_5 = class_exists( 'Inward_Loyalty_Settings' ) ? intval( Inward_Loyalty_Settings::get( 'star_5_points', 120 ) ) : 120;

		return array(
			1 => array(
				'stars'        => 1,
				'min_points'   => max( 1, $star_1 ),
				'name'         => __( '1 Star Reviewer', 'inward-loyalty-rewards-hub' ),
				'stars_symbol' => '⭐',
				'badge_color'  => '#f59e0b',
				'bg_color'     => '#fef3c7',
				'border_color' => '#fde68a',
				'text_color'   => '#92400e',
			),
			2 => array(
				'stars'        => 2,
				'min_points'   => max( 2, $star_2 ),
				'name'         => __( '2 Stars Reviewer', 'inward-loyalty-rewards-hub' ),
				'stars_symbol' => '⭐⭐',
				'badge_color'  => '#d97706',
				'bg_color'     => '#fef3c7',
				'border_color' => '#fde68a',
				'text_color'   => '#78350f',
			),
			3 => array(
				'stars'        => 3,
				'min_points'   => max( 3, $star_3 ),
				'name'         => __( '3 Stars Reviewer', 'inward-loyalty-rewards-hub' ),
				'stars_symbol' => '⭐⭐⭐',
				'badge_color'  => '#8b5cf6',
				'bg_color'     => '#ede9fe',
				'border_color' => '#ddd6fe',
				'text_color'   => '#5b21b6',
			),
			4 => array(
				'stars'        => 4,
				'min_points'   => max( 4, $star_4 ),
				'name'         => __( '4 Stars Reviewer', 'inward-loyalty-rewards-hub' ),
				'stars_symbol' => '⭐⭐⭐⭐',
				'badge_color'  => '#4f46e5',
				'bg_color'     => '#e0e7ff',
				'border_color' => '#c7d2fe',
				'text_color'   => '#3730a3',
			),
			5 => array(
				'stars'        => 5,
				'min_points'   => max( 5, $star_5 ),
				'name'         => __( '5 Stars Elite Reviewer', 'inward-loyalty-rewards-hub' ),
				'stars_symbol' => '⭐⭐⭐⭐⭐',
				'badge_color'  => '#ec4899',
				'bg_color'     => '#fce7f3',
				'border_color' => '#fbcfe8',
				'text_color'   => '#9d174d',
			),
		);
	}

	/**
	 * Get total review points breakdown for a user.
	 *
	 * @param int $user_id
	 * @return array
	 */
	public static function get_user_review_points_breakdown( $user_id ) {
		global $wpdb;
		$user_id = intval( $user_id );
		$table   = $wpdb->prefix . 'inward_loyalty_reviews';

		if ( ! $user_id ) {
			return array(
				'total_points' => 0,
				'text_count'   => 0,
				'video_count'  => 0,
				'text_points'  => 0,
				'video_points' => 0,
				'adj_points'   => 0,
			);
		}

		// Check if table exists
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
		if ( ! $table_exists ) {
			return array(
				'total_points' => 0,
				'text_count'   => 0,
				'video_count'  => 0,
				'text_points'  => 0,
				'video_points' => 0,
				'adj_points'   => 0,
			);
		}

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT review_type, COUNT(*) as cnt, SUM(review_points) as pts 
				FROM {$table} 
				WHERE user_id = %d AND status = %s 
				GROUP BY review_type",
				$user_id,
				'approved'
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$text_count   = 0;
		$video_count  = 0;
		$text_points  = 0;
		$video_points = 0;
		$adj_points   = 0;

		if ( ! empty( $results ) ) {
			foreach ( $results as $r ) {
				if ( 'video' === $r->review_type ) {
					$video_count  = intval( $r->cnt );
					$video_points = intval( $r->pts );
				} elseif ( 'admin_adjustment' === $r->review_type ) {
					$adj_points   = intval( $r->pts );
				} else {
					$text_count  += intval( $r->cnt );
					$text_points += intval( $r->pts );
				}
			}
		}

		// Fallback: If no recorded reviews in custom table, check WooCommerce approved comments
		if ( 0 === $text_count && 0 === $video_count && 0 === $adj_points && function_exists( 'get_comments' ) ) {
			$comments = get_comments(
				array(
					'user_id'   => $user_id,
					'post_type' => 'product',
					'status'    => 'approve',
					'count'     => true,
				)
			);
			if ( $comments > 0 ) {
				$text_count  = intval( $comments );
				$text_points = intval( $comments * 1 );
			}
		}

		$total_points = max( 0, $text_points + $video_points + $adj_points );

		return array(
			'total_points' => $total_points,
			'text_count'   => $text_count,
			'video_count'  => $video_count,
			'text_points'  => $text_points,
			'video_points' => $video_points,
			'adj_points'   => $adj_points,
		);
	}

	/**
	 * Admin manual star points adjustment.
	 *
	 * @param int    $user_id
	 * @param int    $points
	 * @param string $action 'add', 'subtract', 'set'
	 * @param string $reason
	 * @return bool
	 */
	public static function admin_adjust_star_points( $user_id, $points, $action = 'add', $reason = '' ) {
		global $wpdb;
		$user_id = intval( $user_id );
		$points  = intval( $points );

		if ( ! $user_id ) {
			return false;
		}

		$current_breakdown = self::get_user_review_points_breakdown( $user_id );
		$current_total     = intval( $current_breakdown['total_points'] );

		$points_to_log = $points;
		if ( 'subtract' === $action ) {
			$points_to_log = -abs( $points );
		} elseif ( 'set' === $action ) {
			$points_to_log = $points - $current_total;
		}

		if ( 0 === $points_to_log ) {
			return true;
		}

		$table = $wpdb->prefix . 'inward_loyalty_reviews';
		$desc  = ! empty( $reason ) ? $reason : ( $points_to_log > 0 ? __( 'Admin Manual Star Points Credit', 'inward-loyalty-rewards-hub' ) : __( 'Admin Manual Star Points Deduction', 'inward-loyalty-rewards-hub' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$inserted = $wpdb->insert(
			$table,
			array(
				'user_id'        => $user_id,
				'product_id'     => 0,
				'product_title'  => __( 'Admin Star Adjustment', 'inward-loyalty-rewards-hub' ),
				'review_type'    => 'admin_adjustment',
				'review_content' => sanitize_textarea_field( $desc ),
				'video_url'      => '',
				'comment_id'     => 0,
				'review_points'  => $points_to_log,
				'status'         => 'approved',
				'created_at'     => current_time( 'mysql' ),
			)
		);

		return (bool) $inserted;
	}

	/**
	 * Get complete star level progression info for a user.
	 *
	 * @param int $user_id
	 * @return array
	 */
	public static function get_user_star_info( $user_id ) {
		$breakdown    = self::get_user_review_points_breakdown( $user_id );
		$total_points = $breakdown['total_points'];
		$milestones   = self::get_star_milestones();

		$current_star_level = 0;
		$current_star_data  = null;
		$next_star_level    = 1;
		$next_star_data     = $milestones[1];

		foreach ( $milestones as $star_num => $data ) {
			if ( $total_points >= $data['min_points'] ) {
				$current_star_level = $star_num;
				$current_star_data  = $data;
			}
		}

		if ( $current_star_level >= 5 ) {
			$next_star_level = null;
			$next_star_data  = null;
			$points_needed   = 0;
			$progress_pct    = 100;
		} else {
			$next_star_level = $current_star_level + 1;
			$next_star_data  = $milestones[ $next_star_level ];
			$prev_target     = ( $current_star_level > 0 ) ? $milestones[ $current_star_level ]['min_points'] : 0;
			$next_target     = $next_star_data['min_points'];
			$span            = max( 1, $next_target - $prev_target );
			$progress_pct    = max( 0, min( 100, round( ( ( $total_points - $prev_target ) / $span ) * 100 ) ) );
			$points_needed   = max( 0, $next_target - $total_points );
		}

		return array(
			'user_id'             => $user_id,
			'current_stars'       => $current_star_level,
			'total_review_points' => $total_points,
			'text_reviews_count'  => $breakdown['text_count'],
			'video_reviews_count' => $breakdown['video_count'],
			'current_data'        => $current_star_data,
			'next_star_level'     => $next_star_level,
			'next_data'           => $next_star_data,
			'points_needed'       => $points_needed,
			'progress_pct'        => $progress_pct,
			'is_max'              => ( $current_star_level >= 5 ),
			'title'               => $current_star_data ? $current_star_data['name'] : __( 'Starter Reviewer', 'inward-loyalty-rewards-hub' ),
			'stars_symbol'        => $current_star_data ? $current_star_data['stars_symbol'] : '⭐ 0',
		);
	}

	/**
	 * Render visual HTML badge pill for Reviewer Star Level.
	 *
	 * @param int    $user_id
	 * @param string $size 'small', 'medium', 'large'
	 * @return string HTML output
	 */
	public static function render_star_badge_html( $user_id, $size = 'medium' ) {
		$info = self::get_user_star_info( $user_id );

		$stars = $info['current_stars'];
		$pts   = $info['total_review_points'];

		$padding   = ( 'small' === $size ) ? '3px 9px' : ( ( 'large' === $size ) ? '8px 18px' : '5px 12px' );
		$font_size = ( 'small' === $size ) ? '11px' : ( ( 'large' === $size ) ? '14px' : '12px' );

		if ( 0 === $stars ) {
			return sprintf(
				'<span class="il-star-badge" style="display: inline-flex; align-items: center; gap: 4px; padding: %1$s; border-radius: 20px; background: #f8fafc; color: #64748b; border: 1px solid #e2e8f0; font-size: %2$s; font-weight: 700; white-space: nowrap;">
					<span>⭐</span> %3$s (%4$d Pts)
				</span>',
				esc_attr( $padding ),
				esc_attr( $font_size ),
				esc_html__( 'Starter Reviewer', 'inward-loyalty-rewards-hub' ),
				intval( $pts )
			);
		}

		$data = $info['current_data'];

		return sprintf(
			'<span class="il-star-badge" style="display: inline-flex; align-items: center; gap: 5px; padding: %1$s; border-radius: 20px; background: %2$s; color: %3$s; border: 1px solid %4$s; font-size: %5$s; font-weight: 800; white-space: nowrap; box-shadow: 0 2px 6px rgba(0,0,0,0.05);">
				<span>%6$s</span> %7$s <span style="opacity: 0.8; font-weight: 700; font-size: 10px;">(%8$d Pts)</span>
			</span>',
			esc_attr( $padding ),
			esc_attr( $data['bg_color'] ),
			esc_attr( $data['text_color'] ),
			esc_attr( $data['border_color'] ),
			esc_attr( $font_size ),
			esc_html( $data['stars_symbol'] ),
			esc_html( $data['name'] ),
			intval( $pts )
		);
	}

	/**
	 * Record an approved WooCommerce product text review.
	 *
	 * @param int $comment_id
	 * @return bool
	 */
	public static function record_text_review( $comment_id ) {
		global $wpdb;
		$comment = get_comment( $comment_id );

		if ( ! $comment || '1' !== strval( $comment->comment_approved ) ) {
			return false;
		}

		$user_id    = intval( $comment->user_id );
		$product_id = intval( $comment->comment_post_ID );

		if ( ! $user_id || 'product' !== get_post_type( $product_id ) ) {
			return false;
		}

		$table = $wpdb->prefix . 'inward_loyalty_reviews';

		// Prevent duplicate logging for the same comment
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$exists = $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$table} WHERE comment_id = %d", $comment_id )
		);

		if ( $exists ) {
			return false;
		}

		$product_title = get_the_title( $product_id ) ?: __( 'Store Product', 'inward-loyalty-rewards-hub' );

		// Insert 1 point for Text Review
		$wpdb->insert(
			$table,
			array(
				'user_id'        => $user_id,
				'product_id'     => $product_id,
				'product_title'  => $product_title,
				'review_type'    => 'text',
				'review_content' => wp_strip_all_tags( $comment->comment_content ),
				'video_url'      => '',
				'comment_id'     => $comment_id,
				'review_points'  => 1, // 1 point for text review
				'status'         => 'approved',
				'created_at'     => current_time( 'mysql' ),
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		// Award store loyalty bonus points if configured
		$settings = Inward_Loyalty_Settings::get();
		$bonus_points = 50;
		if ( ! empty( $settings['custom_rules'] ) ) {
			foreach ( $settings['custom_rules'] as $rule ) {
				if ( ( strpos( strtolower( $rule['title'] ), 'review' ) !== false || 'review' === strtolower( $rule['category'] ) ) && 'active' === ( $rule['status'] ?? 'active' ) ) {
					$bonus_points = intval( $rule['points'] );
					break;
				}
			}
		}

		if ( $bonus_points > 0 ) {
			Inward_Loyalty_Customers::adjust_points(
				$user_id,
				$bonus_points,
				'earn',
				/* translators: %s: Product title */
				sprintf( __( 'Product Text Review: %s (+1 Review Point)', 'inward-loyalty-rewards-hub' ), $product_title )
			);
		}

		return true;
	}

	/**
	 * Submit a video review (TikTok/Facebook link) for 2 review points.
	 *
	 * @param int    $user_id
	 * @param int    $product_id
	 * @param string $video_url
	 * @param string $notes
	 * @return array
	 */
	public static function submit_video_review( $user_id, $product_id, $video_url, $notes = '' ) {
		global $wpdb;

		if ( ! $user_id || empty( $video_url ) ) {
			return array(
				'success' => false,
				'message' => __( 'Please provide a valid video link.', 'inward-loyalty-rewards-hub' ),
			);
		}

		$clean_url = esc_url_raw( trim( $video_url ) );
		if ( empty( $clean_url ) ) {
			return array(
				'success' => false,
				'message' => __( 'Invalid video URL format. Please enter a valid TikTok, Facebook, or video link.', 'inward-loyalty-rewards-hub' ),
			);
		}

		$table         = $wpdb->prefix . 'inward_loyalty_reviews';
		$product_title = $product_id > 0 ? get_the_title( $product_id ) : __( 'Book / Product Review', 'inward-loyalty-rewards-hub' );

		// Check if URL was already submitted by user
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$duplicate = $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$table} WHERE user_id = %d AND video_url = %s", $user_id, $clean_url )
		);
		if ( $duplicate ) {
			return array(
				'success' => false,
				'message' => __( 'You have already submitted this video review link.', 'inward-loyalty-rewards-hub' ),
			);
		}

		// Insert 2 points for Video Review
		$wpdb->insert(
			$table,
			array(
				'user_id'        => $user_id,
				'product_id'     => $product_id,
				'product_title'  => $product_title,
				'review_type'    => 'video',
				'review_content' => sanitize_textarea_field( $notes ),
				'video_url'      => $clean_url,
				'comment_id'     => 0,
				'review_points'  => 2, // 2 points for video review
				'status'         => 'approved',
				'created_at'     => current_time( 'mysql' ),
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		// Award store loyalty bonus points for video review
		$settings = Inward_Loyalty_Settings::get();
		$bonus_points = 100;
		if ( ! empty( $settings['custom_rules'] ) ) {
			foreach ( $settings['custom_rules'] as $rule ) {
				if ( ( strpos( strtolower( $rule['title'] ), 'video' ) !== false || 'video' === strtolower( $rule['category'] ) ) && 'active' === ( $rule['status'] ?? 'active' ) ) {
					$bonus_points = intval( $rule['points'] );
					break;
				}
			}
		}

		if ( $bonus_points > 0 ) {
			Inward_Loyalty_Customers::adjust_points(
				$user_id,
				$bonus_points,
				'earn',
				/* translators: %s: Video URL */
				sprintf( __( 'Video Review Submission (%s) (+2 Review Points)', 'inward-loyalty-rewards-hub' ), $clean_url )
			);
		}

		$star_info = self::get_user_star_info( $user_id );

		return array(
			'success'   => true,
			/* translators: %s: Star title */
			'message'   => sprintf( __( 'Awesome! Your video review has been submitted and awarded 2 Review Points! Current Level: %s', 'inward-loyalty-rewards-hub' ), $star_info['title'] ),
			'star_info' => $star_info,
		);
	}

	/**
	 * Get all review records.
	 *
	 * @param array $args
	 * @return array
	 */
	public static function get_all_reviews( $args = array() ) {
		global $wpdb;
		$table = $wpdb->prefix . 'inward_loyalty_reviews';

		$type   = isset( $args['type'] ) ? sanitize_text_field( $args['type'] ) : 'all';
		$limit  = isset( $args['limit'] ) ? intval( $args['limit'] ) : 50;
		$offset = isset( $args['offset'] ) ? intval( $args['offset'] ) : 0;

		$where = 'WHERE 1=1';
		if ( 'all' !== $type ) {
			$where .= $wpdb->prepare( ' AND review_type = %s', $type );
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} {$where} ORDER BY created_at DESC LIMIT %d OFFSET %d", $limit, $offset )
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $results;
	}
}

if ( ! class_exists( 'Infinity_Loyalty_Reviews' ) ) {
	class_alias( 'Inward_Loyalty_Reviews', 'Infinity_Loyalty_Reviews' );
}
if ( ! class_exists( 'Inward_Loyalty_Reviews' ) ) {
	class_alias( 'Inward_Loyalty_Reviews', 'Inward_Loyalty_Reviews' );
}


