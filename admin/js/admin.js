/**
 * Inward Loyalty Admin JavaScript
 */
jQuery(document).ready(function($) {
	'use strict';

	var adminObj = (typeof window.inward_loyalty_admin_obj !== 'undefined') ? window.inward_loyalty_admin_obj : ((typeof window.infinity_loyalty_admin_obj !== 'undefined') ? window.infinity_loyalty_admin_obj : ((typeof window.il_admin_obj !== 'undefined') ? window.il_admin_obj : {}));
	var ajaxUrl  = adminObj.ajax_url || (typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php');
	var nonce    = adminObj.nonce || adminObj.il_nonce || '';

	// Dynamic Number Rolling & Progress Bar Animations for Admin Dashboard
	function animateAdminNumbers($scope) {
		var $root = $scope || $(document);
		$root.find('.il-stat-value, .il-vault-metric strong').each(function() {
			var $this = $(this);
			var text = $this.text().trim();
			var match = text.match(/([0-9,]+(\.[0-9]{2})?)/);
			if (!match) return;
			var rawNumberStr = match[1].replace(/,/g, '');
			var targetVal = parseFloat(rawNumberStr);
			if (isNaN(targetVal) || targetVal <= 0) return;

			var isDecimal = text.indexOf('.') !== -1;
			var prefix = text.substring(0, match.index);
			var suffix = text.substring(match.index + match[1].length);

			$({ countNum: 0 }).animate({ countNum: targetVal }, {
				duration: 750,
				easing: 'swing',
				step: function() {
					var val = isDecimal ? this.countNum.toFixed(2) : Math.floor(this.countNum).toLocaleString();
					$this.html(prefix + val + suffix);
				},
				complete: function() {
					var finalFormatted = isDecimal ? targetVal.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) : targetVal.toLocaleString();
					$this.html(prefix + finalFormatted + suffix);
				}
			});
		});
	}

	function animateAdminProgressBar() {
		$('.il-progress-bar-fill').each(function() {
			var $bar = $(this);
			var style = $bar.attr('style') || '';
			var match = style.match(/width:\s*([0-9.]+%)/);
			if (match && match[1]) {
				var finalPct = match[1];
				$bar.css('width', '0%');
				setTimeout(function() {
					$bar.css('width', finalPct);
				}, 100);
			}
		});
	}

	// Interactive Mouse Cursor 3D Tilt & Parallax on KPI Cards & Panels
	function initCardTiltAndParallax() {
		$(document).on('mousemove', '.il-stat-card, .il-vault-analytics-panel, .il-panel', function(e) {
			var $card = $(this);
			var offset = $card.offset();
			var cardWidth = $card.outerWidth();
			var cardHeight = $card.outerHeight();
			var mouseX = e.pageX - offset.left;
			var mouseY = e.pageY - offset.top;

			var xPct = (mouseX / cardWidth) - 0.5;
			var yPct = (mouseY / cardHeight) - 0.5;

			var rotateX = (yPct * -10).toFixed(2);
			var rotateY = (xPct * 12).toFixed(2);

			$card.css({
				'transform': 'perspective(700px) rotateX(' + rotateX + 'deg) rotateY(' + rotateY + 'deg) translateY(-4px) scale(1.02)',
				'transition': 'transform 0.08s ease-out, box-shadow 0.2s ease'
			});

			$card.find('.il-stat-icon-wrapper, .il-stat-icon-wrap').css({
				'transform': 'scale(1.12) rotate(' + (xPct * 10) + 'deg)',
				'transition': 'transform 0.08s ease-out'
			});
		});

		$(document).on('mouseleave', '.il-stat-card, .il-vault-analytics-panel, .il-panel', function() {
			var $card = $(this);
			$card.css({
				'transform': 'perspective(700px) rotateX(0deg) rotateY(0deg) translateY(0) scale(1)',
				'transition': 'transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.3s ease'
			});
			$card.find('.il-stat-icon-wrapper, .il-stat-icon-wrap').css({
				'transform': 'scale(1) rotate(0deg)',
				'transition': 'transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1)'
			});
		});
	}

	// Mouse point scrolling & viewport reveal
	function initScrollObserver() {
		if ('IntersectionObserver' in window) {
			var observer = new IntersectionObserver(function(entries) {
				entries.forEach(function(entry) {
					if (entry.isIntersecting) {
						$(entry.target).addClass('il-in-viewport');
					}
				});
			}, { threshold: 0.15 });

			$('.il-stat-card, .il-panel, .il-table tbody tr, .il-hero-banner').each(function() {
				observer.observe(this);
			});
		}
	}

	initCardTiltAndParallax();
	initScrollObserver();

	animateAdminNumbers();
	animateAdminProgressBar();

	// 1. Settings View Tab Switcher
	function switchSettingsTab(target) {
		if (!target) {
			target = 'general';
		}
		target = target.replace(/^#/, '').replace(/^tab_/, '');
		if (!$('#tab_' + target).length) {
			target = 'general';
		}

		$('.il-tab-btn').removeClass('active');
		$('.il-tab-btn[data-tab="' + target + '"]').addClass('active');

		$('.il-tab-content').hide();
		$('#tab_' + target).fadeIn(180, function() {
			animateAdminNumbers($('#tab_' + target));
		});
	}

	$(document).on('click', '.il-tab-btn', function(e) {
		e.preventDefault();
		var target = $(this).data('tab');
		if (history.pushState) {
			history.pushState(null, null, '#' + target);
		} else {
			window.location.hash = '#' + target;
		}
		switchSettingsTab(target);
	});

	// Auto-activate tab based on URL hash on page load
	if (window.location.hash) {
		switchSettingsTab(window.location.hash);
	}

	// 2. Settings & Banners Form Save Handlers
	$(document).on('submit', '#il_settings_form, #il_banners_form, #Inward_Loyalty_Settings_form, form#Inward_Loyalty_Settings_form', function(e) {
		e.preventDefault();
		var $form = $(this);
		var $btn = $form.find('button[type="submit"]');
		var origBtnHtml = $btn.html();
		var $msg = $form.find('.il-submit-msg').length ? $form.find('.il-submit-msg') : $('#il_settings_msg, #il_banners_msg, #Inward_Loyalty_Settings_msg');

		$btn.prop('disabled', true).text('Saving...');
		$msg.text('');

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'inward_loyalty_admin_save_settings',
				security: nonce,
				form_data: $form.serialize()
			},
			success: function(response) {
				$btn.prop('disabled', false).html(origBtnHtml);
				if (response.success) {
					$msg.css('color', '#15803d').text(response.data.message);
					setTimeout(function() { location.reload(); }, 600);
				} else {
					$msg.css('color', '#b91c1c').text(response.data.message || 'Error saving settings.');
				}
			},
			error: function() {
				$btn.prop('disabled', false).html(origBtnHtml);
				$msg.css('color', '#b91c1c').text('Server communication error.');
			}
		});
	});

	$(document).on('click', '#il_btn_save_banners', function(e) {
		e.preventDefault();
		$('#il_banners_form').trigger('submit');
	});

	// Currency Preset Selector Change Handler
	$('#il_currency_preset').on('change', function() {
		var selected = $(this).val();
		if (selected === 'wc_auto') {
			if (adminObj && adminObj.currency) {
				$('#currency_symbol').val(adminObj.currency);
			} else {
				$('#currency_symbol').val('LKR');
			}
		} else if (selected !== '') {
			$('#currency_symbol').val(selected);
		}
	});

	// 2.1 Banners Real-Time Interactive Live Preview
	var bannerSvgIcons = {
		'star': '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>',
		'star-filled': '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="currentColor" stroke="none" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>',
		'coins': '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="8" r="6"></circle><path d="M18.09 10.37A6 6 0 1 1 10.34 18"></path><path d="M7 6h1v4"></path><path d="M16.7 13.8A4.5 4.5 0 0 0 13.5 13"></path></svg>',
		'diamond': '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12l4 6-10 12L2 9z"></path><path d="M11 3 8 9l4 12 4-12-3-6"></path><path d="M2 9h20"></path></svg>',
		'crown': '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"></path></svg>',
		'fire': '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"></path></svg>',
		'zap': '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>',
		'gift': '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 12 20 22 4 22 4 12"></polyline><rect x="2" y="7" width="20" height="5"></rect><line x1="12" y1="22" x2="12" y2="7"></line><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"></path><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"></path></svg>',
		'trophy': '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path><path d="M4 22h16"></path><path d="M10 14.66V17c0 .55-.45 1-1 1H8c-.55 0-1 .45-1 1v1c0 .55.45 1 1 1h8c.55 0 1-.45 1-1v-1c0-.55-.45-1-1-1h-1c-.55 0-1-.45-1-1v-2.34"></path><path d="M18 4H6v7a6 6 0 0 0 12 0V4z"></path></svg>',
		'medal': '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="6"></circle><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"></path></svg>',
		'badge': '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76z"></path><path d="m9 12 2 2 4-4"></path></svg>',
		'bag': '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>',
		'cart': '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>',
		'tag': '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>',
		'sparkle': '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"></path></svg>',
		'heart': '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>',
		'thumbs-up': '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 10v12"></path><path d="M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h3"></path></svg>',
		'rocket': '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"></path><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"></path><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"></path><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"></path></svg>',
		'percent': '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="5" x2="5" y2="19"></line><circle cx="6.5" cy="6.5" r="2.5"></circle><circle cx="17.5" cy="17.5" r="2.5"></circle></svg>',
		'check-circle': '<svg class="il-banner-star" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>',
		'custom': '',
		'none': ''
	};

	var lastFocusedTemplateInput = null;
	$(document).on('focus', '.il-template-text-input', function() {
		lastFocusedTemplateInput = $(this);
	});

	// Variable tag insertion click handler
	$(document).on('click', '.il-var-tag', function(e) {
		e.preventDefault();
		var variable = $(this).data('var');
		if (lastFocusedTemplateInput && lastFocusedTemplateInput.length) {
			var inputEl = lastFocusedTemplateInput[0];
			var startPos = inputEl.selectionStart || 0;
			var endPos = inputEl.selectionEnd || 0;
			var val = lastFocusedTemplateInput.val();
			lastFocusedTemplateInput.val(val.substring(0, startPos) + variable + val.substring(endPos, val.length));
			inputEl.selectionStart = inputEl.selectionEnd = startPos + variable.length;
			lastFocusedTemplateInput.focus();
		} else {
			var $firstInput = $('#il_banner_templates_list .il-template-text-input').first();
			if ($firstInput.length) {
				$firstInput.val($firstInput.val() + ' ' + variable).focus();
			}
		}
		if (window.ilUpdateBannerPreview) {
			window.ilUpdateBannerPreview();
		}
	});

	window.ilUpdateBannerPreview = function() {
		var bgColor = $('#banner_bg_color').val() || '#d31a1a';
		var textColor = $('#banner_text_color').val() || '#ffffff';
		var radius = parseInt($('#banner_border_radius').val()) || 6;
		var iconKey = $('#banner_icon').val() || 'star';
		var iconSvg = '';
		if (iconKey === 'custom') {
			iconSvg = $('#banner_custom_svg').val() || bannerSvgIcons['star'];
		} else if (iconKey === 'none') {
			iconSvg = '';
		} else {
			iconSvg = (typeof bannerSvgIcons[iconKey] !== 'undefined') ? bannerSvgIcons[iconKey] : bannerSvgIcons['star'];
		}
		var ptsLabel = $('#points_label').val() || 'Inward Points';
		var linkText = $('#banner_link_text').val() || 'Click Here';

		// Clear preview tabs
		$('#il_preview_tab_cart').empty();
		$('#il_preview_tab_thankyou').empty();

		var cartRenderedCount = 0;
		var thankyouRenderedCount = 0;

		$('#il_banner_templates_list .il-banner-template-card').each(function() {
			var isEnabled = $(this).find('input[type="checkbox"]').is(':checked');
			if (!isEnabled) {
				return;
			}
			var tplLoc = $(this).find('select').val() || 'cart_checkout_earn';
			var rawText = $(this).find('.il-template-text-input').val() || '';
			if (!rawText.trim()) {
				return;
			}

			if (tplLoc === 'cart_notice') {
				var formattedNotice = rawText
					.replace(/{points}/g, '<strong class="il-highlight-points">20</strong>')
					.replace(/{points_label}/g, '<strong class="il-highlight-points">' + ptsLabel + '</strong>');

				var noticeHtml = '<div class="il-earn-notice-check" style="margin-bottom: 12px;">' +
					'<span class="il-notice-icon-badge"><svg class="il-check-anim-svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></span>' +
					'<span class="il-notice-text-content">' + formattedNotice + '</span>' +
				'</div>';
				$('#il_preview_tab_cart').prepend(noticeHtml);
				cartRenderedCount++;
			} else {
				var formattedText = rawText
					.replace(/{points}/g, '20')
					.replace(/{points_label}/g, ptsLabel)
					.replace(/{balance}/g, (tplLoc === 'thankyou' ? '3,861' : '3,841'))
					.replace(/{link}/g, '<a href="#" class="il-banner-link" style="color: ' + textColor + '; font-weight: 700; text-decoration: underline;">' + linkText + '</a>');

				var bannerHtml = '<div class="il-loyalty-banner" style="background-color: ' + bgColor + '; color: ' + textColor + '; border-radius: ' + radius + 'px; padding: 12px 18px; margin-bottom: 8px; display: flex; align-items: center; gap: 14px;">' +
					'<div class="il-pv-icon-wrap" style="display: flex; align-items: center; flex-shrink: 0;">' + iconSvg + '</div>' +
					'<div style="flex: 1; font-size: 14px; font-weight: 600; line-height: 1.45;">' + formattedText + '</div>' +
				'</div>';

				if (tplLoc === 'cart_checkout_earn' || tplLoc === 'cart_checkout_balance' || tplLoc === 'cart' || tplLoc === 'checkout' || tplLoc === 'all') {
					$('#il_preview_tab_cart').append(bannerHtml);
					cartRenderedCount++;
				}
				if (tplLoc === 'thankyou' || tplLoc === 'all') {
					$('#il_preview_tab_thankyou').append(bannerHtml);
					thankyouRenderedCount++;
				}
			}
		});

		if (cartRenderedCount === 0) {
			$('#il_preview_tab_cart').html('<p style="color: var(--il-text-muted); font-size: 13px; font-style: italic; margin: 10px 0;">No active banner templates for Cart / Checkout. Click "+ Add Template" above.</p>');
		}
		if (thankyouRenderedCount === 0) {
			$('#il_preview_tab_thankyou').html('<p style="color: var(--il-text-muted); font-size: 13px; font-style: italic; margin: 10px 0;">No active banner templates for Thank You page.</p>');
		}
	};

	function reindexTemplateBadges() {
		$('#il_banner_templates_list .il-banner-template-card').each(function(idx) {
			$(this).find('span:first').text('#' + (idx + 1));
		});
	}

	// Add Banner Template Card
	$(document).on('click', '#il_btn_add_banner_template', function(e) {
		e.preventDefault();
		var nextIdx = $('#il_banner_templates_list .il-banner-template-card').length + '_' + Date.now();
		var uniqueId = 'tpl_' + Date.now();
		var count = $('#il_banner_templates_list .il-banner-template-card').length + 1;
		var cardHtml = '<div class="il-banner-template-card" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; position: relative;">' +
			'<input type="hidden" name="banner_templates[' + nextIdx + '][id]" value="' + uniqueId + '" />' +
			'<div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px; flex-wrap: wrap;">' +
				'<span style="font-size: 11px; font-weight: 700; background: #e2e8f0; color: #475569; padding: 3px 7px; border-radius: 4px;">#' + count + '</span>' +
				'<input type="text" name="banner_templates[' + nextIdx + '][title]" placeholder="Template Name" class="il-form-control" style="flex: 1; min-width: 180px; font-weight: 600; font-size: 13px;" value="Custom Banner #' + count + '" />' +
				'<select name="banner_templates[' + nextIdx + '][location]" class="il-form-control" style="width: auto; font-size: 12px; font-weight: 600;">' +
					'<option value="cart_notice">Cart Top Notice (Checkmark)</option>' +
					'<option value="cart_checkout_earn" selected>Cart & Checkout Earn Banner</option>' +
					'<option value="cart_checkout_balance">Customer Balance Banner</option>' +
					'<option value="cart">Cart Page Only</option>' +
					'<option value="checkout">Checkout Page Only</option>' +
					'<option value="thankyou">Thank You Page Only</option>' +
					'<option value="all">All Banner Locations</option>' +
				'</select>' +
				'<label style="display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 600; cursor: pointer; color: var(--il-text-body);">' +
					'<input type="checkbox" name="banner_templates[' + nextIdx + '][enabled]" value="1" checked /> Active' +
				'</label>' +
				'<button type="button" class="il-btn-remove-template button-link-delete" style="color: #ef4444; background: none; border: none; cursor: pointer; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 2px;" title="Delete this template">' +
					'<span class="dashicons dashicons-trash" style="font-size: 16px;"></span>' +
				'</button>' +
			'</div>' +
			'<div>' +
				'<input type="text" name="banner_templates[' + nextIdx + '][text]" placeholder="Message text with variables e.g. Complete your order to earn {points} {points_label}!" class="il-form-control il-template-text-input" style="width: 100%; font-size: 13px;" value="Complete your order and earn {points} {points_label}!" />' +
			'</div>' +
		'</div>';

		var $newCard = $(cardHtml).hide();
		$('#il_banner_templates_list').append($newCard);
		$newCard.fadeIn(200);
		reindexTemplateBadges();
		$newCard.find('.il-template-text-input').focus();
		if (window.ilUpdateBannerPreview) {
			window.ilUpdateBannerPreview();
		}
	});

	// Remove Banner Template Card
	$(document).on('click', '.il-btn-remove-template', function(e) {
		e.preventDefault();
		if (confirm('Are you sure you want to delete this template?')) {
			$(this).closest('.il-banner-template-card').fadeOut(200, function() {
				$(this).remove();
				reindexTemplateBadges();
				if (window.ilUpdateBannerPreview) {
					window.ilUpdateBannerPreview();
				}
			});
		}
	});

	// Reset Defaults Templates Handler
	$(document).on('click', '#il_btn_reset_banner_templates', function(e) {
		e.preventDefault();
		if (!confirm('Reset all templates back to system defaults? Any custom templates will be replaced.')) {
			return;
		}

		var defaultTemplates = [
			{
				id: 'tpl_cart_notice',
				title: 'Cart Checkmark Notice',
				location: 'cart_notice',
				text: 'Complete your purchase now to earn {points} {points_label}!',
				enabled: true
			},
			{
				id: 'tpl_cart_earn',
				title: 'Promotional Banner 1 (Earn Future Discount)',
				location: 'cart_checkout_earn',
				text: 'Complete your order and earn {points} points & rewards for a discount on a future purchase',
				enabled: true
			},
			{
				id: 'tpl_cart_balance',
				title: 'Promotional Banner 2 (Customer Points Balance)',
				location: 'cart_checkout_balance',
				text: 'You have {balance} points earned choose your rewards {link}',
				enabled: true
			},
			{
				id: 'tpl_thankyou',
				title: 'Order Received (Thank You) Banner',
				location: 'thankyou',
				text: 'You have earned {points} points for this order. You have a total of {balance}.',
				enabled: true
			}
		];

		var newHtml = '';
		$.each(defaultTemplates, function(idx, tpl) {
			newHtml += '<div class="il-banner-template-card" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; position: relative;">' +
				'<input type="hidden" name="banner_templates[' + idx + '][id]" value="' + tpl.id + '" />' +
				'<div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px; flex-wrap: wrap;">' +
					'<span style="font-size: 11px; font-weight: 700; background: #e2e8f0; color: #475569; padding: 3px 7px; border-radius: 4px;">#' + (idx + 1) + '</span>' +
					'<input type="text" name="banner_templates[' + idx + '][title]" value="' + tpl.title + '" class="il-form-control" style="flex: 1; min-width: 180px; font-weight: 600; font-size: 13px;" />' +
					'<select name="banner_templates[' + idx + '][location]" class="il-form-control" style="width: auto; font-size: 12px; font-weight: 600;">' +
						'<option value="cart_notice"' + (tpl.location === 'cart_notice' ? ' selected' : '') + '>Cart Top Notice (Checkmark)</option>' +
						'<option value="cart_checkout_earn"' + (tpl.location === 'cart_checkout_earn' ? ' selected' : '') + '>Cart & Checkout Earn Banner</option>' +
						'<option value="cart_checkout_balance"' + (tpl.location === 'cart_checkout_balance' ? ' selected' : '') + '>Customer Balance Banner</option>' +
						'<option value="cart"' + (tpl.location === 'cart' ? ' selected' : '') + '>Cart Page Only</option>' +
						'<option value="checkout"' + (tpl.location === 'checkout' ? ' selected' : '') + '>Checkout Page Only</option>' +
						'<option value="thankyou"' + (tpl.location === 'thankyou' ? ' selected' : '') + '>Thank You Page Only</option>' +
						'<option value="all"' + (tpl.location === 'all' ? ' selected' : '') + '>All Banner Locations</option>' +
					'</select>' +
					'<label style="display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 600; cursor: pointer; color: var(--il-text-body);">' +
						'<input type="checkbox" name="banner_templates[' + idx + '][enabled]" value="1" checked /> Active' +
					'</label>' +
					'<button type="button" class="il-btn-remove-template button-link-delete" style="color: #ef4444; background: none; border: none; cursor: pointer; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 2px;" title="Delete this template">' +
						'<span class="dashicons dashicons-trash" style="font-size: 16px;"></span>' +
					'</button>' +
				'</div>' +
				'<div>' +
					'<input type="text" name="banner_templates[' + idx + '][text]" value="' + tpl.text + '" class="il-form-control il-template-text-input" style="width: 100%; font-size: 13px;" oninput="if(window.ilUpdateBannerPreview) window.ilUpdateBannerPreview();" />' +
				'</div>' +
			'</div>';
		});

		$('#il_banner_templates_list').html(newHtml);
		if (window.ilUpdateBannerPreview) {
			window.ilUpdateBannerPreview();
		}
	});

	if ($('#il_live_preview_container').length) {
		window.ilUpdateBannerPreview();
	}

	$(document).on('change', '#banner_icon', function() {
		if ($(this).val() === 'custom') {
			$('#il_custom_svg_container').slideDown(150);
		} else {
			$('#il_custom_svg_container').slideUp(150);
		}
	});

	$(document).on('change input', '#banner_icon, #banner_custom_svg, #points_label, #banner_bg_color, #banner_text_color, #banner_border_radius, #banner_link_text, #il_banner_templates_list input, #il_banner_templates_list select', function() {
		if (window.ilUpdateBannerPreview) {
			window.ilUpdateBannerPreview();
		}
	});

	// Preview Tab Switcher
	$(document).on('click', '.il-preview-tab-btn', function(e) {
		e.preventDefault();
		var target = $(this).data('preview');
		$('.il-preview-tab-btn').removeClass('active').css({
			'background': '#f8fafc',
			'color': 'var(--il-text-muted)',
			'border-color': 'var(--il-border)'
		});
		$(this).addClass('active').css({
			'background': 'var(--il-primary)',
			'color': '#fff',
			'border-color': 'var(--il-primary)'
		});

		if (target === 'cart') {
			$('#il_preview_tab_cart').show();
			$('#il_preview_tab_thankyou').hide();
		} else {
			$('#il_preview_tab_cart').hide();
			$('#il_preview_tab_thankyou').show();
		}
	});

	// 3. Adjust Customer Points Modal Controls
	$('.il-btn-adjust').on('click', function() {
		var userId = $(this).data('user-id');
		var userName = $(this).data('user-name');
		var balance = $(this).data('balance');

		$('#modal_user_id').val(userId);
		$('#modal_user_name').text(userName);
		$('#modal_user_balance').text(balance);
		$('#modal_points').val('');
		$('#modal_reason').val('');
		$('#modal_msg').text('');

		$('#il_adjust_modal').css('display', 'flex').hide().fadeIn(200);
	});

	$('#il_modal_close, #il_modal_cancel').on('click', function() {
		$('#il_adjust_modal').fadeOut(150);
	});

	// Close modal on background click
	$('#il_adjust_modal').on('click', function(e) {
		if ($(e.target).hasClass('il-modal-overlay')) {
			$(this).fadeOut(150);
		}
	});

	// Submit Points Adjustment Form
	$('#il_adjust_points_form').on('submit', function(e) {
		e.preventDefault();
		var $form = $(this);
		var $submit = $form.find('button[type="submit"]');
		var $msg = $('#modal_msg');

		$submit.prop('disabled', true).text('Updating...');

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'inward_loyalty_admin_adjust_points',
				security: nonce,
				user_id: $('#modal_user_id').val(),
				points: $('#modal_points').val(),
				action_type: $('#modal_action_type').val(),
				reason: $('#modal_reason').val()
			},
			success: function(response) {
				$submit.prop('disabled', false).text('Save Changes');
				if (response.success) {
					$msg.css('color', '#15803d').text(response.data.message);
					setTimeout(function() {
						location.reload();
					}, 1000);
				} else {
					$msg.css('color', '#b91c1c').text(response.data.message || 'Failed to update points.');
				}
			},
			error: function() {
				$submit.prop('disabled', false).text('Save Changes');
				$msg.css('color', '#b91c1c').text('Network request failed.');
			}
		});
	});



	// 4. Sync WP Database Users and Orders AJAX
	$(document).on('click', '#il_btn_sync_db_data', function(e) {
		e.preventDefault();
		var $btn = $(this);

		if (!confirm('Scan and sync all existing WordPress users and completed WooCommerce orders from the database into Inward Loyalty?')) {
			return;
		}

		$btn.prop('disabled', true).html('<span class="dashicons dashicons-update"></span> Syncing DB Data...');

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'inward_loyalty_admin_sync_database_data',
				security: nonce
			},
			success: function(response) {
				if (response.success) {
					alert(response.data.message || 'Database sync completed successfully!');
					location.reload();
				} else {
					alert(response.data.message || 'Sync failed.');
					$btn.prop('disabled', false).html('<span class="dashicons dashicons-update"></span> Sync WP Database Data');
				}
			},
			error: function() {
				alert('Network communication error.');
				$btn.prop('disabled', false).html('<span class="dashicons dashicons-update"></span> Sync WP Database Data');
			}
		});
	});

	// 5. Initialize Points Performance Chart on Dashboard & Time Period Filter
	if ($('#ilPointsActivityChart').length && typeof Chart !== 'undefined') {
		var chartData = (adminObj && adminObj.chart_data) ? adminObj.chart_data : [];

		var labels = chartData.map(function(item) { return item.label; });
		var earnedData = chartData.map(function(item) { return item.earned; });
		var redeemedData = chartData.map(function(item) { return item.redeemed; });

		var canvasEl = document.getElementById('ilPointsActivityChart');
		if (canvasEl) {
			var ctx = canvasEl.getContext('2d');
			
			var earnedGradient = ctx.createLinearGradient(0, 0, 0, 250);
			earnedGradient.addColorStop(0, 'rgba(79, 70, 229, 0.2)');
			earnedGradient.addColorStop(1, 'rgba(79, 70, 229, 0.0)');

			var redeemedGradient = ctx.createLinearGradient(0, 0, 0, 250);
			redeemedGradient.addColorStop(0, 'rgba(220, 38, 38, 0.2)');
			redeemedGradient.addColorStop(1, 'rgba(220, 38, 38, 0.0)');

			var ilPointsChartInstance = new Chart(ctx, {
				type: 'line',
				data: {
					labels: labels,
					datasets: [
						{
							label: 'Points Issued (Earned)',
							data: earnedData,
							yAxisID: 'y',
							borderColor: '#4f46e5',
							backgroundColor: earnedGradient,
							borderWidth: 2.5,
							fill: true,
							tension: 0.35,
							pointBackgroundColor: '#4f46e5',
							pointBorderColor: '#ffffff',
							pointBorderWidth: 2,
							pointRadius: 4,
							pointHoverRadius: 6
						},
						{
							label: 'Points Redeemed',
							data: redeemedData,
							yAxisID: 'y1',
							borderColor: '#dc2626',
							backgroundColor: redeemedGradient,
							borderWidth: 2.5,
							fill: true,
							tension: 0.35,
							pointBackgroundColor: '#dc2626',
							pointBorderColor: '#ffffff',
							pointBorderWidth: 2,
							pointRadius: 4,
							pointHoverRadius: 6
						}
					]
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					interaction: {
						mode: 'index',
						intersect: false
					},
					plugins: {
						legend: {
							display: true,
							position: 'top',
							align: 'end',
							labels: {
								boxWidth: 10,
								boxHeight: 10,
								usePointStyle: true,
								pointStyle: 'circle',
								padding: 16,
								color: '#475569',
								font: { size: 12, weight: '600' }
							}
						},
						tooltip: {
							backgroundColor: '#0f172a',
							titleFont: { size: 13, weight: 'bold' },
							bodyFont: { size: 12 },
							padding: 12,
							cornerRadius: 10,
							displayColors: true,
							callbacks: {
								label: function(context) {
									var label = context.dataset.label || '';
									var val = context.parsed.y !== null ? context.parsed.y : 0;
									return ' ' + label + ': ' + Number(val).toLocaleString() + ' Pts';
								}
							}
						}
					},
					scales: {
						x: {
							grid: {
								display: false
							},
							ticks: {
								color: '#64748b',
								font: { size: 12, weight: '600' },
								autoSkip: true,
								maxTicksLimit: 10,
								maxRotation: 0
							}
						},
						y: {
							type: 'linear',
							display: true,
							position: 'left',
							beginAtZero: true,
							grid: {
								color: '#f1f5f9'
							},
							ticks: {
								color: '#4f46e5',
								font: { size: 11, weight: '600' },
								callback: function(value) {
									if (value >= 1000000) {
										return (value / 1000000).toLocaleString() + 'M';
									} else if (value >= 1000) {
										return (value / 1000).toLocaleString() + 'k';
									}
									return Number(value).toLocaleString();
								}
							},
							title: {
								display: true,
								text: 'Issued (Pts)',
								color: '#4f46e5',
								font: { size: 11, weight: '700' }
							}
						},
						y1: {
							type: 'linear',
							display: true,
							position: 'right',
							beginAtZero: true,
							grid: {
								drawOnChartArea: false
							},
							ticks: {
								color: '#dc2626',
								font: { size: 11, weight: '600' },
								callback: function(value) {
									if (value >= 1000000) {
										return (value / 1000000).toLocaleString() + 'M';
									} else if (value >= 1000) {
										return (value / 1000).toLocaleString() + 'k';
									}
									return Number(value).toLocaleString();
								}
							},
							title: {
								display: true,
								text: 'Redeemed (Pts)',
								color: '#dc2626',
								font: { size: 11, weight: '700' }
							}
						}
					}
				}
			});

			function fetchChartData(period, startDate, endDate) {
				var $select = $('#il_graph_period_select');
				$select.css('opacity', '0.5');

				$.ajax({
					url: ajaxUrl,
					type: 'POST',
					data: {
						action: 'inward_loyalty_admin_get_chart_data',
						security: nonce,
						period: period,
						start_date: startDate || '',
						end_date: endDate || ''
					},
					success: function(response) {
						$select.css('opacity', '1');
						if (response.success && response.data && response.data.chart_data) {
							var newData = response.data.chart_data;
							ilPointsChartInstance.data.labels = newData.map(function(item) { return item.label; });
							ilPointsChartInstance.data.datasets[0].data = newData.map(function(item) { return item.earned; });
							ilPointsChartInstance.data.datasets[1].data = newData.map(function(item) { return item.redeemed; });
							ilPointsChartInstance.update();
						}
					},
					error: function() {
						$select.css('opacity', '1');
					}
				});
			}

			// Handle Time Period Dropdown Filter Change
			$('#il_graph_period_select').on('change', function() {
				var selectedPeriod = $(this).val();
				if (selectedPeriod === 'custom') {
					$('#il_custom_date_container').css('display', 'inline-flex');
				} else {
					$('#il_custom_date_container').hide();
					fetchChartData(selectedPeriod);
				}
			});

			// Apply Custom Date Range Button Click
			$('#il_btn_apply_custom_date').on('click', function(e) {
				e.preventDefault();
				var startDate = $('#il_graph_start_date').val();
				var endDate   = $('#il_graph_end_date').val();
				if (!startDate || !endDate) {
					alert('Please choose both start and end dates.');
					return;
				}
				fetchChartData('custom', startDate, endDate);
			});
		}
	}

	// 6. Membership Tier CRUD Modal & AJAX Logic
	$(document).on('click', '#il-btn-add-tier', function(e) {
		e.preventDefault();
		e.stopPropagation();
		$('#il-tier-modal-title').html('<span class="dashicons dashicons-awards" style="color: #4f46e5;"></span> Add New Membership Tier');
		$('#il-tier-id').val(0);
		$('#il-tier-name').val('');
		$('#il-tier-min-spend').val('');
		$('#il-tier-min-orders').val('0');
		$('#il-tier-multiplier').val('1.00');
		$('#il-tier-badge-color').val('#4f46e5');
		$('#il-tier-status').val('active');
		$('#il-tier-modal-overlay').css('display', 'flex').hide().fadeIn(200);
	});

	$(document).on('click', '.il-btn-edit-tier', function(e) {
		e.preventDefault();
		e.stopPropagation();
		var id = $(this).data('id');
		var name = $(this).data('name');
		var minSpend = $(this).data('min-spend');
		var multiplier = $(this).data('multiplier');
		var color = $(this).data('color');
		var status = $(this).data('status');

		$('#il-tier-modal-title').html('<span class="dashicons dashicons-edit" style="color: #4f46e5;"></span> Edit Membership Tier');
		$('#il-tier-id').val(id);
		$('#il-tier-name').val(name);
		$('#il-tier-min-spend').val(minSpend);
		$('#il-tier-min-orders').val('0');
		$('#il-tier-multiplier').val(multiplier);
		$('#il-tier-badge-color').val(color);
		$('#il-tier-status').val(status);
		$('#il-tier-modal-overlay').css('display', 'flex').hide().fadeIn(200);
	});

	$(document).on('click', '#il-tier-modal-close, #il-tier-modal-cancel', function(e) {
		e.preventDefault();
		$('#il-tier-modal-overlay').fadeOut(150);
	});

	$(document).on('click', '#il-tier-modal-overlay', function(e) {
		if (e.target.id === 'il-tier-modal-overlay') {
			$(this).fadeOut(150);
		}
	});

	// Submit Save/Update Tier Form
	$(document).on('submit', '#il-tier-modal-form', function(e) {
		e.preventDefault();
		var $submit = $('#il-tier-modal-submit');
		$submit.prop('disabled', true).text('Saving...');

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'inward_loyalty_admin_save_tier',
				security: nonce,
				tier_id: $('#il-tier-id').val(),
				tier_name: $('#il-tier-name').val(),
				min_spend: $('#il-tier-min-spend').val(),
				min_orders: $('#il-tier-min-orders').val(),
				points_multiplier: $('#il-tier-multiplier').val(),
				badge_color: $('#il-tier-badge-color').val(),
				status: $('#il-tier-status').val()
			},
			success: function(response) {
				$submit.prop('disabled', false).text('Save Tier');
				if (response.success) {
					$('#il-tier-modal-overlay').fadeOut(150);
					window.location.hash = '#tiers';
					location.reload();
				} else {
					alert(response.data.message || 'Error saving Tier.');
				}
			},
			error: function() {
				$submit.prop('disabled', false).text('Save Tier');
				alert('Server communication error.');
			}
		});
	});

	// Delete Tier Handler
	$(document).on('click', '.il-btn-delete-tier', function(e) {
		e.preventDefault();
		e.stopPropagation();
		var tierId = $(this).data('id');
		var tierName = $(this).data('name');

		if (confirm('Are you sure you want to delete the "' + tierName + '" tier? Any assigned customers will be reassigned to the nearest active tier.')) {
			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					action: 'inward_loyalty_admin_delete_tier',
					security: nonce,
					tier_id: tierId
				},
				success: function(response) {
					if (response.success) {
						window.location.hash = '#tiers';
						location.reload();
					} else {
						alert(response.data.message || 'Error deleting Tier.');
					}
				},
				error: function() {
					alert('Server communication error.');
				}
			});
		}
	});

	// 7. Custom Earning Rule CRUD Modal & AJAX Logic
	$(document).on('click', '#il-btn-add-rule', function(e) {
		e.preventDefault();
		e.stopPropagation();
		$('#il-rule-modal-title').html('<span class="dashicons dashicons-tag" style="color: #4f46e5;"></span> Add Custom Earning Rule');
		$('#il-rule-id').val(0);
		$('#il-rule-title').val('');
		$('#il-rule-points').val('10');
		$('#il-rule-category').val('custom');
		$('#il-rule-desc').val('');
		$('#il-rule-status').val('active');
		$('#il-rule-modal-overlay').css('display', 'flex').hide().fadeIn(200);
	});

	$(document).on('click', '.il-btn-edit-rule', function(e) {
		e.preventDefault();
		e.stopPropagation();
		var id = $(this).data('id');
		var title = $(this).data('title');
		var points = $(this).data('points');
		var category = $(this).data('category');
		var desc = $(this).data('desc');
		var status = $(this).data('status');

		$('#il-rule-modal-title').html('<span class="dashicons dashicons-edit" style="color: #4f46e5;"></span> Edit Earning Rule');
		$('#il-rule-id').val(id);
		$('#il-rule-title').val(title);
		$('#il-rule-points').val(points);
		$('#il-rule-category').val(category);
		$('#il-rule-desc').val(desc);
		$('#il-rule-status').val(status);
		$('#il-rule-modal-overlay').css('display', 'flex').hide().fadeIn(200);
	});

	$(document).on('click', '#il-rule-modal-close, #il-rule-modal-cancel', function(e) {
		e.preventDefault();
		$('#il-rule-modal-overlay').fadeOut(150);
	});

	$(document).on('click', '#il-rule-modal-overlay', function(e) {
		if (e.target.id === 'il-rule-modal-overlay') {
			$(this).fadeOut(150);
		}
	});

	// Submit Save/Update Rule Form
	$(document).on('submit', '#il-rule-modal-form', function(e) {
		e.preventDefault();
		var $submit = $('#il-rule-modal-submit');
		$submit.prop('disabled', true).text('Saving...');

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'inward_loyalty_admin_save_custom_rule',
				security: nonce,
				rule_id: $('#il-rule-id').val(),
				title: $('#il-rule-title').val(),
				points: $('#il-rule-points').val(),
				category: $('#il-rule-category').val(),
				desc: $('#il-rule-desc').val(),
				status: $('#il-rule-status').val()
			},
			success: function(response) {
				$submit.prop('disabled', false).text('Save Rule');
				if (response.success) {
					$('#il-rule-modal-overlay').fadeOut(150);
					location.reload();
				} else {
					alert(response.data.message || 'Error saving Earning Rule.');
				}
			},
			error: function() {
				$submit.prop('disabled', false).text('Save Rule');
				alert('Server communication error.');
			}
		});
	});

	// Delete Custom Rule Handler
	$(document).on('click', '.il-btn-delete-rule', function(e) {
		e.preventDefault();
		e.stopPropagation();
		var ruleId = $(this).data('id');
		var ruleTitle = $(this).data('title');

		if (confirm('Are you sure you want to delete the "' + ruleTitle + '" earning rule?')) {
			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					action: 'inward_loyalty_admin_delete_custom_rule',
					security: nonce,
					rule_id: ruleId
				},
				success: function(response) {
					if (response.success) {
						location.reload();
					} else {
						alert(response.data.message || 'Error deleting Earning Rule.');
					}
				},
				error: function() {
					alert('Server communication error.');
				}
			});
		}
	});

	// 7. Featured Reward Vouchers Catalog CRUD Handlers
	$(document).on('click', '#il-btn-add-reward', function(e) {
		e.preventDefault();
		e.stopPropagation();

		$('#il-reward-modal-title').html('<span class="dashicons dashicons-tickets-alt" style="color: #4f46e5;"></span> Add New Reward Voucher');
		$('#il-reward-id').val(0);
		$('#il-reward-title').val('');
		$('#il-reward-points').val(250);
		$('#il-reward-type').val('fixed_discount');
		$('#il-reward-discount').val(250);
		$('#il-reward-desc').val('');
		$('#il-reward-status').val('active');
		$('#il-reward-modal-submit').text('Save Voucher');

		$('#il-reward-modal-overlay').css('display', 'flex').hide().fadeIn(200);
	});

	$(document).on('click', '.il-btn-edit-reward', function(e) {
		e.preventDefault();
		e.stopPropagation();

		var $btn = $(this);
		$('#il-reward-modal-title').html('<span class="dashicons dashicons-tickets-alt" style="color: #4f46e5;"></span> Edit Reward Voucher');
		$('#il-reward-id').val($btn.data('id'));
		$('#il-reward-title').val($btn.data('title'));
		$('#il-reward-points').val($btn.data('points'));
		$('#il-reward-type').val($btn.data('type'));
		$('#il-reward-discount').val($btn.data('discount'));
		$('#il-reward-desc').val($btn.data('desc'));
		$('#il-reward-status').val($btn.data('status'));
		$('#il-reward-modal-submit').text('Update Voucher');

		$('#il-reward-modal-overlay').css('display', 'flex').hide().fadeIn(200);
	});

	$(document).on('click', '#il-reward-modal-close, #il-reward-modal-cancel', function(e) {
		e.preventDefault();
		e.stopPropagation();
		$('#il-reward-modal-overlay').fadeOut(150);
	});

	$(document).on('click', '#il-reward-modal-overlay', function(e) {
		if ($(e.target).is('#il-reward-modal-overlay')) {
			$('#il-reward-modal-overlay').fadeOut(150);
		}
	});

	$(document).on('submit', '#il-reward-modal-form', function(e) {
		e.preventDefault();
		e.stopPropagation();

		var $submit = $('#il-reward-modal-submit');
		$submit.prop('disabled', true).text('Saving...');

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'inward_loyalty_admin_save_reward',
				security: nonce,
				reward_id: $('#il-reward-id').val(),
				title: $('#il-reward-title').val(),
				points_required: $('#il-reward-points').val(),
				reward_type: $('#il-reward-type').val(),
				discount_value: $('#il-reward-discount').val(),
				description: $('#il-reward-desc').val(),
				status: $('#il-reward-status').val()
			},
			success: function(response) {
				$submit.prop('disabled', false).text('Save Voucher');
				if (response.success) {
					$('#il-reward-modal-overlay').fadeOut(150);
					window.location.hash = '#rewards';
					location.reload();
				} else {
					alert(response.data.message || 'Error saving Reward Voucher.');
				}
			},
			error: function() {
				$submit.prop('disabled', false).text('Save Voucher');
				alert('Server communication error.');
			}
		});
	});

	$(document).on('click', '.il-btn-delete-reward', function(e) {
		e.preventDefault();
		e.stopPropagation();

		var rewardId = $(this).data('id');
		var $row = $('#il-reward-row-' + rewardId);
		var rewardTitle = $row.find('strong').text().trim() || 'this reward voucher';

		if (confirm('Are you sure you want to delete "' + rewardTitle + '"?')) {
			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					action: 'inward_loyalty_admin_delete_reward',
					security: nonce,
					reward_id: rewardId
				},
				success: function(response) {
					if (response.success) {
						window.location.hash = '#rewards';
						location.reload();
					} else {
						alert(response.data.message || 'Error deleting Reward Voucher.');
					}
				},
				error: function() {
					alert('Server communication error.');
				}
			});
		}
	});

	// 8. Wipe Database on Uninstall Confirmation ("yes" verification)
	$(document).on('click', '#il_delete_data_on_uninstall', function(e) {
		var $checkbox = $(this);
		if ($checkbox.is(':checked')) {
			// Do not allow checking automatically without typing 'yes'
			$checkbox.prop('checked', false);

			// Open custom confirmation modal
			$('#il-wipe-confirm-input').val('').css('border-color', '#cbd5e1');
			$('#il-wipe-error-msg').hide();
			$('#il-wipe-confirm-modal-overlay').css('display', 'flex').hide().fadeIn(200, function() {
				$('#il-wipe-confirm-input').focus();
			});
		}
	});

	function handleWipeConfirmation() {
		var inputVal = $('#il-wipe-confirm-input').val().trim().toLowerCase();
		if (inputVal === 'yes') {
			$('#il_delete_data_on_uninstall').prop('checked', true);
			$('#il-wipe-confirm-modal-overlay').fadeOut(150);
		} else {
			$('#il-wipe-error-msg').show();
			$('#il-wipe-confirm-input').css('border-color', '#dc2626').focus();
		}
	}

	$(document).on('click', '#il-wipe-modal-confirm', function(e) {
		e.preventDefault();
		handleWipeConfirmation();
	});

	$(document).on('keyup', '#il-wipe-confirm-input', function(e) {
		$('#il-wipe-error-msg').hide();
		$(this).css('border-color', '#cbd5e1');
		if (e.key === 'Enter' || e.keyCode === 13) {
			e.preventDefault();
			handleWipeConfirmation();
		}
	});

	$(document).on('click', '#il-wipe-modal-close, #il-wipe-modal-cancel', function(e) {
		e.preventDefault();
		$('#il_delete_data_on_uninstall').prop('checked', false);
		$('#il-wipe-confirm-modal-overlay').fadeOut(150);
	});

	$(document).on('click', '#il-wipe-confirm-modal-overlay', function(e) {
		if (e.target.id === 'il-wipe-confirm-modal-overlay') {
			$('#il_delete_data_on_uninstall').prop('checked', false);
			$(this).fadeOut(150);
		}
	});
});


