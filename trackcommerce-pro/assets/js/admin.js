/**
 * TrackCommerce Pro - Enterprise Admin Actions Helper
 * Apple / Stripe / Vercel design system interactions.
 */
jQuery(document).ready(function($) {
	console.log('TrackCommerce Pro Admin Panel initialized.');

	// Tab switching helper
	$(document).on('click', '.tc-nav-tab', function(e) {
		var target = $(this).data('target');
		if (target) {
			e.preventDefault();
			$('.tc-nav-tab').removeClass('active');
			$(this).addClass('active');

			if (target === 'all') {
				$('.tc-tab-content').show();
			} else {
				$('.tc-tab-content').hide();
				$('#tc-tab-' + target).fadeIn(200);
			}
		}
	});

	// Server-Side GTM Connection Test Trigger
	$(document).on('click', '#tc-pro-test-server-btn', function(e) {
		e.preventDefault();

		var $btn = $(this);
		var $spinner = $('#tc-pro-test-spinner');
		var $badge = $('#tc-pro-server-status-badge');
		var $statusText = $('#tc-pro-server-status-text');
		
		var urlInput = $('#server_gtm_url').val() || $('#tc-server-gtm-url').val();
		if (urlInput) {
			urlInput = urlInput.trim();
		}

		if (!urlInput) {
			alert('Please enter a GTM Server Container URL before testing.');
			return;
		}

		// Activate spinner and disable button
		$spinner.addClass('is-active');
		$btn.prop('disabled', true);

		// Reset badge to evaluating state
		$badge.text('Testing...').css({
			'background': '#f1f5f9',
			'color': '#475569',
			'border': '1px solid #e2e8f0'
		});
		$statusText.text('Evaluating server connectivity, DNS resolve, and SSL handshakes...');

		$.ajax({
			url: typeof tcProAdmin !== 'undefined' ? tcProAdmin.ajax_url : ajaxurl,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'tc_pro_test_server_gtm',
				nonce: typeof tcProAdmin !== 'undefined' ? tcProAdmin.nonce : '',
				server_gtm_url: urlInput
			},
			success: function(response) {
				$spinner.removeClass('is-active');
				$btn.prop('disabled', false);

				if (response.success) {
					var data = response.data;
					var status = data.status;
					var latencyMsg = ' (Latency: ' + data.latency + ' ms)';

					if (status === 'connected') {
						$badge.text('Connected').css({'background': '#f0fdf4','color': '#16a34a','border': '1px solid rgba(22,163,74,0.2)'});
						$statusText.text(data.message + latencyMsg);
					} else if (status === 'warning') {
						$badge.text('Warning').css({'background': '#fffbeb','color': '#d97706','border': '1px solid rgba(245,158,11,0.2)'});
						$statusText.text(data.message + latencyMsg);
					} else {
						$badge.text('Failed').css({'background': '#fef2f2','color': '#dc2626','border': '1px solid rgba(220,38,38,0.2)'});
						$statusText.text(data.message + latencyMsg);
					}
				} else {
					$badge.text('Failed').css({'background': '#fef2f2','color': '#dc2626','border': '1px solid rgba(220,38,38,0.2)'});
					$statusText.text(response.data ? response.data.message : 'Unknown communication error.');
				}
			},
			error: function(xhr, status, error) {
				$spinner.removeClass('is-active');
				$btn.prop('disabled', false);
				$badge.text('Failed').css({'background': '#fef2f2','color': '#dc2626','border': '1px solid rgba(220,38,38,0.2)'});
				$statusText.text('HTTP request failed: ' + error);
			}
		});
	});
});
