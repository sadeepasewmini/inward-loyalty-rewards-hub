<?php
/**
 * Admin Settings & Tiers View - Modern Enterprise SaaS Look.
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
$tiers    = Inward_Loyalty_Admin_Settings::get_tiers();
$rewards  = Inward_Loyalty_Rewards::get_rewards( 'all' );
?>

<div class="il-settings-view">
	<!-- Page Header Strip -->
	<div class="il-hero-banner il-settings-hero">
		<div class="il-hero-text">
			<h2>
				<span class="dashicons dashicons-admin-generic"></span>
				<?php esc_html_e( 'Loyalty Settings & Configuration', 'inward-loyalty-rewards-hub' ); ?>
			</h2>
			<p><?php esc_html_e( 'Customize earning rates, redemption ratios, currency branding, and tier multiplier bonuses for your WooCommerce store.', 'inward-loyalty-rewards-hub' ); ?></p>
		</div>
	</div>

	<!-- Navigation Tabs Bar -->
	<div class="il-settings-tabs-wrap">
		<div class="il-settings-tabs">
			<button type="button" class="il-tab-btn active" data-tab="general">
				<span class="dashicons dashicons-admin-settings"></span>
				<span><?php esc_html_e( 'General Rules & Branding', 'inward-loyalty-rewards-hub' ); ?></span>
			</button>
			<button type="button" class="il-tab-btn" data-tab="tiers">
				<span class="dashicons dashicons-awards"></span>
				<span><?php esc_html_e( 'Membership Tiers', 'inward-loyalty-rewards-hub' ); ?></span>
			</button>
			<button type="button" class="il-tab-btn" data-tab="rewards">
				<span class="dashicons dashicons-tickets-alt"></span>
				<span><?php esc_html_e( 'Reward Vouchers Catalog', 'inward-loyalty-rewards-hub' ); ?></span>
			</button>
		</div>
	</div>

	<!-- Tab 1: General Settings Form -->
	<div id="tab_general" class="il-tab-content active">
		<form id="il_settings_form" method="post" action="">
			<?php wp_nonce_field( 'inward_loyalty_save_settings_action', 'inward_loyalty_settings_nonce' ); ?>
			<input type="hidden" name="inward_loyalty_settings_form_submitted" value="1" />
			<div class="il-settings-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; margin-bottom: 20px;">
				
				<!-- Card 1: Points Earning Rules -->
				<div class="il-panel">
					<div class="il-panel-header">
						<h3>
							<span class="dashicons dashicons-money-alt" style="color: var(--il-primary);"></span>
							<?php esc_html_e( 'Points Earning Configuration', 'inward-loyalty-rewards-hub' ); ?>
						</h3>
					</div>
					<div class="il-panel-body">
						<div class="il-form-group">
							<label for="earn_ratio_amount">
								<?php esc_html_e( 'Spend Threshold', 'inward-loyalty-rewards-hub' ); ?> (<?php echo esc_html( $settings['currency_symbol'] ); ?>)
							</label>
							<input type="number" id="earn_ratio_amount" name="earn_ratio_amount" value="<?php echo esc_attr( $settings['earn_ratio_amount'] ); ?>" min="1" step="1" class="il-form-control" style="width: 100%;" />
							<p style="margin: 4px 0 0 0; font-size: 11px; color: var(--il-text-muted);"><?php esc_html_e( 'Monetary spend required to earn points.', 'inward-loyalty-rewards-hub' ); ?></p>
						</div>

						<div class="il-form-group">
							<label for="earn_ratio_points">
								<?php esc_html_e( 'Points Awarded Per Threshold', 'inward-loyalty-rewards-hub' ); ?>
							</label>
							<input type="number" id="earn_ratio_points" name="earn_ratio_points" value="<?php echo esc_attr( $settings['earn_ratio_points'] ); ?>" min="1" step="1" class="il-form-control" style="width: 100%;" />
							<p style="margin: 4px 0 0 0; font-size: 11px; color: var(--il-text-muted);"><?php esc_html_e( 'Number of points earned for every spend threshold reached.', 'inward-loyalty-rewards-hub' ); ?></p>
						</div>

						<div style="background: #f0fdf4; border: 1px solid #dcfce7; padding: 10px 14px; border-radius: 8px; color: #15803d; font-size: 12px; line-height: 1.4;">
							<strong><?php esc_html_e( 'Calculation Rule:', 'inward-loyalty-rewards-hub' ); ?></strong> <?php esc_html_e( 'Points are calculated automatically on the net product subtotal. Shipping charges are excluded.', 'inward-loyalty-rewards-hub' ); ?>
						</div>
					</div>
				</div>

				<!-- Card 2: Points Redemption Rules -->
				<div class="il-panel">
					<div class="il-panel-header">
						<h3>
							<span class="dashicons dashicons-cart" style="color: var(--il-primary);"></span>
							<?php esc_html_e( 'Redemption & Unlock Rules', 'inward-loyalty-rewards-hub' ); ?>
						</h3>
					</div>
					<div class="il-panel-body">
						<div class="il-form-group">
							<label for="redemption_ratio_points">
								<?php esc_html_e( 'Redemption Ratio (Points per discount unit)', 'inward-loyalty-rewards-hub' ); ?>
							</label>
							<input type="number" id="redemption_ratio_points" name="redemption_ratio_points" value="<?php echo esc_attr( $settings['redemption_ratio_points'] ); ?>" min="1" step="0.1" class="il-form-control" style="width: 100%;" />
							<p style="margin: 4px 0 0 0; font-size: 11px; color: var(--il-text-muted);"><?php esc_html_e( 'Points required for 1 unit of currency discount.', 'inward-loyalty-rewards-hub' ); ?></p>
						</div>

						<div class="il-form-group">
							<label for="min_points_to_redeem">
								<?php esc_html_e( 'Minimum Points Unlock Threshold', 'inward-loyalty-rewards-hub' ); ?>
							</label>
							<input type="number" id="min_points_to_redeem" name="min_points_to_redeem" value="<?php echo esc_attr( $settings['min_points_to_redeem'] ); ?>" min="0" step="10" class="il-form-control" style="width: 100%;" />
							<p style="margin: 4px 0 0 0; font-size: 11px; color: var(--il-text-muted);"><?php esc_html_e( 'Minimum points balance required before checkout redemption unlocks.', 'inward-loyalty-rewards-hub' ); ?></p>
						</div>

						<div class="il-form-group" style="margin-bottom: 0;">
							<label for="max_points_per_order">
								<?php esc_html_e( 'Maximum Points Allowed Per Order', 'inward-loyalty-rewards-hub' ); ?>
							</label>
							<input type="number" id="max_points_per_order" name="max_points_per_order" value="<?php echo esc_attr( $settings['max_points_per_order'] ); ?>" min="0" step="100" class="il-form-control" style="width: 100%;" />
							<p style="margin: 4px 0 0 0; font-size: 11px; color: var(--il-text-muted);"><?php esc_html_e( 'Cap the maximum points a customer can apply per checkout (0 for no limit).', 'inward-loyalty-rewards-hub' ); ?></p>
						</div>
					</div>
				</div>

				<!-- Card 3: Branding & Labels -->
				<div class="il-panel">
					<div class="il-panel-header">
						<h3>
							<span class="dashicons dashicons-admin-appearance" style="color: var(--il-primary);"></span>
							<?php esc_html_e( 'Branding & Currency', 'inward-loyalty-rewards-hub' ); ?>
						</h3>
					</div>
					<div class="il-panel-body">
						<div class="il-form-group">
							<label for="points_label">
								<?php esc_html_e( 'Points Custom Name Label', 'inward-loyalty-rewards-hub' ); ?>
							</label>
							<input type="text" id="points_label" name="points_label" value="<?php echo esc_attr( $settings['points_label'] ); ?>" class="il-form-control" style="width: 100%;" />
							<p style="margin: 4px 0 0 0; font-size: 11px; color: var(--il-text-muted);"><?php esc_html_e( 'Displayed on My Account, Cart, and Checkout.', 'inward-loyalty-rewards-hub' ); ?></p>
						</div>

						<div class="il-form-group">
							<label for="currency_symbol">
								<?php esc_html_e( 'Currency Symbol / Type', 'inward-loyalty-rewards-hub' ); ?>
							</label>
							<div style="display: flex; gap: 8px; flex-wrap: wrap;">
								<select id="il_currency_preset" class="il-filter-select" style="min-width: 180px;">
									<option value=""><?php esc_html_e( '-- Quick Preset --', 'inward-loyalty-rewards-hub' ); ?></option>
									<option value="LKR" <?php selected( 'LKR', $settings['currency_symbol'] ); ?>>LKR - Sri Lankan Rupee (LKR)</option>
									<option value="$" <?php selected( '$', $settings['currency_symbol'] ); ?>>$ - US Dollar ($)</option>
									<option value="€" <?php selected( '€', $settings['currency_symbol'] ); ?>>€ - Euro (€)</option>
									<option value="£" <?php selected( '£', $settings['currency_symbol'] ); ?>>£ - British Pound (£)</option>
									<option value="₹" <?php selected( '₹', $settings['currency_symbol'] ); ?>>₹ - Indian Rupee (₹)</option>
									<option value="A$" <?php selected( 'A$', $settings['currency_symbol'] ); ?>>A$ - Australian Dollar (A$)</option>
									<option value="C$" <?php selected( 'C$', $settings['currency_symbol'] ); ?>>C$ - Canadian Dollar (C$)</option>
									<option value="د.إ" <?php selected( 'د.إ', $settings['currency_symbol'] ); ?>>د.إ - UAE Dirham (AED)</option>
									<option value="﷼" <?php selected( '﷼', $settings['currency_symbol'] ); ?>>﷼ - Saudi Riyal (SAR)</option>
									<?php if ( function_exists( 'get_woocommerce_currency_symbol' ) ) : ?>
										<option value="wc_auto"><?php esc_html_e( 'Sync Store Currency', 'inward-loyalty-rewards-hub' ); ?> (<?php echo esc_attr( get_woocommerce_currency_symbol() ); ?>)</option>
									<?php endif; ?>
								</select>

								<input type="text" id="currency_symbol" name="currency_symbol" value="<?php echo esc_attr( $settings['currency_symbol'] ); ?>" class="il-form-control" placeholder="<?php esc_attr_e( 'e.g. LKR, $, €', 'inward-loyalty-rewards-hub' ); ?>" style="flex: 1; min-width: 100px; font-weight: 700;" />
							</div>
						</div>

						<div style="display: flex; flex-direction: column; gap: 10px; margin-top: 14px;">
							<label style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: var(--il-text-body); cursor: pointer;">
								<input type="checkbox" name="enable_tiers" value="1" <?php checked( 1, $settings['enable_tiers'] ); ?> style="width: 16px; height: 16px;" />
								<?php esc_html_e( 'Enable Multi-Tier Membership Bonuses', 'inward-loyalty-rewards-hub' ); ?>
							</label>

							<label style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: #b91c1c; cursor: pointer;">
								<input type="checkbox" id="il_delete_data_on_uninstall" name="delete_data_on_uninstall" value="1" <?php checked( 1, $settings['delete_data_on_uninstall'] ); ?> style="width: 16px; height: 16px;" />
								<?php esc_html_e( 'Wipe database tables on plugin uninstall', 'inward-loyalty-rewards-hub' ); ?>
							</label>
						</div>
					</div>
				</div>
			</div>

			<!-- Form Submit Action -->
			<div class="il-filter-bar" style="margin-bottom: 24px; display: flex; align-items: center; gap: 14px;">
				<button type="submit" class="il-hero-btn il-hero-btn-primary">
					<span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Save All Settings', 'inward-loyalty-rewards-hub' ); ?>
				</button>
				<span id="il_settings_msg" class="il-submit-msg" style="font-size: 13px; font-weight: 600;"></span>
			</div>
		</form>

		<!-- Card 5: Custom Store Earning Rules & Promos -->
		<div class="il-panel" style="margin-bottom: 24px;">
			<div class="il-panel-header">
				<h3>
					<span class="dashicons dashicons-tag" style="color: var(--il-primary);"></span>
					<?php esc_html_e( 'Custom Store Earning Rules & Promos', 'inward-loyalty-rewards-hub' ); ?>
				</h3>
				<button type="button" id="il-btn-add-rule" class="il-hero-btn il-hero-btn-primary">
					<span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Add Earning Rule', 'inward-loyalty-rewards-hub' ); ?>
				</button>
			</div>
			<div class="il-panel-body p-0">
				<div class="il-table-responsive">
					<table class="il-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Rule Title', 'inward-loyalty-rewards-hub' ); ?></th>
								<th><?php esc_html_e( 'Points Awarded', 'inward-loyalty-rewards-hub' ); ?></th>
								<th><?php esc_html_e( 'Category', 'inward-loyalty-rewards-hub' ); ?></th>
								<th><?php esc_html_e( 'Description', 'inward-loyalty-rewards-hub' ); ?></th>
								<th style="text-align: center;"><?php esc_html_e( 'Status', 'inward-loyalty-rewards-hub' ); ?></th>
								<th style="text-align: center;"><?php esc_html_e( 'Actions', 'inward-loyalty-rewards-hub' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php
							$custom_rules = isset( $settings['custom_rules'] ) && is_array( $settings['custom_rules'] ) ? $settings['custom_rules'] : array();
							if ( ! empty( $custom_rules ) ) :
								foreach ( $custom_rules as $rule ) :
									$cat_lower = strtolower( $rule['category'] ?? 'custom' );
									?>
									<tr>
										<td>
											<strong style="color: var(--il-text-main); font-weight: 600; font-size: 13px;"><?php echo esc_html( $rule['title'] ); ?></strong>
										</td>
										<td>
											<span class="il-points-pill positive">
												+<?php echo esc_html( number_format( intval( $rule['points'] ) ) ); ?> <?php echo esc_html( $settings['points_label'] ); ?>
											</span>
										</td>
										<td>
											<span class="il-type-badge il-badge-primary">
												<?php echo esc_html( ucfirst( $rule['category'] ) ); ?>
											</span>
										</td>
										<td style="color: var(--il-text-muted); font-size: 13px;">
											<?php echo esc_html( $rule['desc'] ); ?>
										</td>
										<td style="text-align: center;">
											<span class="il-type-badge <?php echo 'active' === $rule['status'] ? 'il-badge-success' : 'il-badge-muted'; ?>">
												<?php echo esc_html( strtoupper( $rule['status'] ) ); ?>
											</span>
										</td>
										<td style="text-align: center;">
											<div style="display: flex; align-items: center; justify-content: center; gap: 6px;">
												<button type="button" class="il-btn-edit-rule il-hero-btn il-hero-btn-secondary" 
													data-id="<?php echo esc_attr( $rule['id'] ); ?>"
													data-title="<?php echo esc_attr( $rule['title'] ); ?>"
													data-points="<?php echo esc_attr( $rule['points'] ); ?>"
													data-category="<?php echo esc_attr( $rule['category'] ); ?>"
													data-desc="<?php echo esc_attr( $rule['desc'] ); ?>"
													data-status="<?php echo esc_attr( $rule['status'] ); ?>"
													style="padding: 4px 8px; font-size: 12px;">
													<span class="dashicons dashicons-edit" style="font-size: 13px; width: 13px; height: 13px; line-height: 13px;"></span> <?php esc_html_e( 'Edit', 'inward-loyalty-rewards-hub' ); ?>
												</button>
												<button type="button" class="il-btn-delete-rule il-hero-btn" 
													data-id="<?php echo esc_attr( $rule['id'] ); ?>"
													data-title="<?php echo esc_attr( $rule['title'] ); ?>"
													style="padding: 4px 8px; font-size: 12px; background: #fef2f2; color: #dc2626 !important; border: 1px solid #fee2e2;">
													<span class="dashicons dashicons-trash" style="font-size: 13px; width: 13px; height: 13px; line-height: 13px;"></span> <?php esc_html_e( 'Delete', 'inward-loyalty-rewards-hub' ); ?>
												</button>
											</div>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php else : ?>
								<tr>
									<td colspan="6" style="padding: 24px; text-align: center; color: var(--il-text-muted);"><?php esc_html_e( 'No custom earning rules created yet.', 'inward-loyalty-rewards-hub' ); ?></td>
								</tr>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div> <!-- /#tab_general -->

	<!-- Add / Edit Custom Earning Rule Modal Dialog -->
	<div id="il-rule-modal-overlay" class="il-modal-overlay" style="display: none;">
		<div class="il-modal">
			<div class="il-modal-header">
				<h3 id="il-rule-modal-title">
					<span class="dashicons dashicons-tag" style="color: var(--il-primary);"></span>
					<?php esc_html_e( 'Add Custom Earning Rule', 'inward-loyalty-rewards-hub' ); ?>
				</h3>
				<button type="button" id="il-rule-modal-close" class="il-modal-close">&times;</button>
			</div>

			<form id="il-rule-modal-form">
				<div class="il-modal-body">
					<input type="hidden" id="il-rule-id" name="rule_id" value="0">

					<div class="il-form-group">
						<label><?php esc_html_e( 'Rule Title *', 'inward-loyalty-rewards-hub' ); ?></label>
						<input type="text" id="il-rule-title" name="title" placeholder="<?php esc_attr_e( 'e.g. Birthday Bonus Points', 'inward-loyalty-rewards-hub' ); ?>" required class="il-form-control" style="width: 100%;">
					</div>

					<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;" class="il-form-group">
						<div>
							<label><?php esc_html_e( 'Points Awarded *', 'inward-loyalty-rewards-hub' ); ?></label>
							<input type="number" step="1" min="1" id="il-rule-points" name="points" placeholder="50" required class="il-form-control" style="width: 100%;">
						</div>
						<div>
							<label><?php esc_html_e( 'Category', 'inward-loyalty-rewards-hub' ); ?></label>
							<select id="il-rule-category" name="category" class="il-form-control" style="width: 100%;">
								<option value="review"><?php esc_html_e( 'Product Review', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="video"><?php esc_html_e( 'Video Link Boost', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="gift"><?php esc_html_e( 'Signup / Gift Bonus', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="star"><?php esc_html_e( 'Star Milestone', 'inward-loyalty-rewards-hub' ); ?></option>
								<option value="custom"><?php esc_html_e( 'Custom Event Promo', 'inward-loyalty-rewards-hub' ); ?></option>
							</select>
						</div>
					</div>

					<div class="il-form-group">
						<label><?php esc_html_e( 'Description / Subtext', 'inward-loyalty-rewards-hub' ); ?></label>
						<input type="text" id="il-rule-desc" name="desc" placeholder="<?php esc_attr_e( 'Short description...', 'inward-loyalty-rewards-hub' ); ?>" class="il-form-control" style="width: 100%;">
					</div>

					<div class="il-form-group" style="margin-bottom: 0;">
						<label><?php esc_html_e( 'Status', 'inward-loyalty-rewards-hub' ); ?></label>
						<select id="il-rule-status" name="status" class="il-form-control" style="width: 100%;">
							<option value="active"><?php esc_html_e( 'Active', 'inward-loyalty-rewards-hub' ); ?></option>
							<option value="inactive"><?php esc_html_e( 'Inactive', 'inward-loyalty-rewards-hub' ); ?></option>
						</select>
					</div>
				</div>

				<div class="il-modal-footer">
					<button type="button" id="il-rule-modal-cancel" class="il-hero-btn il-hero-btn-secondary"><?php esc_html_e( 'Cancel', 'inward-loyalty-rewards-hub' ); ?></button>
					<button type="submit" id="il-rule-modal-submit" class="il-hero-btn il-hero-btn-primary"><?php esc_html_e( 'Save Rule', 'inward-loyalty-rewards-hub' ); ?></button>
				</div>
			</form>
		</div>
	</div>

	<!-- Tab 2: Configured Membership Tiers -->
	<div id="tab_tiers" class="il-tab-content" style="display: none;">
		<?php
		$max_multiplier = 1.0;
		foreach ( $tiers as $t ) {
			if ( floatval( $t->points_multiplier ) > $max_multiplier ) {
				$max_multiplier = floatval( $t->points_multiplier );
			}
		}
		?>
		
		<!-- Tier Progression Cards Grid -->
		<div class="il-tier-cards-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px;">
			<?php foreach ( $tiers as $index => $tier ) : ?>
				<div class="il-tier-card" style="background: #ffffff; border-radius: var(--il-radius); border: 1px solid var(--il-border); border-top: 3px solid <?php echo esc_attr( $tier->badge_color ); ?>; padding: 18px; box-shadow: var(--il-shadow); display: flex; flex-direction: column; justify-content: space-between;">
					<div>
						<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
							<span class="il-badge" style="background-color: <?php echo esc_attr( $tier->badge_color ); ?>;">
								<?php echo esc_html( $tier->name ); ?>
							</span>
							<span style="font-size: 11px; font-weight: 600; color: var(--il-text-muted);">Tier #<?php echo esc_html( $index + 1 ); ?></span>
						</div>
						<div>
							<span style="font-size: 11px; color: var(--il-text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; display: block;"><?php esc_html_e( 'Min Spend Requirement', 'inward-loyalty-rewards-hub' ); ?></span>
							<strong style="font-size: 20px; font-weight: 800; color: var(--il-text-main); display: block; margin-top: 2px;">
								<?php echo esc_html( $settings['currency_symbol'] ); ?> <?php echo esc_html( number_format( $tier->min_spend ) ); ?>
							</strong>
						</div>
					</div>

					<div style="margin-top: 16px; padding-top: 12px; border-top: 1px solid var(--il-border-subtle); display: flex; align-items: center; justify-content: space-between; gap: 8px;">
						<span class="il-points-pill positive">
							<?php echo esc_html( $tier->points_multiplier ); ?>x Multiplier
						</span>
						<button type="button" class="il-btn-edit-tier il-hero-btn il-hero-btn-secondary" 
							data-id="<?php echo esc_attr( $tier->id ); ?>"
							data-name="<?php echo esc_attr( $tier->name ); ?>"
							data-min-spend="<?php echo esc_attr( $tier->min_spend ); ?>"
							data-multiplier="<?php echo esc_attr( $tier->points_multiplier ); ?>"
							data-color="<?php echo esc_attr( $tier->badge_color ); ?>"
							data-status="<?php echo esc_attr( $tier->status ); ?>"
							style="padding: 4px 8px; font-size: 11px;">
							<span class="dashicons dashicons-edit" style="font-size: 13px; width: 13px; height: 13px; line-height: 13px;"></span>
						</button>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<!-- Membership Tiers Table Panel -->
		<div class="il-panel" style="margin-bottom: 24px;">
			<div class="il-panel-header">
				<div>
					<h3>
						<span class="dashicons dashicons-awards" style="color: var(--il-primary);"></span>
						<?php esc_html_e( 'Membership Tier Multiplier Matrix', 'inward-loyalty-rewards-hub' ); ?>
					</h3>
				</div>
				<button type="button" id="il-btn-add-tier" class="il-hero-btn il-hero-btn-primary">
					<span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Add New Tier', 'inward-loyalty-rewards-hub' ); ?>
				</button>
			</div>
			<div class="il-panel-body p-0">
				<div class="il-table-responsive">
					<table class="il-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Tier Name', 'inward-loyalty-rewards-hub' ); ?></th>
								<th><?php esc_html_e( 'Min Spend Threshold', 'inward-loyalty-rewards-hub' ); ?></th>
								<th><?php esc_html_e( 'Earn Multiplier', 'inward-loyalty-rewards-hub' ); ?></th>
								<th><?php esc_html_e( 'Badge Color', 'inward-loyalty-rewards-hub' ); ?></th>
								<th style="text-align: center;"><?php esc_html_e( 'Status', 'inward-loyalty-rewards-hub' ); ?></th>
								<th style="text-align: center;"><?php esc_html_e( 'Actions', 'inward-loyalty-rewards-hub' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $tiers as $tier ) : ?>
								<tr>
									<td>
										<span class="il-badge" style="background-color: <?php echo esc_attr( $tier->badge_color ); ?>;">
											<?php echo esc_html( $tier->name ); ?>
										</span>
									</td>
									<td>
										<strong style="color: var(--il-text-main); font-weight: 700; font-size: 13px;"><?php echo esc_html( $settings['currency_symbol'] ); ?> <?php echo esc_html( number_format( $tier->min_spend, 2 ) ); ?></strong>
									</td>
									<td>
										<span class="il-points-pill positive">
											<?php echo esc_html( $tier->points_multiplier ); ?>x Multiplier
										</span>
									</td>
									<td>
										<div style="display: flex; align-items: center; gap: 6px;">
											<span style="width: 14px; height: 14px; border-radius: 50%; background-color: <?php echo esc_attr( $tier->badge_color ); ?>; border: 1px solid rgba(0,0,0,0.15);"></span>
											<code style="background: var(--il-bg-subtle); padding: 2px 6px; border-radius: 4px; font-size: 11px; color: var(--il-text-body);"><?php echo esc_html( $tier->badge_color ); ?></code>
										</div>
									</td>
									<td style="text-align: center;">
										<span class="il-type-badge <?php echo 'active' === $tier->status ? 'il-badge-success' : 'il-badge-muted'; ?>"><?php echo esc_html( strtoupper( $tier->status ) ); ?></span>
									</td>
									<td style="text-align: center;">
										<div style="display: flex; align-items: center; justify-content: center; gap: 6px;">
											<button type="button" class="il-btn-edit-tier il-hero-btn il-hero-btn-secondary" 
												data-id="<?php echo esc_attr( $tier->id ); ?>"
												data-name="<?php echo esc_attr( $tier->name ); ?>"
												data-min-spend="<?php echo esc_attr( $tier->min_spend ); ?>"
												data-multiplier="<?php echo esc_attr( $tier->points_multiplier ); ?>"
												data-color="<?php echo esc_attr( $tier->badge_color ); ?>"
												data-status="<?php echo esc_attr( $tier->status ); ?>"
												style="padding: 4px 8px; font-size: 12px;">
												<span class="dashicons dashicons-edit" style="font-size: 13px; width: 13px; height: 13px; line-height: 13px;"></span> <?php esc_html_e( 'Edit', 'inward-loyalty-rewards-hub' ); ?>
											</button>
											<?php if ( count( $tiers ) > 1 ) : ?>
												<button type="button" class="il-btn-delete-tier il-hero-btn" 
													data-id="<?php echo esc_attr( $tier->id ); ?>"
													data-name="<?php echo esc_attr( $tier->name ); ?>"
													style="padding: 4px 8px; font-size: 12px; background: #fef2f2; color: #dc2626 !important; border: 1px solid #fee2e2;">
													<span class="dashicons dashicons-trash" style="font-size: 13px; width: 13px; height: 13px; line-height: 13px;"></span> <?php esc_html_e( 'Delete', 'inward-loyalty-rewards-hub' ); ?>
												</button>
											<?php endif; ?>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>

	<!-- Tab 3: Featured Reward Vouchers Catalog CRUD -->
	<div id="tab_rewards" class="il-tab-content" style="display: none;">
		<div class="il-panel" style="margin-bottom: 24px;">
			<div class="il-panel-header">
				<div>
					<h3>
						<span class="dashicons dashicons-tickets-alt" style="color: var(--il-primary);"></span>
						<?php esc_html_e( 'Reward Vouchers Catalog', 'inward-loyalty-rewards-hub' ); ?>
					</h3>
				</div>
				<button type="button" id="il-btn-add-reward" class="il-hero-btn il-hero-btn-primary">
					<span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Add Reward Voucher', 'inward-loyalty-rewards-hub' ); ?>
				</button>
			</div>

			<div class="il-panel-body p-0">
				<div class="il-table-responsive">
					<table class="il-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Voucher Title', 'inward-loyalty-rewards-hub' ); ?></th>
								<th style="text-align: center; white-space: nowrap;"><?php esc_html_e( 'Points Cost', 'inward-loyalty-rewards-hub' ); ?></th>
								<th style="white-space: nowrap;"><?php esc_html_e( 'Reward Type', 'inward-loyalty-rewards-hub' ); ?></th>
								<th style="white-space: nowrap;"><?php esc_html_e( 'Discount Value', 'inward-loyalty-rewards-hub' ); ?></th>
								<th><?php esc_html_e( 'Description', 'inward-loyalty-rewards-hub' ); ?></th>
								<th style="text-align: center; white-space: nowrap;"><?php esc_html_e( 'Status', 'inward-loyalty-rewards-hub' ); ?></th>
								<th style="text-align: center; white-space: nowrap;"><?php esc_html_e( 'Actions', 'inward-loyalty-rewards-hub' ); ?></th>
							</tr>
						</thead>
						<tbody id="il-rewards-table-body">
							<?php if ( ! empty( $rewards ) ) : ?>
								<?php foreach ( $rewards as $reward ) : 
									$type_label = __( 'Fixed Discount', 'inward-loyalty-rewards-hub' );
									if ( 'percent_discount' === $reward->reward_type ) {
										$type_label = __( 'Percentage OFF (%)', 'inward-loyalty-rewards-hub' );
									} elseif ( 'free_shipping' === $reward->reward_type ) {
										$type_label = __( 'Free Express Shipping', 'inward-loyalty-rewards-hub' );
									}
								?>
									<tr id="il-reward-row-<?php echo esc_attr( $reward->id ); ?>">
										<td>
											<strong style="font-size: 13px; color: var(--il-text-main); font-weight: 600; display: block;"><?php echo esc_html( $reward->title ); ?></strong>
										</td>
										<td style="text-align: center; white-space: nowrap;">
											<span class="il-badge-balance">
												<?php echo number_format( $reward->points_required ); ?> Pts
											</span>
										</td>
										<td>
											<span class="il-type-badge il-badge-primary"><?php echo esc_html( $type_label ); ?></span>
										</td>
										<td style="font-weight: 700; color: #15803d; font-size: 13px;">
											<?php 
											if ( 'percent_discount' === $reward->reward_type ) {
												echo esc_html( $reward->discount_value ) . '% OFF';
											} elseif ( 'free_shipping' === $reward->reward_type ) {
												esc_html_e( 'Free Shipping', 'inward-loyalty-rewards-hub' );
											} else {
												echo esc_html( $settings['currency_symbol'] ) . ' ' . number_format( $reward->discount_value, 2 ) . ' OFF';
											}
											?>
										</td>
										<td style="font-size: 13px; color: var(--il-text-muted);">
											<?php echo esc_html( $reward->description ); ?>
										</td>
										<td style="text-align: center;">
											<span class="il-type-badge <?php echo 'active' === $reward->status ? 'il-badge-success' : 'il-badge-muted'; ?>">
												<?php echo esc_html( strtoupper( $reward->status ) ); ?>
											</span>
										</td>
										<td style="text-align: center;">
											<div style="display: flex; gap: 6px; justify-content: center; align-items: center;">
												<button type="button" class="il-btn-edit-reward il-hero-btn il-hero-btn-secondary" 
													data-id="<?php echo esc_attr( $reward->id ); ?>"
													data-title="<?php echo esc_attr( $reward->title ); ?>"
													data-points="<?php echo esc_attr( $reward->points_required ); ?>"
													data-type="<?php echo esc_attr( $reward->reward_type ); ?>"
													data-discount="<?php echo esc_attr( $reward->discount_value ); ?>"
													data-desc="<?php echo esc_attr( $reward->description ); ?>"
													data-status="<?php echo esc_attr( $reward->status ); ?>"
													style="padding: 4px 8px; font-size: 12px;">
													<span class="dashicons dashicons-edit" style="font-size: 13px; width: 13px; height: 13px; line-height: 13px;"></span> <?php esc_html_e( 'Edit', 'inward-loyalty-rewards-hub' ); ?>
												</button>
												<button type="button" class="il-btn-delete-reward il-hero-btn" data-id="<?php echo esc_attr( $reward->id ); ?>" style="padding: 4px 8px; font-size: 12px; background: #fef2f2; color: #dc2626 !important; border: 1px solid #fee2e2;">
													<span class="dashicons dashicons-trash" style="font-size: 13px; width: 13px; height: 13px; line-height: 13px;"></span> <?php esc_html_e( 'Delete', 'inward-loyalty-rewards-hub' ); ?>
												</button>
											</div>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php else : ?>
								<tr>
									<td colspan="7" style="padding: 30px; text-align: center; color: var(--il-text-muted);">
										<?php esc_html_e( 'No reward vouchers configured yet. Click "Add Reward Voucher" to create one.', 'inward-loyalty-rewards-hub' ); ?>
									</td>
								</tr>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</div>

<!-- Add / Edit Tier Modal Dialog -->
<div id="il-tier-modal-overlay" class="il-modal-overlay" style="display: none;">
	<div class="il-modal">
		<div class="il-modal-header">
			<h3 id="il-tier-modal-title">
				<span class="dashicons dashicons-awards" style="color: var(--il-primary);"></span>
				<?php esc_html_e( 'Add Membership Tier', 'inward-loyalty-rewards-hub' ); ?>
			</h3>
			<button type="button" id="il-tier-modal-close" class="il-modal-close">&times;</button>
		</div>

		<form id="il-tier-modal-form">
			<div class="il-modal-body">
				<input type="hidden" id="il-tier-id" name="tier_id" value="0">
				<input type="hidden" id="il-tier-min-orders" name="min_orders" value="0">

				<div class="il-form-group">
					<label><?php esc_html_e( 'Tier Name *', 'inward-loyalty-rewards-hub' ); ?></label>
					<input type="text" id="il-tier-name" name="tier_name" placeholder="<?php esc_attr_e( 'e.g. Diamond VIP', 'inward-loyalty-rewards-hub' ); ?>" required class="il-form-control" style="width: 100%;">
				</div>

				<div class="il-form-group">
					<label><?php esc_html_e( 'Min Spend Threshold', 'inward-loyalty-rewards-hub' ); ?> (<?php echo esc_html( $settings['currency_symbol'] ); ?>) *</label>
					<input type="number" step="0.01" min="0" id="il-tier-min-spend" name="min_spend" placeholder="50000" required class="il-form-control" style="width: 100%;">
				</div>

				<div class="il-form-group">
					<label><?php esc_html_e( 'Points Multiplier *', 'inward-loyalty-rewards-hub' ); ?></label>
					<input type="number" step="0.05" min="0.1" id="il-tier-multiplier" name="points_multiplier" placeholder="2.50" required class="il-form-control" style="width: 100%;">
				</div>

				<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;" class="il-form-group">
					<div>
						<label><?php esc_html_e( 'Badge Color *', 'inward-loyalty-rewards-hub' ); ?></label>
						<input type="color" id="il-tier-badge-color" name="badge_color" value="#4f46e5" class="il-form-control" style="width: 100%; height: 38px; padding: 2px; cursor: pointer;">
					</div>
					<div>
						<label><?php esc_html_e( 'Status', 'inward-loyalty-rewards-hub' ); ?></label>
						<select id="il-tier-status" name="status" class="il-form-control" style="width: 100%;">
							<option value="active"><?php esc_html_e( 'Active', 'inward-loyalty-rewards-hub' ); ?></option>
							<option value="inactive"><?php esc_html_e( 'Inactive', 'inward-loyalty-rewards-hub' ); ?></option>
						</select>
					</div>
				</div>
			</div>

			<div class="il-modal-footer">
				<button type="button" id="il-tier-modal-cancel" class="il-hero-btn il-hero-btn-secondary"><?php esc_html_e( 'Cancel', 'inward-loyalty-rewards-hub' ); ?></button>
				<button type="submit" id="il-tier-modal-submit" class="il-hero-btn il-hero-btn-primary"><?php esc_html_e( 'Save Tier', 'inward-loyalty-rewards-hub' ); ?></button>
			</div>
		</form>
	</div>
</div>

<!-- Add / Edit Reward Voucher Modal Dialog -->
<div id="il-reward-modal-overlay" class="il-modal-overlay" style="display: none;">
	<div class="il-modal" style="max-width: 520px;">
		<div class="il-modal-header">
			<h3 id="il-reward-modal-title">
				<span class="dashicons dashicons-tickets-alt" style="color: var(--il-primary);"></span>
				<?php esc_html_e( 'Add Reward Voucher', 'inward-loyalty-rewards-hub' ); ?>
			</h3>
			<button type="button" id="il-reward-modal-close" class="il-modal-close">&times;</button>
		</div>

		<form id="il-reward-modal-form">
			<div class="il-modal-body">
				<input type="hidden" id="il-reward-id" name="reward_id" value="0">

				<div class="il-form-group">
					<label><?php esc_html_e( 'Voucher Title *', 'inward-loyalty-rewards-hub' ); ?></label>
					<input type="text" id="il-reward-title" name="title" placeholder="<?php esc_attr_e( 'e.g. LKR 250 Starter Voucher', 'inward-loyalty-rewards-hub' ); ?>" required class="il-form-control" style="width: 100%;">
				</div>

				<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;" class="il-form-group">
					<div>
						<label><?php esc_html_e( 'Points Required *', 'inward-loyalty-rewards-hub' ); ?></label>
						<input type="number" step="1" min="1" id="il-reward-points" name="points_required" placeholder="250" required class="il-form-control" style="width: 100%;">
					</div>
					<div>
						<label><?php esc_html_e( 'Reward Type *', 'inward-loyalty-rewards-hub' ); ?></label>
						<select id="il-reward-type" name="reward_type" class="il-form-control" style="width: 100%;">
							<option value="fixed_discount"><?php esc_html_e( 'Fixed Discount', 'inward-loyalty-rewards-hub' ); ?></option>
							<option value="percent_discount"><?php esc_html_e( 'Percentage Discount (%)', 'inward-loyalty-rewards-hub' ); ?></option>
							<option value="free_shipping"><?php esc_html_e( 'Free Shipping', 'inward-loyalty-rewards-hub' ); ?></option>
						</select>
					</div>
				</div>

				<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;" class="il-form-group">
					<div>
						<label><?php esc_html_e( 'Discount Value', 'inward-loyalty-rewards-hub' ); ?></label>
						<input type="number" step="0.01" min="0" id="il-reward-discount" name="discount_value" placeholder="250.00" class="il-form-control" style="width: 100%;">
					</div>
					<div>
						<label><?php esc_html_e( 'Status', 'inward-loyalty-rewards-hub' ); ?></label>
						<select id="il-reward-status" name="status" class="il-form-control" style="width: 100%;">
							<option value="active"><?php esc_html_e( 'Active', 'inward-loyalty-rewards-hub' ); ?></option>
							<option value="inactive"><?php esc_html_e( 'Inactive', 'inward-loyalty-rewards-hub' ); ?></option>
						</select>
					</div>
				</div>

				<div class="il-form-group" style="margin-bottom: 0;">
					<label><?php esc_html_e( 'Description', 'inward-loyalty-rewards-hub' ); ?></label>
					<textarea id="il-reward-desc" name="description" rows="2" placeholder="<?php esc_attr_e( 'Short description displayed on customer catalog card...', 'inward-loyalty-rewards-hub' ); ?>" class="il-form-control" style="width: 100%; resize: vertical;"></textarea>
				</div>
			</div>

			<div class="il-modal-footer">
				<button type="button" id="il-reward-modal-cancel" class="il-hero-btn il-hero-btn-secondary"><?php esc_html_e( 'Cancel', 'inward-loyalty-rewards-hub' ); ?></button>
				<button type="submit" id="il-reward-modal-submit" class="il-hero-btn il-hero-btn-primary"><?php esc_html_e( 'Save Voucher', 'inward-loyalty-rewards-hub' ); ?></button>
			</div>
		</form>
	</div>
</div>

<!-- Wipe Database Confirmation Modal Dialog -->
<div id="il-wipe-confirm-modal-overlay" class="il-modal-overlay" style="display: none;">
	<div class="il-modal" style="max-width: 480px;">
		<div class="il-modal-header" style="border-bottom-color: #fee2e2; background: #fff5f5;">
			<h3 style="color: #b91c1c; display: flex; align-items: center; gap: 8px;">
				<span class="dashicons dashicons-warning" style="color: #dc2626; font-size: 22px;"></span>
				<?php esc_html_e( 'Confirm Permanent Data Wipe', 'inward-loyalty-rewards-hub' ); ?>
			</h3>
			<button type="button" id="il-wipe-modal-close" class="il-modal-close">&times;</button>
		</div>

		<div class="il-modal-body">
			<div style="background: #fef2f2; border: 1px solid #fee2e2; border-radius: 8px; padding: 12px 14px; margin-bottom: 16px;">
				<p style="margin: 0; color: #991b1b; font-size: 13px; line-height: 1.5; font-weight: 500;">
					<?php esc_html_e( 'Warning: Enabling this will permanently delete all loyalty tables, customer points balances, transaction logs, tiers, and rewards whenever this plugin is uninstalled.', 'inward-loyalty-rewards-hub' ); ?>
				</p>
			</div>

			<div class="il-form-group" style="margin-bottom: 0;">
				<label for="il-wipe-confirm-input" style="display: block; font-size: 13px; font-weight: 700; color: var(--il-text-main); margin-bottom: 8px;">
					<?php esc_html_e( 'Type "yes" in the box below to enable this option:', 'inward-loyalty-rewards-hub' ); ?>
				</label>
				<input type="text" id="il-wipe-confirm-input" placeholder="yes" autocomplete="off" class="il-form-control" style="width: 100%; font-size: 15px; font-weight: 700; text-align: center; border: 2px solid #cbd5e1; letter-spacing: 0.05em;" />
				<p id="il-wipe-error-msg" style="display: none; margin: 6px 0 0 0; color: #dc2626; font-size: 12px; font-weight: 600; text-align: center;">
					<?php esc_html_e( 'Please type "yes" to confirm.', 'inward-loyalty-rewards-hub' ); ?>
				</p>
			</div>
		</div>

		<div class="il-modal-footer">
			<button type="button" id="il-wipe-modal-cancel" class="il-hero-btn il-hero-btn-secondary"><?php esc_html_e( 'Cancel', 'inward-loyalty-rewards-hub' ); ?></button>
			<button type="button" id="il-wipe-modal-confirm" class="il-hero-btn" style="background: #dc2626; color: #ffffff; border: 1px solid #b91c1c;">
				<span class="dashicons dashicons-trash" style="font-size: 14px; width: 14px; height: 14px; line-height: 14px;"></span>
				<?php esc_html_e( 'Confirm & Enable Wipe', 'inward-loyalty-rewards-hub' ); ?>
			</button>
		</div>
	</div>
</div>



