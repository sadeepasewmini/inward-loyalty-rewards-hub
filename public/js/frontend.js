/**
 * Inward Loyalty Frontend JavaScript - Premium Interactive Modals & AJAX
 *
 * @package Inward_Loyalty_Rewards_Hub
 */

jQuery(document).ready(function($) {
	'use strict';

	// 0. Standalone Loyalty Points Page Tab Switcher
	$(document).on('click', '.il-frontend-tabs .il-sub-tab-btn', function(e) {
		e.preventDefault();
		var target = $(this).data('tab');
		$('.il-frontend-tabs .il-sub-tab-btn').removeClass('active');
		$(this).addClass('active');

		$('.il-fe-tab-content').hide();
		$('#il_tab_' + target).fadeIn(180, function() {
			animateNumbers();
			animateProgressBar();
		});

		if (history.pushState) {
			history.pushState(null, null, '#' + target);
		}
	});

	// Auto-activate frontend tab based on URL hash if present
	if (window.location.hash && $('.il-frontend-tabs').length) {
		var hashTarget = window.location.hash.replace('#', '').replace('il_tab_', '');
		var $targetBtn = $('.il-frontend-tabs .il-sub-tab-btn[data-tab="' + hashTarget + '"]');
		if ($targetBtn.length) {
			$targetBtn.trigger('click');
		}
	}

	// Smooth Number Counter & Progress Bar Animations
	function animateNumbers($scope) {
		var $root = $scope || $(document);
		$root.find('.il-balance-number, .il-stat-val, .il-sum-val').each(function() {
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
				duration: 700,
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

	function animateProgressBar() {
		$('.il-progress-bar').each(function() {
			var $bar = $(this);
			var targetPct = $bar.attr('data-pct');
			if (!targetPct) {
				var style = $bar.attr('style') || '';
				var match = style.match(/width:\s*([0-9.]+%)/);
				if (match && match[1]) {
					targetPct = parseInt(match[1], 10);
				}
			}
			if (targetPct !== undefined && targetPct !== null) {
				$bar.css('width', '0%');
				setTimeout(function() {
					$bar.css('width', targetPct + '%');
				}, 100);
			}
		});
	}

	// Interactive Mouse Cursor 3D Tilt & Parallax on KPI Cards & Boxes
	function initFrontendCardTilt() {
		$(document).on('mousemove', '.il-stat-card, .il-overview-balance-box, .il-reward-box, .il-rule-item, .il-tier-col, .il-guest-step-item', function(e) {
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
				'transform': 'perspective(700px) rotateX(' + rotateX + 'deg) rotateY(' + rotateY + 'deg) translateY(-4px) scale(1.025)',
				'transition': 'transform 0.08s ease-out, box-shadow 0.2s ease'
			});

			$card.find('.il-stat-icon, .il-reward-icon-box, .il-avatar-initials, .il-step-number, .il-rule-num').css({
				'transform': 'scale(1.1) rotate(' + (xPct * 8) + 'deg)',
				'transition': 'transform 0.08s ease-out'
			});
		});

		$(document).on('mouseleave', '.il-stat-card, .il-overview-balance-box, .il-reward-box, .il-rule-item, .il-tier-col, .il-guest-step-item', function() {
			var $card = $(this);
			$card.css({
				'transform': 'perspective(700px) rotateX(0deg) rotateY(0deg) translateY(0) scale(1)',
				'transition': 'transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.3s ease'
			});
			$card.find('.il-stat-icon, .il-reward-icon-box, .il-avatar-initials, .il-step-number, .il-rule-num').css({
				'transform': 'scale(1) rotate(0deg)',
				'transition': 'transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1)'
			});
		});
	}

	initFrontendCardTilt();

	animateNumbers();
	animateProgressBar();

	// Helper functions to safely get localized variables or DOM fallbacks
	function getFrontendObj() {
		return (typeof window.inward_loyalty_frontend_obj !== 'undefined') ? window.inward_loyalty_frontend_obj : ((typeof window.infinity_loyalty_frontend_obj !== 'undefined') ? window.infinity_loyalty_frontend_obj : ((typeof window.il_frontend_obj !== 'undefined') ? window.il_frontend_obj : {}));
	}

	function getAjaxUrl() {
		var feObj = getFrontendObj();
		if (feObj && feObj.ajax_url) {
			return feObj.ajax_url;
		}
		return $('#il_ajax_url_field').val() || (typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php');
	}

	function getNonce() {
		var feObj = getFrontendObj();
		if (feObj && feObj.nonce) {
			return feObj.nonce;
		}
		if (feObj && feObj.il_nonce) {
			return feObj.il_nonce;
		}
		return $('#il_nonce_field').val() || '';
	}

	function getRedemptionRatio() {
		var feObj = getFrontendObj();
		if (feObj && feObj.redemption_ratio) {
			return parseFloat(feObj.redemption_ratio) || 1;
		}
		var ratio = parseFloat($('#il_redemption_ratio_field').val());
		return ratio > 0 ? ratio : 1;
	}

	function getCurrencySymbol() {
		var feObj = getFrontendObj();
		if (feObj && feObj.currency) {
			return feObj.currency;
		}
		return 'LKR';
	}

	// Custom Modal Dialog Popup Handlers (Always attached to body for full viewport centering)
	function ensureModalExists() {
		var $modal = $('#il_custom_modal');
		if ($modal.length === 0) {
			var modalHtml = '<div id="il_custom_modal" class="il-modal-overlay" style="display: none;">' +
				'<div class="il-modal-card">' +
					'<div class="il-modal-icon-wrap" id="il_modal_icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg></div>' +
					'<h3 class="il-modal-title" id="il_modal_title">Confirm Action</h3>' +
					'<p class="il-modal-message" id="il_modal_msg">Are you sure you want to proceed?</p>' +
					'<div class="il-modal-actions">' +
						'<button type="button" id="il_modal_btn_cancel" class="il-btn il-btn-secondary">Cancel</button>' +
						'<button type="button" id="il_modal_btn_confirm" class="il-btn il-btn-primary">Confirm</button>' +
					'</div>' +
				'</div>' +
			'</div>';
			$('body').append(modalHtml);
		} else if (!$modal.parent().is('body')) {
			$modal.appendTo('body');
		}
	}

	function closeModal() {
		var $modals = $('#il_custom_modal, #il_voucher_success_modal');
		$modals.stop(true, true).fadeOut(150, function() {
			$modals.removeClass('il-modal-open').css('display', 'none');
		});
	}

	// Global delegated listeners for Modal Close / Cancel / Backdrop / Escape Key
	$(document).on('click', '#il_modal_btn_cancel, #il_v_modal_btn_close', function(e) {
		e.preventDefault();
		e.stopPropagation();
		closeModal();
	});

	$(document).on('click', '.il-modal-overlay', function(e) {
		if ($(e.target).hasClass('il-modal-overlay')) {
			e.preventDefault();
			e.stopPropagation();
			closeModal();
		}
	});

	$(document).on('keydown', function(e) {
		if (e.key === 'Escape' || e.keyCode === 27) {
			closeModal();
		}
	});

	function showCustomConfirm(options, onConfirm) {
		ensureModalExists();
		var $modal = $('#il_custom_modal');
		$('#il_modal_title').html(options.title || 'Confirm Action');
		$('#il_modal_msg').html(options.message || 'Are you sure you want to proceed?');
		$('#il_modal_btn_confirm').html(options.confirmText || 'Proceed');
		$('#il_modal_btn_cancel').html(options.cancelText || 'Cancel').show();

		$modal.addClass('il-modal-open').hide().stop(true, true).fadeIn(200);

		$('#il_modal_btn_confirm').off('click').on('click', function(e) {
			e.preventDefault();
			e.stopPropagation();
			closeModal();
			if (typeof onConfirm === 'function') {
				onConfirm();
			}
		});
	}

	function showCustomAlert(title, message) {
		ensureModalExists();
		var $modal = $('#il_custom_modal');
		$('#il_modal_title').html(title || 'Notice');
		$('#il_modal_msg').html(message || '');
		$('#il_modal_btn_confirm').html('OK');
		$('#il_modal_btn_cancel').hide();

		$modal.addClass('il-modal-open').hide().stop(true, true).fadeIn(200);

		$('#il_modal_btn_confirm').off('click').on('click', function(e) {
			e.preventDefault();
			e.stopPropagation();
			closeModal();
		});
	}

	// Specialized Premium Voucher Success Popup Dialog
	function showVoucherSuccessModal(title, message, couponCode, cartUrl, checkoutUrl) {
		var feObj = getFrontendObj();
		var checkoutLink = checkoutUrl || (feObj && feObj.checkout_url ? feObj.checkout_url : ($('#il_checkout_url_field').val() || '/checkout'));
		var cartLink = cartUrl || (feObj && feObj.cart_url ? feObj.cart_url : ($('#il_cart_url_field').val() || '/cart'));

		if ($('#il_voucher_success_modal').length === 0) {
			var modalHtml = '<div id="il_voucher_success_modal" class="il-modal-overlay" style="display: none;">' +
				'<div class="il-modal-card">' +
					'<div class="il-modal-icon-wrap" style="background: var(--il-fe-success-bg); color: var(--il-fe-success);"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg></div>' +
					'<h3 class="il-modal-title" id="il_v_modal_title">Voucher Applied to Checkout</h3>' +
					'<p class="il-modal-message" id="il_v_modal_msg"></p>' +
					'<div style="background: var(--il-fe-primary-light); border: 1px solid var(--il-fe-primary-border); padding: 14px 18px; border-radius: 10px; margin-bottom: 20px; text-align: center;">' +
						'<span style="display: block; font-size: 11px; font-weight: 700; color: var(--il-fe-primary); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 4px;">Auto-Applied Coupon Code</span>' +
						'<code id="il_v_modal_code" style="display: inline-block; background: #ffffff; border: 1px dashed var(--il-fe-primary); padding: 6px 16px; border-radius: 6px; font-size: 18px; font-weight: 800; color: var(--il-fe-primary); letter-spacing: 0.06em;"></code>' +
					'</div>' +
					'<div style="display: flex; gap: 8px; justify-content: center; flex-wrap: wrap;">' +
						'<a id="il_v_modal_btn_checkout" href="' + checkoutLink + '" class="il-btn il-btn-success il-btn-sm">Proceed to Checkout &rarr;</a>' +
						'<a id="il_v_modal_btn_cart" href="' + cartLink + '" class="il-btn il-btn-secondary il-btn-sm">View Cart</a>' +
						'<button type="button" id="il_v_modal_btn_copy" class="il-btn il-btn-secondary il-btn-sm">Copy Code</button>' +
						'<button type="button" id="il_v_modal_btn_close" class="il-btn il-btn-secondary il-btn-sm">Done</button>' +
					'</div>' +
				'</div>' +
			'</div>';
			$('body').append(modalHtml);
		} else if (!$('#il_voucher_success_modal').parent().is('body')) {
			$('#il_voucher_success_modal').appendTo('body');
		}

		var $modal = $('#il_voucher_success_modal');
		$('#il_v_modal_title').text(title || 'Voucher Applied to Checkout');
		$('#il_v_modal_msg').text(message || 'Your discount voucher has been generated and automatically applied to your checkout.');
		$('#il_v_modal_code').text(couponCode || '');
		if (couponCode) {
			try {
				sessionStorage.setItem('inlty_auto_apply_coupon', couponCode);
			} catch (e) {}
		}

		if (checkoutLink) {
			var glue = checkoutLink.indexOf('?') !== -1 ? '&' : '?';
			$('#il_v_modal_btn_checkout').attr('href', checkoutLink + (couponCode ? (glue + 'apply_coupon=' + encodeURIComponent(couponCode)) : ''));
		}
		if (cartLink) {
			var glueC = cartLink.indexOf('?') !== -1 ? '&' : '?';
			$('#il_v_modal_btn_cart').attr('href', cartLink + (couponCode ? (glueC + 'apply_coupon=' + encodeURIComponent(couponCode)) : ''));
		}

		// Trigger WooCommerce cart & checkout refresh events
		$(document.body).trigger('update_checkout');
		$(document.body).trigger('wc_fragment_refresh');
		$(document.body).trigger('added_to_cart');

		$modal.addClass('il-modal-open').hide().stop(true, true).fadeIn(200);

		$('#il_v_modal_btn_copy').off('click').on('click', function(e) {
			e.preventDefault();
			if (couponCode) {
				try {
					sessionStorage.setItem('inlty_auto_apply_coupon', couponCode);
				} catch (e) {}
			}
			if (navigator.clipboard && window.isSecureContext) {
				navigator.clipboard.writeText(couponCode).then(function() {
					$('#il_v_modal_btn_copy').html('✓ Copied!');
					setTimeout(function() {
						$('#il_v_modal_btn_copy').html('Copy Code');
					}, 2500);
				});
			} else {
				fallbackCopyText(couponCode, function() {
					$('#il_v_modal_btn_copy').html('✓ Copied!');
					setTimeout(function() {
						$('#il_v_modal_btn_copy').html('Copy Code');
					}, 2500);
				});
			}
		});

		$('#il_v_modal_btn_close').off('click').on('click', function(e) {
			e.preventDefault();
			$modal.fadeOut(150, function() {
				$modal.removeClass('il-modal-open');
				location.reload();
			});
		});

		$modal.off('click').on('click', function(e) {
			if ($(e.target).is('#il_voucher_success_modal')) {
				$modal.fadeOut(150, function() {
					$modal.removeClass('il-modal-open');
				});
			}
		});
	}

	// 1. Checkout Points Application AJAX
	$(document).on('click', '#il_apply_points_btn', function(e) {
		e.preventDefault();
		var $btn = $(this);
		var points = $('#il_checkout_points_input').val();
		var $msg = $('#il_checkout_msg');

		$btn.prop('disabled', true).text('Applying...');
		$msg.text('');

		$.ajax({
			url: getAjaxUrl(),
			type: 'POST',
			data: {
				action: 'inward_loyalty_redeem_points_checkout',
				security: getNonce(),
				points: points
			},
			success: function(response) {
				$btn.prop('disabled', false).text('Apply Discount');
				if (response.success) {
					$msg.css('color', '#15803d').html(response.data.message);
					$(document.body).trigger('update_checkout');
				} else {
					$msg.css('color', '#b91c1c').html(response.data.message);
				}
			},
			error: function() {
				$btn.prop('disabled', false).text('Apply Discount');
				$msg.css('color', '#b91c1c').text('Network communication error. Please try again.');
			}
		});
	});

	// 2. My Account Reward Voucher Redemption
	$(document).on('click', '.il-btn-redeem-voucher', function(e) {
		e.preventDefault();
		var $btn = $(this);
		var rewardId = $btn.data('reward-id');
		var $card = $btn.closest('.il-reward-card');
		var rewardTitle = $card.find('.il-reward-title').text().trim() || $card.find('h4').text().trim() || 'Reward Voucher';
		var pointsCost  = $card.find('.il-reward-cost-badge').text().trim() || $card.find('.il-reward-cost').text().trim() || 'points';

		showCustomConfirm({
			title: 'Redeem Reward Voucher',
			message: 'Are you sure you want to redeem <strong>' + pointsCost + '</strong> for "<strong>' + rewardTitle + '</strong>"?',
			confirmText: 'Redeem Voucher',
			cancelText: 'Cancel'
		}, function() {
			$btn.prop('disabled', true).html('Redeeming...');

			$.ajax({
				url: getAjaxUrl(),
				type: 'POST',
				data: {
					action: 'inward_loyalty_redeem_reward_voucher',
					security: getNonce(),
					reward_id: rewardId
				},
				success: function(response) {
					if (response.success) {
						var couponCode = response.data.coupon_code || '';
						var message = response.data.message || 'Voucher redeemed successfully!';
						var cartUrl = response.data.cart_url || '/cart';
						var checkoutUrl = response.data.checkout_url || '/checkout';
						showVoucherSuccessModal('Voucher Applied to Checkout', message, couponCode, cartUrl, checkoutUrl);

						if ($('#il_redeem_result_banner').length) {
							$('#il_coupon_code_display').text(couponCode);
							$('#il_banner_msg').text(message);
							if (checkoutUrl) {
								$('#il_banner_checkout_btn').attr('href', checkoutUrl);
							}
							$('#il_redeem_result_banner').stop(true, true).fadeIn(200);
						}
					} else {
						showCustomAlert('Redemption Failed', response.data.message || 'Redemption failed.');
						$btn.prop('disabled', false).html('Redeem Voucher');
					}
				},
				error: function() {
					showCustomAlert('Network Error', 'A network error occurred. Please try again.');
					$btn.prop('disabled', false).html('Redeem Voucher');
				}
			});
		});
	});

	// 3. Copy Coupon Code to Clipboard & Auto-Apply Bridge
	$(document).on('click', '#il_btn_copy_coupon, .il-btn-copy-individual, .il-btn-copy-ticket', function(e) {
		e.preventDefault();
		var $this = $(this);
		var code = $this.attr('data-code') || $this.data('code') || $this.closest('div').find('code').text().trim() || $this.closest('.il-ticket-card').find('code').text().trim() || $('#il_coupon_code_display').text().trim();
		if (!code) {
			code = $this.siblings('div').find('code').text().trim() || $this.parent().find('code').text().trim();
		}
		if (!code) return;

		var origText = $this.text();

		// Save in session so it auto-fills and applies when visiting Checkout/Cart
		try {
			sessionStorage.setItem('inlty_auto_apply_coupon', code);
		} catch (e) {}

		function showCopied() {
			$this.html('✓ Copied!').css({ background: '#10b981', color: '#ffffff', borderColor: '#10b981' });
			setTimeout(function() {
				$this.html(origText).removeAttr('style');
			}, 2500);
		}

		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(code).then(function() {
				showCopied();
			}).catch(function() {
				fallbackCopyText(code, showCopied);
			});
		} else {
			fallbackCopyText(code, showCopied);
		}
	});

	function fallbackCopyText(text, callback) {
		var $temp = $('<textarea>');
		$temp.css({ position: 'fixed', top: '-9999px', left: '-9999px', opacity: '0' });
		$('body').append($temp);
		$temp.val(text);
		$temp.focus();
		$temp.select();
		try {
			document.execCommand('copy');
			if (typeof callback === 'function') {
				callback();
			}
		} catch (err) {
			console.warn('Fallback copy failed: ', err);
		}
		$temp.remove();
	}

	// Helper to get URL query parameter
	function getUrlParam(name) {
		var results = new RegExp('[\\?&]' + name + '=([^&#]*)').exec(window.location.href);
		return results ? decodeURIComponent(results[1]) : '';
	}

	// Auto-fill and apply loyalty coupon on Checkout or Cart page load
	function tryAutoApplyCouponOnCheckout() {
		var code = '';
		try {
			code = sessionStorage.getItem('inlty_auto_apply_coupon') || getUrlParam('apply_coupon') || getUrlParam('apply_loyalty_coupon');
		} catch (e) {
			code = getUrlParam('apply_coupon') || getUrlParam('apply_loyalty_coupon');
		}

		if (!code) return;

		// 1. Classic WooCommerce Cart & Checkout
		var $classicInput = $('input#coupon_code, input[name="coupon_code"]').first();
		var $classicBtn   = $('button[name="apply_coupon"], input[name="apply_coupon"]').first();

		if ($classicInput.length) {
			var $toggle = $('.showcoupon');
			if ($toggle.length && $('.checkout_coupon').is(':hidden')) {
				$toggle.trigger('click');
			}
			$classicInput.val(code).trigger('input').trigger('change');
			if ($classicBtn.length) {
				setTimeout(function() {
					$classicBtn.trigger('click');
					try { sessionStorage.removeItem('inlty_auto_apply_coupon'); } catch (e) {}
				}, 400);
			}
			return;
		}

		// 2. WooCommerce Blocks Checkout & Cart
		var $blockInput = $('.wc-block-components-totals-coupon__input, input#wc-block-components-totals-coupon__input-0').first();
		var $blockBtn   = $('.wc-block-components-totals-coupon__button--apply, .wc-block-components-totals-coupon-form__button').first();

		if ($blockInput.length) {
			$blockInput.val(code).trigger('input').trigger('change');
			if ($blockBtn.length) {
				setTimeout(function() {
					$blockBtn.trigger('click');
					try { sessionStorage.removeItem('inlty_auto_apply_coupon'); } catch (e) {}
				}, 400);
			}
			return;
		}

		// 3. If WooCommerce Blocks coupon accordion is collapsed, expand and fill
		var $blockToggle = $('.wc-block-components-totals-coupon button, .wc-block-components-panel__button').first();
		if ($blockToggle.length) {
			$blockToggle.trigger('click');
			setTimeout(function() {
				var $input = $('.wc-block-components-totals-coupon__input').first();
				var $apply = $('.wc-block-components-totals-coupon__button--apply, .wc-block-components-totals-coupon-form__button').first();
				if ($input.length) {
					$input.val(code).trigger('input').trigger('change');
					if ($apply.length) {
						$apply.trigger('click');
						try { sessionStorage.removeItem('inlty_auto_apply_coupon'); } catch (e) {}
					}
				}
			}, 500);
		}
	}

	// Trigger checkout auto-apply on page load and AJAX cart updates
	$(document).ready(function() {
		setTimeout(tryAutoApplyCouponOnCheckout, 600);
	});
	$(document).on('updated_checkout updated_wc_div', function() {
		setTimeout(tryAutoApplyCouponOnCheckout, 300);
	});

	// 4. Live Custom Points Converter Preview
	function updateCustomVoucherPreview() {
		var pts = parseFloat($('#il_custom_points_input').val()) || 0;
		var ratio = getRedemptionRatio();
		var discountVal = (ratio > 0) ? (pts / ratio) : pts;
		var symbol = getCurrencySymbol();
		$('#il_calc_discount_preview').text(symbol + ' ' + discountVal.toFixed(2) + ' OFF');
		
		var $preview = $('.il-preview-box');
		$preview.css('transform', 'scale(1.05)');
		setTimeout(function() {
			$preview.css('transform', 'scale(1)');
		}, 140);
	}

	$(document).on('input change keyup', '#il_custom_points_input', function() {
		updateCustomVoucherPreview();
	});

	$(document).on('click', '.il-chip-btn', function(e) {
		e.preventDefault();
		var pts = $(this).data('pts');
		if (pts) {
			$('#il_custom_points_input').val(pts).trigger('change');
		}
	});

	// 5. Generate Custom Voucher AJAX
	$(document).on('click', '#il_btn_generate_voucher', function(e) {
		e.preventDefault();
		var $btn = $(this);
		var points = parseInt($('#il_custom_points_input').val(), 10) || 0;
		var minPoints = parseInt($('#il_custom_points_input').attr('min'), 10) || 50;
		var maxPoints = parseInt($('#il_custom_points_input').attr('max'), 10) || 0;
		var ratio = getRedemptionRatio();
		var discountVal = (ratio > 0) ? (points / ratio) : points;
		var symbol = getCurrencySymbol();
		var formattedDiscount = symbol + ' ' + discountVal.toFixed(2);

		if (points <= 0) {
			showCustomAlert('Invalid Points', 'Please enter a valid amount of points to convert.');
			return;
		}

		if (points < minPoints) {
			showCustomAlert('Minimum Points Required', 'Minimum points required to convert is <strong>' + minPoints + ' Pts</strong>.');
			return;
		}

		if (maxPoints > 0 && points > maxPoints) {
			showCustomAlert('Maximum Limit Exceeded', 'Maximum points allowed is your available balance of <strong>' + maxPoints.toLocaleString() + ' Pts</strong>.');
			return;
		}

		showCustomConfirm({
			title: 'Convert Points to Voucher',
			message: 'Convert <strong>' + points.toLocaleString() + ' Points</strong> into a <strong>' + formattedDiscount + ' OFF</strong> discount voucher code?',
			confirmText: 'Convert ' + points.toLocaleString() + ' Points',
			cancelText: 'Cancel'
		}, function() {

			$btn.prop('disabled', true).html('Generating Voucher...');

			$.ajax({
				url: getAjaxUrl(),
				type: 'POST',
				data: {
					action: 'inward_loyalty_convert_custom_points_voucher',
					security: getNonce(),
					points: points
				},
				success: function(response) {
					if (response.success) {
						var couponCode = response.data.coupon_code || '';
						var message = response.data.message || 'Voucher generated and automatically applied to checkout!';
						var cartUrl = response.data.cart_url || '/cart';
						var checkoutUrl = response.data.checkout_url || '/checkout';
						showVoucherSuccessModal('Voucher Applied to Checkout', message, couponCode, cartUrl, checkoutUrl);

						if ($('#il_redeem_result_banner').length) {
							$('#il_coupon_code_display').text(couponCode);
							$('#il_banner_msg').text(message);
							if (checkoutUrl) {
								$('#il_banner_checkout_btn').attr('href', checkoutUrl);
							}
							$('#il_redeem_result_banner').stop(true, true).fadeIn(200);
						}
					} else {
						showCustomAlert('Conversion Failed', response.data.message || 'Voucher conversion failed.');
						$btn.prop('disabled', false).html('Generate Voucher Code');
					}
				},
				error: function() {
					showCustomAlert('Network Error', 'Server or network error occurred. Please try again.');
					$btn.prop('disabled', false).html('Generate Voucher Code');
				}
			});
		});
	});

	// 6. Transaction History Filter, Search & Pagination Handler
	var filterTimer = null;
	var historyCurrentPage = 1;

	function fetchFilteredHistory(page) {
		historyCurrentPage = page || 1;
		var type = $('#il_filter_type').val() || 'all';
		var dateRange = $('#il_filter_date').val() || 'all';
		var orderBy = $('#il_filter_order').val() || 'created_at_desc';
		var search = $('#il_filter_search').val() || '';

		var $tbody = $('#il_history_tbody');
		$tbody.css('opacity', '0.5');

		$.ajax({
			url: getAjaxUrl(),
			type: 'POST',
			data: {
				action: 'inward_loyalty_filter_customer_points_history',
				security: getNonce(),
				type: type,
				date_range: dateRange,
				order_by: orderBy,
				search: search,
				page: historyCurrentPage,
				per_page: 10
			},
			success: function(response) {
				$tbody.css('opacity', '1');
				if (response.success) {
					$tbody.html(response.data.html);
					$('#il_history_count').text(response.data.count + ' Records');
					if (response.data.pagination_html) {
						$('#il_history_pagination').html(response.data.pagination_html);
					} else {
						$('#il_history_pagination').html('');
					}
					animateNumbers();
				}
			},
			error: function() {
				$tbody.css('opacity', '1');
			}
		});
	}

	$(document).on('change', '#il_filter_type, #il_filter_date, #il_filter_order', function() {
		fetchFilteredHistory(1);
	});

	$(document).on('keyup input', '#il_filter_search', function() {
		clearTimeout(filterTimer);
		filterTimer = setTimeout(function() {
			fetchFilteredHistory(1);
		}, 300);
	});

	$(document).on('click', '.il-history-page-btn', function(e) {
		e.preventDefault();
		var page = parseInt($(this).data('page'), 10) || 1;
		fetchFilteredHistory(page);
		if ($('.il-history-block').length) {
			$('html, body').animate({
				scrollTop: $('.il-history-block').offset().top - 80
			}, 200);
		}
	});

});


