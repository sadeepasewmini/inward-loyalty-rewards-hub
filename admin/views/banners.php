<?php
/**
 * Admin Dedicated Promotional Banners Customizer View.
 *
 * @package Inward_Loyalty_Rewards_Hub
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.I18n.TextDomainMismatch

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You do not have permission to access this page.', 'inward-loyalty-rewards-hub' ) );
}

$settings = Inward_Loyalty_Settings::get();
?>

<div class="il-settings-view il-banners-view">
	<!-- Page Header Hero Strip -->
	<div class="il-hero-banner il-settings-hero">
		<div class="il-hero-text">
			<h2>
				<span class="dashicons dashicons-megaphone"></span>
				<?php esc_html_e( 'Cart, Checkout & Order Received Banners', 'inward-loyalty-rewards-hub' ); ?>
			</h2>
			<p><?php esc_html_e( 'Fully customize the appearance, colors, icons, border radius, and text templates of the promotional banners shown on Cart, Checkout, and Order Received pages.', 'inward-loyalty-rewards-hub' ); ?></p>
		</div>
	</div>

	<form id="il_banners_form" method="post" action="">
		<?php wp_nonce_field( 'inward_loyalty_save_banners_action', 'inward_loyalty_banners_nonce' ); ?>
		<input type="hidden" name="inward_loyalty_banners_form_submitted" value="1" />
		<div class="il-panel" style="margin-bottom: 24px;">
			<div class="il-panel-header">
				<h3>
					<span class="dashicons dashicons-admin-appearance" style="color: var(--il-primary);"></span>
					<?php esc_html_e( 'Banner Display & Customization Settings', 'inward-loyalty-rewards-hub' ); ?>
				</h3>
			</div>
			<div class="il-panel-body">
				<!-- Display Location Toggles -->
				<div style="background: var(--il-bg-subtle, #f8fafc); border: 1px solid var(--il-border, #e2e8f0); border-radius: 8px; padding: 16px 20px; margin-bottom: 24px; display: flex; flex-wrap: wrap; gap: 24px;">
					<label style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: var(--il-text-body); cursor: pointer;">
						<input type="checkbox" id="il_cfg_enable_product" name="enable_product_page_notice" value="1" <?php checked( 1, $settings['enable_product_page_notice'] ?? 1 ); ?> style="width: 16px; height: 16px;" />
						<?php esc_html_e( 'Enable on Single Product Page', 'inward-loyalty-rewards-hub' ); ?>
					</label>

					<label style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: var(--il-text-body); cursor: pointer;">
						<input type="checkbox" id="il_cfg_enable_cart" name="enable_cart_banners" value="1" <?php checked( 1, $settings['enable_cart_banners'] ?? 1 ); ?> style="width: 16px; height: 16px;" />
						<?php esc_html_e( 'Enable on Cart Page', 'inward-loyalty-rewards-hub' ); ?>
					</label>

					<label style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: var(--il-text-body); cursor: pointer;">
						<input type="checkbox" id="il_cfg_enable_checkout" name="enable_checkout_banners" value="1" <?php checked( 1, $settings['enable_checkout_banners'] ?? 1 ); ?> style="width: 16px; height: 16px;" />
						<?php esc_html_e( 'Enable on Checkout Page', 'inward-loyalty-rewards-hub' ); ?>
					</label>

					<label style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: var(--il-text-body); cursor: pointer;">
						<input type="checkbox" id="il_cfg_enable_thankyou" name="enable_thankyou_banner" value="1" <?php checked( 1, $settings['enable_thankyou_banner'] ?? 1 ); ?> style="width: 16px; height: 16px;" />
						<?php esc_html_e( 'Enable on Order Received (Thank You) Page', 'inward-loyalty-rewards-hub' ); ?>
					</label>
				</div>

				<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 24px;">
					
					<!-- Left Column: Styling & Icon Controls -->
					<div style="background: #ffffff; border: 1px solid var(--il-border, #e2e8f0); border-radius: 8px; padding: 20px;">
						<h4 style="margin: 0 0 16px 0; font-size: 15px; font-weight: 700; color: var(--il-text-main); display: flex; align-items: center; gap: 6px;">
							<span class="dashicons dashicons-art" style="color: var(--il-primary);"></span>
							<?php esc_html_e( 'Colors, Icon & Styling', 'inward-loyalty-rewards-hub' ); ?>
						</h4>

						<!-- Icon Selector -->
						<div class="il-form-group">
							<label for="banner_icon"><?php esc_html_e( 'Banner & Notice Icon', 'inward-loyalty-rewards-hub' ); ?></label>
							<select id="banner_icon" name="banner_icon" class="il-form-control" style="width: 100%; font-weight: 600;">
								<option value="star" <?php selected( 'star', $settings['banner_icon'] ?? 'star' ); ?>>★ <?php esc_html_e( 'Star Outline (Default)', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="star-filled" <?php selected( 'star-filled', $settings['banner_icon'] ?? 'star' ); ?>>★ <?php esc_html_e( 'Star Solid', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="coins" <?php selected( 'coins', $settings['banner_icon'] ?? 'star' ); ?>>🪙 <?php esc_html_e( 'Coins / Gold Currency', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="diamond" <?php selected( 'diamond', $settings['banner_icon'] ?? 'star' ); ?>>💎 <?php esc_html_e( 'Diamond / Gem', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="crown" <?php selected( 'crown', $settings['banner_icon'] ?? 'star' ); ?>>👑 <?php esc_html_e( 'Crown / VIP Royalty', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="fire" <?php selected( 'fire', $settings['banner_icon'] ?? 'star' ); ?>>🔥 <?php esc_html_e( 'Flame / Hot Streak', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="zap" <?php selected( 'zap', $settings['banner_icon'] ?? 'star' ); ?>>⚡ <?php esc_html_e( 'Lightning / Instant Boost', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="gift" <?php selected( 'gift', $settings['banner_icon'] ?? 'star' ); ?>>🎁 <?php esc_html_e( 'Gift Box', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="trophy" <?php selected( 'trophy', $settings['banner_icon'] ?? 'star' ); ?>>🏆 <?php esc_html_e( 'Trophy', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="medal" <?php selected( 'medal', $settings['banner_icon'] ?? 'star' ); ?>>🎖️ <?php esc_html_e( 'Medal', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="badge" <?php selected( 'badge', $settings['banner_icon'] ?? 'star' ); ?>>🏅 <?php esc_html_e( 'Award Badge', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="bag" <?php selected( 'bag', $settings['banner_icon'] ?? 'star' ); ?>>🛍️ <?php esc_html_e( 'Shopping Bag', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="cart" <?php selected( 'cart', $settings['banner_icon'] ?? 'star' ); ?>>🛒 <?php esc_html_e( 'Shopping Cart', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="tag" <?php selected( 'tag', $settings['banner_icon'] ?? 'star' ); ?>>🏷️ <?php esc_html_e( 'Shopping Tag', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="sparkle" <?php selected( 'sparkle', $settings['banner_icon'] ?? 'star' ); ?>>✨ <?php esc_html_e( 'Sparkle / Magic', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="heart" <?php selected( 'heart', $settings['banner_icon'] ?? 'star' ); ?>>❤️ <?php esc_html_e( 'Heart', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="thumbs-up" <?php selected( 'thumbs-up', $settings['banner_icon'] ?? 'star' ); ?>>👍 <?php esc_html_e( 'Thumbs Up', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="rocket" <?php selected( 'rocket', $settings['banner_icon'] ?? 'star' ); ?>>🚀 <?php esc_html_e( 'Rocket Boost', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="percent" <?php selected( 'percent', $settings['banner_icon'] ?? 'star' ); ?>>% <?php esc_html_e( 'Percent Discount', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="check-circle" <?php selected( 'check-circle', $settings['banner_icon'] ?? 'star' ); ?>>✔️ <?php esc_html_e( 'Check Circle', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="custom" <?php selected( 'custom', $settings['banner_icon'] ?? 'star' ); ?>>✏️ <?php esc_html_e( 'Custom SVG Code', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="none" <?php selected( 'none', $settings['banner_icon'] ?? 'star' ); ?>>🚫 <?php esc_html_e( 'No Icon (Text Only)', 'inward-loyalty-rewards-hub' ); ?></option>
							</select>
						</div>

						<!-- Custom SVG Textarea -->
						<div id="il_custom_svg_container" class="il-form-group" style="<?php echo ( ( $settings['banner_icon'] ?? 'star' ) === 'custom' ) ? '' : 'display: none;'; ?> margin-top: 10px;">
							<label for="banner_custom_svg"><?php esc_html_e( 'Custom SVG Markup', 'inward-loyalty-rewards-hub' ); ?></label>
							<textarea id="banner_custom_svg" name="banner_custom_svg" class="il-form-control" rows="3" placeholder="&lt;svg viewBox=&quot;0 0 24 24&quot; width=&quot;22&quot; height=&quot;22&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot;&gt;...&lt;/svg&gt;" style="font-family: monospace; font-size: 12px; width: 100%;"><?php echo esc_textarea( $settings['banner_custom_svg'] ?? '' ); ?></textarea>
							<p class="description" style="font-size: 11px; color: #64748b; margin-top: 4px;"><?php esc_html_e( 'Paste your custom inline SVG markup here. It will scale automatically and inherit your banner text/icon color.', 'inward-loyalty-rewards-hub' ); ?></p>
						</div>

						<!-- Color Pickers -->
						<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 16px;">
							<div class="il-form-group" style="margin-bottom: 0;">
								<label for="banner_bg_color"><?php esc_html_e( 'Background Color', 'inward-loyalty-rewards-hub' ); ?></label>
								<div style="display: flex; align-items: center; gap: 8px;">
									<input type="color" id="banner_bg_color_picker" value="<?php echo esc_attr( $settings['banner_bg_color'] ?? '#d31a1a' ); ?>" style="width: 40px; height: 36px; border: 1px solid var(--il-border); border-radius: 6px; padding: 2px; cursor: pointer;" oninput="document.getElementById('banner_bg_color').value = this.value; if(window.ilUpdateBannerPreview) window.ilUpdateBannerPreview();" />
									<input type="text" id="banner_bg_color" name="banner_bg_color" value="<?php echo esc_attr( $settings['banner_bg_color'] ?? '#d31a1a' ); ?>" class="il-form-control" style="flex: 1; font-weight: 700;" oninput="document.getElementById('banner_bg_color_picker').value = this.value; if(window.ilUpdateBannerPreview) window.ilUpdateBannerPreview();" />
								</div>
							</div>

							<div class="il-form-group" style="margin-bottom: 0;">
								<label for="banner_text_color"><?php esc_html_e( 'Text & Icon Color', 'inward-loyalty-rewards-hub' ); ?></label>
								<div style="display: flex; align-items: center; gap: 8px;">
									<input type="color" id="banner_text_color_picker" value="<?php echo esc_attr( $settings['banner_text_color'] ?? '#ffffff' ); ?>" style="width: 40px; height: 36px; border: 1px solid var(--il-border); border-radius: 6px; padding: 2px; cursor: pointer;" oninput="document.getElementById('banner_text_color').value = this.value; if(window.ilUpdateBannerPreview) window.ilUpdateBannerPreview();" />
									<input type="text" id="banner_text_color" name="banner_text_color" value="<?php echo esc_attr( $settings['banner_text_color'] ?? '#ffffff' ); ?>" class="il-form-control" style="flex: 1; font-weight: 700;" oninput="document.getElementById('banner_text_color_picker').value = this.value; if(window.ilUpdateBannerPreview) window.ilUpdateBannerPreview();" />
								</div>
							</div>
						</div>

						<!-- Border Radius Slider -->
						<div class="il-form-group">
							<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
								<label for="banner_border_radius" style="margin-bottom: 0;"><?php esc_html_e( 'Border Radius (Rounded Corners)', 'inward-loyalty-rewards-hub' ); ?></label>
								<span id="banner_radius_val" style="font-weight: 700; color: var(--il-primary); font-size: 13px;"><?php echo esc_html( intval( $settings['banner_border_radius'] ?? 6 ) ); ?>px</span>
							</div>
							<input type="range" id="banner_border_radius" name="banner_border_radius" min="0" max="30" step="1" value="<?php echo esc_attr( intval( $settings['banner_border_radius'] ?? 6 ) ); ?>" class="il-range-slider" style="width: 100%;" oninput="document.getElementById('banner_radius_val').innerText = this.value + 'px'; if(window.ilUpdateBannerPreview) window.ilUpdateBannerPreview();" />
						</div>

						<!-- Link Text & URL -->
						<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
							<div class="il-form-group">
								<label for="banner_link_text"><?php esc_html_e( '"Click Here" Link Text', 'inward-loyalty-rewards-hub' ); ?></label>
								<input type="text" id="banner_link_text" name="banner_link_text" value="<?php echo esc_attr( $settings['banner_link_text'] ?? 'Click Here' ); ?>" class="il-form-control" style="width: 100%; font-weight: 600;" oninput="if(window.ilUpdateBannerPreview) window.ilUpdateBannerPreview();" />
							</div>

							<div class="il-form-group">
								<label for="rewards_page_url"><?php esc_html_e( 'Custom Rewards URL (Optional)', 'inward-loyalty-rewards-hub' ); ?></label>
								<input type="url" id="rewards_page_url" name="rewards_page_url" value="<?php echo esc_attr( $settings['rewards_page_url'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Auto: /my-account/redeem-rewards', 'inward-loyalty-rewards-hub' ); ?>" class="il-form-control" style="width: 100%;" />
							</div>
						</div>
						<!-- Real-Time Interactive Live Preview (Compact & Positioned Under Styling Controls) -->
						<div id="il_live_preview_container" style="background: #f8fafc; border: 1px solid var(--il-border, #e2e8f0); border-radius: 8px; padding: 14px 16px; margin-top: 18px;">
							<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; flex-wrap: wrap; gap: 6px;">
								<strong style="font-size: 13px; color: var(--il-text-main); display: flex; align-items: center; gap: 5px;">
									<span class="dashicons dashicons-visibility" style="color: var(--il-primary); font-size: 16px;"></span>
									<?php esc_html_e( 'Live Preview', 'inward-loyalty-rewards-hub' ); ?>
								</strong>
								<span style="font-size: 11px; color: var(--il-text-muted);"><?php esc_html_e( 'Real-time updates', 'inward-loyalty-rewards-hub' ); ?></span>
							</div>

							<!-- Preview Tabs Header -->
							<div style="display: flex; gap: 6px; margin-bottom: 10px; border-bottom: 1px solid #e2e8f0; padding-bottom: 6px;">
								<button type="button" class="il-preview-tab-btn active" data-preview="cart" style="padding: 4px 10px; font-size: 11.5px; font-weight: 700; border-radius: 5px; border: 1px solid var(--il-primary); background: var(--il-primary); color: #fff; cursor: pointer;">
									<?php esc_html_e( 'Cart / Checkout Preview', 'inward-loyalty-rewards-hub' ); ?>
								</button>
								<button type="button" class="il-preview-tab-btn" data-preview="thankyou" style="padding: 4px 10px; font-size: 11.5px; font-weight: 600; border-radius: 5px; border: 1px solid var(--il-border); background: #ffffff; color: var(--il-text-muted); cursor: pointer;">
									<?php esc_html_e( 'Order Received Preview', 'inward-loyalty-rewards-hub' ); ?>
								</button>
							</div>

							<!-- Cart Preview Tab -->
							<div id="il_preview_tab_cart">
								<div id="il_pv_earn_notice" class="il-earn-notice-check" style="margin-bottom: 8px; padding: 6px 12px; font-size: 12px; display: inline-flex; align-items: center; gap: 6px;">
									<span class="il-notice-icon-badge" style="width: 18px; height: 18px; display: flex; align-items: center; justify-content: center;"><svg class="il-check-anim-svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></span>
									<span id="il_pv_earn_notice_text" class="il-notice-text-content" style="font-size: 12px;">Complete your purchase now to earn <strong class="il-highlight-points">20 <?php echo esc_html( $settings['points_label'] ); ?>!</strong></span>
								</div>

								<div id="il_pv_banner_1" class="il-loyalty-banner" style="background-color: <?php echo esc_attr( $settings['banner_bg_color'] ?? '#d31a1a' ); ?>; color: <?php echo esc_attr( $settings['banner_text_color'] ?? '#ffffff' ); ?>; border-radius: <?php echo esc_attr( $settings['banner_border_radius'] ?? 6 ); ?>px; padding: 8px 12px; margin-bottom: 6px; display: flex; align-items: center; gap: 10px;">
									<div class="il-pv-icon-wrap" style="display: flex; align-items: center; flex-shrink: 0;">
										<?php echo Inward_Loyalty_Checkout::get_banner_icon_svg( $settings['banner_icon'] ?? 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									</div>
									<div id="il_pv_banner_1_text" style="flex: 1; font-size: 12px; font-weight: 600; line-height: 1.35;">
										Complete your order and earn 20 points &amp; rewards for a discount on a future purchase
									</div>
								</div>

								<div id="il_pv_banner_2" class="il-loyalty-banner" style="background-color: <?php echo esc_attr( $settings['banner_bg_color'] ?? '#d31a1a' ); ?>; color: <?php echo esc_attr( $settings['banner_text_color'] ?? '#ffffff' ); ?>; border-radius: <?php echo esc_attr( $settings['banner_border_radius'] ?? 6 ); ?>px; padding: 8px 12px; display: flex; align-items: center; gap: 10px;">
									<div class="il-pv-icon-wrap" style="display: flex; align-items: center; flex-shrink: 0;">
										<?php echo Inward_Loyalty_Checkout::get_banner_icon_svg( $settings['banner_icon'] ?? 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									</div>
									<div id="il_pv_banner_2_text" style="flex: 1; font-size: 12px; font-weight: 600; line-height: 1.35;">
										You have 3,841 points earned choose your rewards <a href="#" class="il-banner-link" style="color: <?php echo esc_attr( $settings['banner_text_color'] ?? '#ffffff' ); ?>; font-weight: 700; text-decoration: underline;"><?php echo esc_html( $settings['banner_link_text'] ?? 'Click Here' ); ?></a>
									</div>
								</div>
							</div>

							<!-- Thank You Preview Tab -->
							<div id="il_preview_tab_thankyou" style="display: none;">
								<div id="il_pv_banner_thankyou" class="il-loyalty-banner" style="background-color: <?php echo esc_attr( $settings['banner_bg_color'] ?? '#d31a1a' ); ?>; color: <?php echo esc_attr( $settings['banner_text_color'] ?? '#ffffff' ); ?>; border-radius: <?php echo esc_attr( $settings['banner_border_radius'] ?? 6 ); ?>px; padding: 8px 12px; display: flex; align-items: center; gap: 10px;">
									<div class="il-pv-icon-wrap" style="display: flex; align-items: center; flex-shrink: 0;">
										<?php echo Inward_Loyalty_Checkout::get_banner_icon_svg( $settings['banner_icon'] ?? 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									</div>
									<div id="il_pv_banner_thankyou_text" style="flex: 1; font-size: 12px; font-weight: 600; line-height: 1.35;">
										You have earned 20 points for this order. You have a total of 3,861.
									</div>
								</div>
							</div>
						</div>
					</div>

					<!-- Right Column: Unified Message Templates Manager -->
					<div style="background: #ffffff; border: 1px solid var(--il-border, #e2e8f0); border-radius: 8px; padding: 20px;">
						<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-wrap: wrap; gap: 10px;">
							<h4 style="margin: 0; font-size: 15px; font-weight: 700; color: var(--il-text-main); display: flex; align-items: center; gap: 6px;">
								<span class="dashicons dashicons-editor-textcolor" style="color: var(--il-primary);"></span>
								<?php esc_html_e( 'Message Content & Templates', 'inward-loyalty-rewards-hub' ); ?>
							</h4>
							<div style="display: flex; gap: 8px; align-items: center;">
								<button type="button" id="il_btn_reset_banner_templates" class="button button-link-delete" style="font-size: 12px; text-decoration: none; padding: 4px 8px; color: var(--il-text-muted);" title="<?php esc_attr_e( 'Reset all templates back to default system templates', 'inward-loyalty-rewards-hub' ); ?>">
									<span class="dashicons dashicons-image-rotate" style="font-size: 14px; vertical-align: text-bottom;"></span>
									<?php esc_html_e( 'Reset Defaults', 'inward-loyalty-rewards-hub' ); ?>
								</button>
								<button type="button" id="il_btn_add_banner_template" class="button button-primary" style="font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; padding: 4px 12px;">
									<span class="dashicons dashicons-plus" style="font-size: 16px; line-height: 1.2;"></span>
									<?php esc_html_e( 'Add Template', 'inward-loyalty-rewards-hub' ); ?>
								</button>
							</div>
						</div>

						<!-- Dynamic Variables Helper Bar -->
						<div style="background: #f1f5f9; border-radius: 6px; padding: 8px 12px; margin-bottom: 16px; font-size: 12px; color: var(--il-text-muted); display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
							<strong style="color: var(--il-text-main);"><?php esc_html_e( 'Variables:', 'inward-loyalty-rewards-hub' ); ?></strong>
							<span class="il-var-tag" data-var="{points}" style="background: #ffffff; border: 1px solid #cbd5e1; padding: 2px 6px; border-radius: 4px; font-family: monospace; cursor: pointer;" title="<?php esc_attr_e( 'Click to insert {points}', 'inward-loyalty-rewards-hub' ); ?>">{points}</span>
							<span class="il-var-tag" data-var="{points_label}" style="background: #ffffff; border: 1px solid #cbd5e1; padding: 2px 6px; border-radius: 4px; font-family: monospace; cursor: pointer;" title="<?php esc_attr_e( 'Click to insert {points_label}', 'inward-loyalty-rewards-hub' ); ?>">{points_label}</span>
							<span class="il-var-tag" data-var="{balance}" style="background: #ffffff; border: 1px solid #cbd5e1; padding: 2px 6px; border-radius: 4px; font-family: monospace; cursor: pointer;" title="<?php esc_attr_e( 'Click to insert {balance}', 'inward-loyalty-rewards-hub' ); ?>">{balance}</span>
							<span class="il-var-tag" data-var="{link}" style="background: #ffffff; border: 1px solid #cbd5e1; padding: 2px 6px; border-radius: 4px; font-family: monospace; cursor: pointer;" title="<?php esc_attr_e( 'Click to insert {link}', 'inward-loyalty-rewards-hub' ); ?>">{link}</span>
						</div>

						<!-- Templates Cards Container -->
						<div id="il_banner_templates_list" style="display: flex; flex-direction: column; gap: 14px;">
							<?php 
							$templates = Inward_Loyalty_Settings::get_banner_templates();
							if ( ! empty( $templates ) && is_array( $templates ) ) :
								foreach ( $templates as $idx => $tpl ) :
									$tpl_id       = $tpl['id'] ?? ( 'tpl_' . $idx );
									$tpl_title    = $tpl['title'] ?? ( __( 'Message Template #', 'inward-loyalty-rewards-hub' ) . ( $idx + 1 ) );
									$tpl_location = $tpl['location'] ?? 'cart_checkout_earn';
									$tpl_text     = $tpl['text'] ?? '';
									$tpl_enabled  = ! empty( $tpl['enabled'] );
							?>
								<div class="il-banner-template-card" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; position: relative;">
									<input type="hidden" name="banner_templates[<?php echo esc_attr( $idx ); ?>][id]" value="<?php echo esc_attr( $tpl_id ); ?>" />
									<div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px; flex-wrap: wrap;">
										<span style="font-size: 11px; font-weight: 700; background: #e2e8f0; color: #475569; padding: 3px 7px; border-radius: 4px;">#<?php echo esc_html( $idx + 1 ); ?></span>
										<input type="text" name="banner_templates[<?php echo esc_attr( $idx ); ?>][title]" value="<?php echo esc_attr( $tpl_title ); ?>" placeholder="<?php esc_attr_e( 'Template Name', 'inward-loyalty-rewards-hub' ); ?>" class="il-form-control" style="flex: 1; min-width: 180px; font-weight: 600; font-size: 13px;" />
										<select name="banner_templates[<?php echo esc_attr( $idx ); ?>][location]" class="il-form-control" style="width: auto; font-size: 12px; font-weight: 600;">
											<option value="cart_notice" <?php selected( 'cart_notice', $tpl_location ); ?>><?php esc_html_e( 'Cart Top Notice (Checkmark)', 'inward-loyalty-rewards-hub' ); ?></option>
											<option value="cart_checkout_earn" <?php selected( 'cart_checkout_earn', $tpl_location ); ?>><?php esc_html_e( 'Cart & Checkout Earn Banner', 'inward-loyalty-rewards-hub' ); ?></option>
											<option value="cart_checkout_balance" <?php selected( 'cart_checkout_balance', $tpl_location ); ?>><?php esc_html_e( 'Customer Balance Banner', 'inward-loyalty-rewards-hub' ); ?></option>
											<option value="cart" <?php selected( 'cart', $tpl_location ); ?>><?php esc_html_e( 'Cart Page Only', 'inward-loyalty-rewards-hub' ); ?></option>
											<option value="checkout" <?php selected( 'checkout', $tpl_location ); ?>><?php esc_html_e( 'Checkout Page Only', 'inward-loyalty-rewards-hub' ); ?></option>
											<option value="thankyou" <?php selected( 'thankyou', $tpl_location ); ?>><?php esc_html_e( 'Thank You Page Only', 'inward-loyalty-rewards-hub' ); ?></option>
											<option value="all" <?php selected( 'all', $tpl_location ); ?>><?php esc_html_e( 'All Banner Locations', 'inward-loyalty-rewards-hub' ); ?></option>
										</select>
										<label style="display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 600; cursor: pointer; color: var(--il-text-body);">
											<input type="checkbox" name="banner_templates[<?php echo esc_attr( $idx ); ?>][enabled]" value="1" <?php checked( true, $tpl_enabled ); ?> />
											<?php esc_html_e( 'Active', 'inward-loyalty-rewards-hub' ); ?>
										</label>
										<button type="button" class="il-btn-remove-template button-link-delete" style="color: #ef4444; background: none; border: none; cursor: pointer; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 2px;" title="<?php esc_attr_e( 'Delete this template', 'inward-loyalty-rewards-hub' ); ?>">
											<span class="dashicons dashicons-trash" style="font-size: 16px;"></span>
										</button>
									</div>
									<div>
										<input type="text" name="banner_templates[<?php echo esc_attr( $idx ); ?>][text]" value="<?php echo esc_attr( $tpl_text ); ?>" placeholder="<?php esc_attr_e( 'Message text with variables e.g. Complete your order to earn {points} {points_label}!', 'inward-loyalty-rewards-hub' ); ?>" class="il-form-control il-template-text-input" style="width: 100%; font-size: 13px;" oninput="if(window.ilUpdateBannerPreview) window.ilUpdateBannerPreview();" />
									</div>
								</div>
							<?php 
								endforeach;
							endif;
							?>
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- Form Submit Action Footer Bar -->
		<div class="il-filter-bar" style="margin-bottom: 24px; display: flex; align-items: center; gap: 14px;">
			<button type="submit" id="il_btn_save_banners" class="il-hero-btn il-hero-btn-primary">
				<span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Save Banner Changes', 'inward-loyalty-rewards-hub' ); ?>
			</button>
			<span id="il_banners_msg" class="il-submit-msg" style="font-size: 13px; font-weight: 600;"></span>
		</div>
	</form>
</div>


