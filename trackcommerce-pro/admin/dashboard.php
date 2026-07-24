<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register Admin Menus.
 */
add_action( 'admin_menu', 'trackcommerce_pro_add_admin_menu' );

function trackcommerce_pro_add_admin_menu() {
	// Add primary top-level menu.
	add_menu_page(
		'TrackCommerce Pro',
		'TrackCommerce Pro',
		'manage_options',
		'trackcommerce-pro',
		'trackcommerce_pro_render_dashboard',
		'dashicons-chart-line',
		58
	);

	// Add sub-menu for dashboard.
	add_submenu_page(
		'trackcommerce-pro',
		__( 'Tracking Debugger', 'trackcommerce-pro' ),
		__( 'Debugger Dashboard', 'trackcommerce-pro' ),
		'manage_options',
		'trackcommerce-pro',
		'trackcommerce_pro_render_dashboard'
	);

	// Add sub-menu for settings.
	add_submenu_page(
		'trackcommerce-pro',
		__( 'Settings', 'trackcommerce-pro' ),
		__( 'Tracking Settings', 'trackcommerce-pro' ),
		'manage_options',
		'trackcommerce-pro-settings',
		'trackcommerce_pro_render_settings'
	);
}

/**
 * Calculate dynamic Tracking Health Score (0 - 100).
 */
function trackcommerce_pro_calculate_health_score() {
	$loader = \TrackCommercePro\Plugin_Loader::get_instance();
	$settings = $loader->settings;

	$score = 0;
	$checks = array();

	// 1. GTM check (20 pts)
	if ( $settings->get( 'enable_gtm' ) === '1' && ! empty( $settings->get( 'gtm_container_id' ) ) ) {
		$score += 20;
		$checks['gtm'] = array( 'status' => 'active', 'label' => __( 'Google Tag Manager Active', 'trackcommerce-pro' ) );
	} else {
		$checks['gtm'] = array( 'status' => 'inactive', 'label' => __( 'Google Tag Manager Not Configured', 'trackcommerce-pro' ) );
	}

	// 2. Server-Side GTM check (20 pts)
	if ( $settings->get( 'enable_server_gtm' ) === '1' && ! empty( $settings->get( 'server_gtm_url' ) ) ) {
		$ss_status = $settings->get( 'server_gtm_status', 'unknown' );
		if ( $ss_status === 'connected' ) {
			$score += 20;
			$checks['server_gtm'] = array( 'status' => 'active', 'label' => __( 'Server GTM Connected & Healthy', 'trackcommerce-pro' ) );
		} elseif ( $ss_status === 'warning' ) {
			$score += 10;
			$checks['server_gtm'] = array( 'status' => 'warning', 'label' => __( 'Server GTM Response Warning', 'trackcommerce-pro' ) );
		} else {
			$checks['server_gtm'] = array( 'status' => 'inactive', 'label' => __( 'Server GTM Connection Failed', 'trackcommerce-pro' ) );
		}
	} else {
		$checks['server_gtm'] = array( 'status' => 'inactive', 'label' => __( 'Server GTM Not Configured', 'trackcommerce-pro' ) );
	}

	// 3. GA4 check (20 pts)
	if ( $settings->get( 'enable_ga4' ) === '1' && ! empty( $settings->get( 'ga4_measurement_id' ) ) ) {
		$score += 20;
		$checks['ga4'] = array( 'status' => 'active', 'label' => __( 'Google Analytics 4 Active', 'trackcommerce-pro' ) );
	} else {
		$checks['ga4'] = array( 'status' => 'inactive', 'label' => __( 'Google Analytics 4 Not Configured', 'trackcommerce-pro' ) );
	}

	// 4. Meta Pixel check (20 pts)
	if ( $settings->get( 'enable_pixel' ) === '1' && ! empty( $settings->get( 'meta_pixel_id' ) ) ) {
		$score += 20;
		$checks['pixel'] = array( 'status' => 'active', 'label' => __( 'Meta Pixel Active', 'trackcommerce-pro' ) );
	} else {
		$checks['pixel'] = array( 'status' => 'inactive', 'label' => __( 'Meta Pixel Not Configured', 'trackcommerce-pro' ) );
	}

	// 5. Meta CAPI check (20 pts)
	if ( $settings->get( 'enable_capi' ) === '1' && ! empty( $settings->get( 'meta_capi_token' ) ) && ! empty( $settings->get( 'meta_pixel_id' ) ) ) {
		$score += 20;
		$checks['capi'] = array( 'status' => 'active', 'label' => __( 'Meta Conversions API Active', 'trackcommerce-pro' ) );
	} else {
		$checks['capi'] = array( 'status' => 'inactive', 'label' => __( 'Meta Conversions API Not Configured', 'trackcommerce-pro' ) );
	}

	// 6. Refund Tracking check (Status display)
	if ( $settings->get( 'enable_refund_tracking', '1' ) === '1' ) {
		$checks['refund_tracking'] = array( 'status' => 'active', 'label' => __( 'Refund Tracking Enabled', 'trackcommerce-pro' ) );
	} else {
		$checks['refund_tracking'] = array( 'status' => 'inactive', 'label' => __( 'Refund Tracking Disabled', 'trackcommerce-pro' ) );
	}

	return array(
		'score'  => $score,
		'checks' => $checks
	);
}

/**
 * Handle clear logs action securely.
 */
add_action( 'admin_init', 'trackcommerce_pro_handle_clear_logs' );
function trackcommerce_pro_handle_clear_logs() {
	if ( isset( $_GET['action'] ) && $_GET['action'] === 'tc_pro_clear_logs' ) {
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'tc_pro_clear_logs_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed. Invalid nonce.', 'trackcommerce-pro' ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to execute this action.', 'trackcommerce-pro' ) );
		}

		$loader = \TrackCommercePro\Plugin_Loader::get_instance();
		$loader->debugger->clear_logs();

		wp_safe_redirect( admin_url( 'admin.php?page=trackcommerce-pro&message=logs_cleared' ) );
		exit;
	}
}

/**
 * Handle clear pixel quality logs securely (v1.3)
 */
add_action( 'admin_init', 'trackcommerce_pro_handle_clear_pixel_logs' );
function trackcommerce_pro_handle_clear_pixel_logs() {
	if ( isset( $_GET['action'] ) && $_GET['action'] === 'tc_pro_clear_pixel_logs' ) {
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'tc_pro_clear_pixel_logs_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed. Invalid nonce.', 'trackcommerce-pro' ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to execute this action.', 'trackcommerce-pro' ) );
		}

		$loader = \TrackCommercePro\Plugin_Loader::get_instance();
		if ( isset( $loader->pixel_quality_inspector ) ) {
			$loader->pixel_quality_inspector->clear_logs();
		}

		wp_safe_redirect( admin_url( 'admin.php?page=trackcommerce-pro&message=pixel_logs_cleared' ) );
		exit;
	}
}

/**
 * Handle run auto diagnostics securely (v1.4)
 */
add_action( 'admin_init', 'trackcommerce_pro_handle_run_auto_diagnostics' );
function trackcommerce_pro_handle_run_auto_diagnostics() {
	if ( isset( $_GET['action'] ) && $_GET['action'] === 'tc_pro_run_diagnostics' ) {
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'tc_pro_run_diagnostics_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed. Invalid nonce.', 'trackcommerce-pro' ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to execute this action.', 'trackcommerce-pro' ) );
		}

		$loader = \TrackCommercePro\Plugin_Loader::get_instance();
		if ( isset( $loader->auto_diagnostics ) ) {
			$loader->auto_diagnostics->run_diagnostics();
		}

		wp_safe_redirect( admin_url( 'admin.php?page=trackcommerce-pro&message=diagnostics_refreshed' ) );
		exit;
	}
}

/**
 * Render the main Tracking Debugger Dashboard.
 */
function trackcommerce_pro_render_dashboard() {
	$loader = \TrackCommercePro\Plugin_Loader::get_instance();
	$debugger = $loader->debugger;
	$logs = $debugger->get_logs();

	$health = trackcommerce_pro_calculate_health_score();
	$score  = $health['score'];
	$checks = $health['checks'];

	$refund_stats = $loader->refund_tracking ? $loader->refund_tracking->get_refund_stats() : array(
		'today_count'   => 0,
		'today_value'   => 0.0,
		'weekly_count'  => 0,
		'weekly_value'  => 0.0,
		'monthly_count' => 0,
		'monthly_value' => 0.0,
		'total_count'   => 0,
		'total_value'   => 0.0,
		'refund_rate'   => 0.0,
	);

	// Success notices
	$message = isset( $_GET['message'] ) ? sanitize_text_field( wp_unslash( $_GET['message'] ) ) : '';

	// Determine overall grade letter
	$grade_letter = 'F';
	$grade_class = 'tc-grade-f';
	if ( $score >= 90 ) {
		$grade_letter = 'A+';
		$grade_class = 'tc-grade-a';
	} elseif ( $score >= 80 ) {
		$grade_letter = 'A';
		$grade_class = 'tc-grade-a';
	} elseif ( $score >= 70 ) {
		$grade_letter = 'B';
		$grade_class = 'tc-grade-b';
	} elseif ( $score >= 50 ) {
		$grade_letter = 'C';
		$grade_class = 'tc-grade-c';
	}
	?>
	<div class="wrap trackcommerce-pro-wrap">

		<!-- Top Hero Banner (Apple / Vercel Enterprise Style) -->
		<div class="tc-hero-banner">
			<div class="tc-hero-header-content">
				<div class="tc-hero-title-area">
					<h1>
						<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
							<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline>
						</svg>
						<?php esc_html_e( 'TrackCommerce Pro', 'trackcommerce-pro' ); ?>
						<span class="tc-hero-version-pill"><?php esc_html_e( 'v1.6 Enterprise', 'trackcommerce-pro' ); ?></span>
					</h1>
					<p class="tc-hero-subtitle">
						<?php esc_html_e( 'Enterprise Ecommerce Tracking Engine, Multi-Channel Telemetry Debugger & Diagnostic Inspector', 'trackcommerce-pro' ); ?>
					</p>
				</div>
				<div class="tc-hero-actions">
					<button onclick="tcProRunFullVerification()" class="button button-primary button-large" style="background: #ffffff !important; color: #0f172a !important; border: none !important;">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
							<polyline points="22 4 12 14.01 9 11.01"></polyline>
						</svg>
						<?php esc_html_e( 'Verify Tracking Setup', 'trackcommerce-pro' ); ?>
					</button>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=trackcommerce-pro-settings' ) ); ?>" class="button button-secondary button-large" style="background: rgba(255,255,255,0.15) !important; color: #ffffff !important; border: 1px solid rgba(255,255,255,0.3) !important;">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<circle cx="12" cy="12" r="3"></circle>
							<path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
						</svg>
						<?php esc_html_e( 'Settings', 'trackcommerce-pro' ); ?>
					</a>
				</div>
			</div>
		</div>

		<?php if ( $message === 'logs_cleared' ) : ?>
			<div class="tc-notice tc-notice-success">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
				<span><?php esc_html_e( 'All debugger tracking logs have been successfully cleared.', 'trackcommerce-pro' ); ?></span>
			</div>
		<?php endif; ?>

		<?php if ( $message === 'pixel_logs_cleared' ) : ?>
			<div class="tc-notice tc-notice-success">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
				<span><?php esc_html_e( 'All Pixel Quality Inspector logs have been successfully cleared.', 'trackcommerce-pro' ); ?></span>
			</div>
		<?php endif; ?>

		<?php if ( $message === 'diagnostics_refreshed' ) : ?>
			<div class="tc-notice tc-notice-success">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
				<span><?php esc_html_e( 'Tracking Diagnostics have been successfully updated.', 'trackcommerce-pro' ); ?></span>
			</div>
		<?php endif; ?>

		<!-- Segmented View Tabs Navigation Bar -->
		<div class="tc-nav-tabs">
			<button class="tc-nav-tab active" data-target="all">
				<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
				<?php esc_html_e( 'Overview', 'trackcommerce-pro' ); ?>
			</button>
			<button class="tc-nav-tab" data-target="funnels">
				<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 3H2l8 9.46V19l4 2v-8.54L22 3z"></path></svg>
				<?php esc_html_e( 'Funnels', 'trackcommerce-pro' ); ?>
			</button>
			<button class="tc-nav-tab" data-target="verification">
				<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
				<?php esc_html_e( 'Verification Suite', 'trackcommerce-pro' ); ?>
			</button>
			<button class="tc-nav-tab" data-target="diagnostics">
				<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
				<?php esc_html_e( 'Auto Diagnostics', 'trackcommerce-pro' ); ?>
			</button>
			<button class="tc-nav-tab" data-target="pixel-quality">
				<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
				<?php esc_html_e( 'Pixel Quality', 'trackcommerce-pro' ); ?>
			</button>
			<button class="tc-nav-tab" data-target="refunds">
				<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
				<?php esc_html_e( 'Refund Metrics', 'trackcommerce-pro' ); ?>
			</button>
			<button class="tc-nav-tab" data-target="debugger">
				<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>
				<?php esc_html_e( 'Event Debugger', 'trackcommerce-pro' ); ?>
			</button>
		</div>

		<!-- Top KPI Cards Grid -->
		<div class="tc-kpi-grid">
			<!-- KPI 1: Overall Health Score -->
			<div class="tc-kpi-card">
				<div class="tc-kpi-header">
					<div class="tc-kpi-title"><?php esc_html_e( 'Tracking Health Score', 'trackcommerce-pro' ); ?></div>
					<div class="tc-kpi-icon" style="background: var(--tc-primary-light); color: var(--tc-primary);">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 12h-4l-3 9L9 3l-3 9H2"></path></svg>
					</div>
				</div>
				<div class="tc-kpi-value" style="color: <?php echo $score >= 75 ? 'var(--tc-success)' : ( $score >= 50 ? 'var(--tc-warning)' : 'var(--tc-danger)' ); ?>;">
					<?php echo esc_html( $score ); ?>/100
				</div>
				<div class="tc-kpi-desc" style="display: flex; align-items: center; justify-content: space-between;">
					<span><?php echo $score >= 80 ? __( 'Optimal Setup', 'trackcommerce-pro' ) : __( 'Configuration Needed', 'trackcommerce-pro' ); ?></span>
					<span class="tc-grade-badge <?php echo esc_attr( $grade_class ); ?>" style="width: 28px; height: 28px; font-size: 13px;"><?php echo esc_html( $grade_letter ); ?></span>
				</div>
			</div>

			<!-- KPI 2: Analytics & GTM -->
			<div class="tc-kpi-card">
				<div class="tc-kpi-header">
					<div class="tc-kpi-title"><?php esc_html_e( 'Google Analytics / GTM', 'trackcommerce-pro' ); ?></div>
					<div class="tc-kpi-icon" style="background: var(--tc-warning-light); color: #d97706;">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
					</div>
				</div>
				<div class="tc-kpi-value">
					<?php echo ( $checks['gtm']['status'] === 'active' || $checks['ga4']['status'] === 'active' ) ? __( 'Active', 'trackcommerce-pro' ) : __( 'Offline', 'trackcommerce-pro' ); ?>
				</div>
				<div class="tc-kpi-desc">
					<?php 
					if ( $checks['gtm']['status'] === 'active' && $checks['ga4']['status'] === 'active' ) {
						esc_html_e( 'GTM + GA4 Dual Tagging', 'trackcommerce-pro' );
					} elseif ( $checks['gtm']['status'] === 'active' ) {
						esc_html_e( 'Google Tag Manager Container', 'trackcommerce-pro' );
					} elseif ( $checks['ga4']['status'] === 'active' ) {
						esc_html_e( 'GA4 Measurement ID Configured', 'trackcommerce-pro' );
					} else {
						esc_html_e( 'No Google credentials active', 'trackcommerce-pro' );
					}
					?>
				</div>
			</div>

			<!-- KPI 3: Meta Pixel & CAPI -->
			<div class="tc-kpi-card">
				<div class="tc-kpi-header">
					<div class="tc-kpi-title"><?php esc_html_e( 'Meta Pixel & CAPI', 'trackcommerce-pro' ); ?></div>
					<div class="tc-kpi-icon" style="background: var(--tc-purple-light); color: var(--tc-purple);">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
					</div>
				</div>
				<div class="tc-kpi-value">
					<?php echo ( $checks['capi']['status'] === 'active' ) ? __( 'Deduplicated', 'trackcommerce-pro' ) : ( $checks['pixel']['status'] === 'active' ? __( 'Browser Only', 'trackcommerce-pro' ) : __( 'Inactive', 'trackcommerce-pro' ) ); ?>
				</div>
				<div class="tc-kpi-desc">
					<?php echo $checks['capi']['status'] === 'active' ? __( 'Browser + Server Dual Pipeline', 'trackcommerce-pro' ) : __( 'Configure CAPI Token for 100% Match', 'trackcommerce-pro' ); ?>
				</div>
			</div>

			<!-- KPI 4: Refund & Offline Tracking -->
			<div class="tc-kpi-card">
				<div class="tc-kpi-header">
					<div class="tc-kpi-title"><?php esc_html_e( "Today's Refunds", 'trackcommerce-pro' ); ?></div>
					<div class="tc-kpi-icon" style="background: var(--tc-success-light); color: var(--tc-success);">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg>
					</div>
				</div>
				<div class="tc-kpi-value">
					<?php echo function_exists( 'wc_price' ) ? wp_kses_post( wc_price( $refund_stats['today_value'] ) ) : '$' . number_format( (float) $refund_stats['today_value'], 2 ); ?>
				</div>
				<div class="tc-kpi-desc">
					<?php printf( _n( '%d transaction today', '%d transactions today', $refund_stats['today_count'], 'trackcommerce-pro' ), $refund_stats['today_count'] ); ?>
				</div>
			</div>
		</div>

		<!-- One-Click Tracking Verification Suite (Enterprise Upgrade v1.5) -->
		<?php
		$verify_engine = isset( $loader->tracking_verification ) ? $loader->tracking_verification : null;
		$verify_report = $verify_engine ? $verify_engine->get_latest_verification() : array();
		?>
		<div class="tc-tab-content tc-pro-verification-wrapper" id="tc-tab-verification">
			<div class="tc-section-header">
				<div class="tc-section-header-left">
					<div class="tc-section-accent"></div>
					<h2 class="tc-section-title">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
						<?php esc_html_e( 'One-Click Tracking Verification Suite (v1.5)', 'trackcommerce-pro' ); ?>
					</h2>
				</div>
				<div>
					<button id="tc-pro-start-verification-btn" class="button button-primary button-large" onclick="tcProRunFullVerification()">
						<span class="dashicons dashicons-update" id="tc-pro-verify-icon"></span>
						<span id="tc-pro-verify-btn-text"><?php esc_html_e( 'Verify Tracking Setup', 'trackcommerce-pro' ); ?></span>
					</button>
				</div>
			</div>

			<!-- Live Progress Stepper Container -->
			<div id="tc-pro-verification-progress-box" style="display: none; background: var(--tc-surface); border-radius: var(--tc-radius-md); padding: 20px; margin-bottom: 20px; border: 1px solid var(--tc-border);">
				<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
					<strong style="color: var(--tc-text-main); font-size: 14px;"><?php esc_html_e( 'Verification Progress', 'trackcommerce-pro' ); ?></strong>
					<span id="tc-pro-progress-percentage" style="font-weight: bold; color: var(--tc-primary);">0%</span>
				</div>
				<div class="tc-progress-track" style="margin-bottom: 15px;">
					<div id="tc-pro-progress-bar" class="tc-progress-fill tc-progress-blue" style="width: 0%;"></div>
				</div>
				<div id="tc-pro-progress-step-text" style="font-family: var(--tc-font-mono); font-size: 12px; color: var(--tc-text-muted);">
					<?php esc_html_e( 'Initializing enterprise verification subsystems...', 'trackcommerce-pro' ); ?>
				</div>
			</div>

			<!-- Dynamic Verification Results -->
			<div id="tc-pro-verification-results" style="display: <?php echo ! empty( $verify_report ) ? 'block' : 'none'; ?>;">
				<?php if ( ! empty( $verify_report ) ) : ?>
					<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px; margin-bottom: 24px;">
						<!-- Grade & Overall Score -->
						<div style="background: var(--tc-surface); border-radius: var(--tc-radius-md); padding: 24px; text-align: center; display: flex; flex-direction: column; justify-content: center; align-items: center; border: 1px solid var(--tc-border);">
							<span class="tc-score-label" style="margin-bottom: 12px;"><?php esc_html_e( 'Tracking Health Grade', 'trackcommerce-pro' ); ?></span>
							<div id="tc-pro-result-grade" style="font-size: 64px; font-weight: 900; color: <?php echo $verify_report['score'] >= 90 ? 'var(--tc-success)' : ( $verify_report['score'] >= 75 ? 'var(--tc-warning)' : 'var(--tc-danger)' ); ?>; line-height: 1; margin-bottom: 8px; letter-spacing: -0.04em;">
								<?php echo esc_html( $verify_report['grade'] ); ?>
							</div>
							<div id="tc-pro-result-score" style="font-size: 16px; font-weight: 700; color: var(--tc-text-main); margin-bottom: 12px;">
								<?php printf( esc_html__( 'Overall Score: %d/100', 'trackcommerce-pro' ), $verify_report['score'] ); ?>
							</div>
							<div class="tc-progress-track" style="width: 100%; max-width: 180px; margin-bottom: 12px;">
								<div id="tc-pro-result-score-bar" class="tc-progress-fill <?php echo $verify_report['score'] >= 90 ? 'tc-progress-green' : ( $verify_report['score'] >= 75 ? 'tc-progress-orange' : 'tc-progress-red' ); ?>" style="width: <?php echo esc_attr( $verify_report['score'] ); ?>%;"></div>
							</div>
							<span style="font-size: 11px; color: var(--tc-text-muted);" id="tc-pro-result-timestamp">
								<?php printf( esc_html__( 'Verified at: %s', 'trackcommerce-pro' ), esc_html( $verify_report['timestamp'] ) ); ?>
							</span>
						</div>

						<!-- Breakdown Metrics -->
						<div style="background: var(--tc-surface); border-radius: var(--tc-radius-md); padding: 24px; border: 1px solid var(--tc-border);">
							<h3 style="margin-top: 0; margin-bottom: 16px; font-size: 14px; border-bottom: 1px solid var(--tc-border); padding-bottom: 10px; color: var(--tc-text-main);"><?php esc_html_e( 'System Calibration Breakdown', 'trackcommerce-pro' ); ?></h3>
							<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 20px;">
								<div>
									<div style="font-size: 11px; color: var(--tc-text-muted); font-weight: 600; text-transform: uppercase;"><?php esc_html_e( 'Infrastructure', 'trackcommerce-pro' ); ?></div>
									<strong style="font-size: 20px; color: var(--tc-text-main);" id="tc-breakdown-infrastructure"><?php echo esc_html( $verify_report['breakdown']['infrastructure'] ); ?>%</strong>
								</div>
								<div>
									<div style="font-size: 11px; color: var(--tc-text-muted); font-weight: 600; text-transform: uppercase;"><?php esc_html_e( 'Tracking', 'trackcommerce-pro' ); ?></div>
									<strong style="font-size: 20px; color: var(--tc-text-main);" id="tc-breakdown-tracking"><?php echo esc_html( $verify_report['breakdown']['tracking'] ); ?>%</strong>
								</div>
								<div>
									<div style="font-size: 11px; color: var(--tc-text-muted); font-weight: 600; text-transform: uppercase;"><?php esc_html_e( 'Quality', 'trackcommerce-pro' ); ?></div>
									<strong style="font-size: 20px; color: var(--tc-text-main);" id="tc-breakdown-quality"><?php echo esc_html( $verify_report['breakdown']['quality'] ); ?>%</strong>
								</div>
								<div>
									<div style="font-size: 11px; color: var(--tc-text-muted); font-weight: 600; text-transform: uppercase;"><?php esc_html_e( 'Diagnostics', 'trackcommerce-pro' ); ?></div>
									<strong style="font-size: 20px; color: var(--tc-text-main);" id="tc-breakdown-diagnostics"><?php echo esc_html( $verify_report['breakdown']['diagnostics'] ); ?>%</strong>
								</div>
								<div>
									<div style="font-size: 11px; color: var(--tc-text-muted); font-weight: 600; text-transform: uppercase;"><?php esc_html_e( 'Performance', 'trackcommerce-pro' ); ?></div>
									<strong style="font-size: 20px; color: var(--tc-text-main);" id="tc-breakdown-performance"><?php echo esc_html( $verify_report['breakdown']['performance'] ); ?>%</strong>
								</div>
								<div>
									<div style="font-size: 11px; color: var(--tc-text-muted); font-weight: 600; text-transform: uppercase;"><?php esc_html_e( 'Compliance', 'trackcommerce-pro' ); ?></div>
									<strong style="font-size: 20px; color: var(--tc-text-main);" id="tc-breakdown-compliance"><?php echo esc_html( $verify_report['breakdown']['compliance'] ); ?>%</strong>
								</div>
							</div>

							<!-- Latency Benchmarks -->
							<h3 style="margin-top: 16px; margin-bottom: 12px; font-size: 14px; border-bottom: 1px solid var(--tc-border); padding-bottom: 8px; color: var(--tc-text-main);"><?php esc_html_e( 'Latency & Performance Footprint', 'trackcommerce-pro' ); ?></h3>
							<div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px;">
								<div style="font-size: 12px; color: var(--tc-text-muted);">
									<div><?php esc_html_e( 'Core Tracking Latency:', 'trackcommerce-pro' ); ?> <strong style="color: var(--tc-text-main);" id="tc-perf-tracking-latency"><?php echo esc_html( $verify_report['performance']['tracking_latency'] ); ?>ms</strong></div>
									<div><?php esc_html_e( 'API Routing Overhead:', 'trackcommerce-pro' ); ?> <strong style="color: var(--tc-text-main);" id="tc-perf-api-latency"><?php echo esc_html( $verify_report['performance']['api_latency'] ); ?>ms</strong></div>
								</div>
								<div style="font-size: 12px; color: var(--tc-text-muted);">
									<div><?php esc_html_e( 'Server GTM Hop Latency:', 'trackcommerce-pro' ); ?> <strong style="color: var(--tc-text-main);" id="tc-perf-sgtm-latency"><?php echo esc_html( $verify_report['performance']['sgtm_latency'] ); ?>ms</strong></div>
									<div><?php esc_html_e( 'Page Impact Score:', 'trackcommerce-pro' ); ?> <strong style="color: var(--tc-success);" id="tc-perf-page-impact">&lt; 0.04s</strong></div>
								</div>
							</div>
						</div>
					</div>

					<!-- AI Assistant Summary -->
					<div style="background: var(--tc-primary-light); border: 1px solid rgba(0,113,227,0.2); border-radius: var(--tc-radius-md); padding: 24px; margin-bottom: 24px;" id="tc-pro-ai-box">
						<h3 style="margin-top: 0; margin-bottom: 12px; font-size: 15px; color: var(--tc-primary); display: flex; align-items: center; gap: 8px;">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
							<?php esc_html_e( 'AI Assistant Executive Summary & Priorities', 'trackcommerce-pro' ); ?>
						</h3>
						<div style="font-size: 13px; line-height: 1.6; color: var(--tc-text-main);">
							<p style="margin: 0 0 14px;" id="tc-ai-executive-summary">
								<?php echo esc_html( $verify_report['ai']['executive_summary'] ); ?>
							</p>
							<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
								<div>
									<strong style="display: block; margin-bottom: 6px; color: var(--tc-primary);"><?php esc_html_e( 'Priority Action List:', 'trackcommerce-pro' ); ?></strong>
									<ul id="tc-ai-priority-list" style="margin: 0; padding-left: 18px; list-style-type: disc;">
										<?php foreach ( $verify_report['ai']['priority_list'] as $priority ) : ?>
											<li><?php echo esc_html( $priority ); ?></li>
										<?php endforeach; ?>
									</ul>
								</div>
								<div>
									<strong style="display: block; margin-bottom: 4px; color: var(--tc-primary);"><?php esc_html_e( 'Estimated Business Impact:', 'trackcommerce-pro' ); ?></strong>
									<p id="tc-ai-business-impact" style="margin: 0 0 10px;"><?php echo esc_html( $verify_report['ai']['business_impact'] ); ?></p>
									<strong style="display: block; margin-bottom: 4px; color: var(--tc-primary);"><?php esc_html_e( 'Fix Sequence Recommendation:', 'trackcommerce-pro' ); ?></strong>
									<p id="tc-ai-fix-order" style="margin: 0; font-family: var(--tc-font-mono); font-size: 11px; background: #ffffff; padding: 6px 10px; border-radius: 4px; border: 1px solid var(--tc-border); display: inline-block;">
										<?php echo esc_html( implode( ' ➔ ', $verify_report['ai']['fix_order'] ) ); ?>
									</p>
								</div>
							</div>
						</div>
					</div>

					<!-- Checked Subsystems Checklist Table -->
					<h3 style="margin-top: 20px; margin-bottom: 12px; font-size: 15px; color: var(--tc-text-main);"><?php esc_html_e( 'Verified Subsystems Checklist', 'trackcommerce-pro' ); ?></h3>
					<div class="tc-table-scroll">
						<table class="wp-list-table widefat fixed striped" id="tc-pro-verify-table">
							<thead>
								<tr>
									<th style="width: 240px;"><?php esc_html_e( 'Tracking Subsystem', 'trackcommerce-pro' ); ?></th>
									<th style="width: 130px;"><?php esc_html_e( 'Status', 'trackcommerce-pro' ); ?></th>
									<th><?php esc_html_e( 'Verification Details', 'trackcommerce-pro' ); ?></th>
								</tr>
							</thead>
							<tbody id="tc-pro-verify-table-body">
								<?php foreach ( $verify_report['checks'] as $key => $check ) : ?>
									<?php
									$row_id = 'tc_verify_row_' . esc_attr( $key );
									$status_badge = 'badge-success';
									$status_text = __( 'Passed', 'trackcommerce-pro' );
									if ( $check['status'] === 'failed' ) {
										$status_badge = 'badge-danger';
										$status_text = __( 'Failed', 'trackcommerce-pro' );
									} elseif ( $check['status'] === 'warning' ) {
										$status_badge = 'badge-warning';
										$status_text = __( 'Warning', 'trackcommerce-pro' );
									}
									?>
									<tr style="cursor: <?php echo $check['status'] !== 'passed' ? 'pointer' : 'default'; ?>;" <?php if ( $check['status'] !== 'passed' ) : ?>onclick="tcProToggleVerifyRow('<?php echo esc_js( $row_id ); ?>')"<?php endif; ?>>
										<td><strong><?php echo esc_html( $check['name'] ); ?></strong></td>
										<td>
											<span class="badge <?php echo $status_badge; ?>">
												<?php echo esc_html( $status_text ); ?>
											</span>
										</td>
										<td>
											<div style="display: flex; justify-content: space-between; align-items: center;">
												<span><?php echo esc_html( $check['details'] ); ?></span>
												<?php if ( $check['status'] !== 'passed' ) : ?>
													<span class="dashicons dashicons-arrow-down-alt2" style="color: var(--tc-text-muted); font-size: 16px;"></span>
												<?php endif; ?>
											</div>
										</td>
									</tr>
									<?php if ( $check['status'] !== 'passed' ) : ?>
										<tr id="<?php echo esc_attr( $row_id ); ?>" style="display: none;">
											<td colspan="3" style="padding: 16px 20px;">
												<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; font-size: 13px; line-height: 1.6;">
													<div>
														<p style="margin: 0 0 8px;"><strong><?php esc_html_e( 'Technical Reason', 'trackcommerce-pro' ); ?>:</strong></p>
														<p style="margin: 0 0 10px; font-family: var(--tc-font-mono); font-size: 11px; background: #ffffff; padding: 10px; border-radius: 6px; color: var(--tc-text-main); border: 1px solid var(--tc-border);"><?php echo esc_html( $check['technical_reason'] ); ?></p>
														<p style="margin: 0;"><strong><?php esc_html_e( 'Business Impact', 'trackcommerce-pro' ); ?>:</strong> <span style="color: var(--tc-danger);"><?php echo esc_html( $check['business_impact'] ); ?></span></p>
													</div>
													<div>
														<p style="margin: 0 0 8px;"><strong><?php esc_html_e( 'Recommended Fix', 'trackcommerce-pro' ); ?>:</strong></p>
														<p style="margin: 0 0 12px; font-weight: 600; color: var(--tc-success); background: var(--tc-success-light); padding: 8px 12px; border-radius: 6px; border: 1px solid rgba(22,163,74,0.2);">💡 <?php echo esc_html( $check['recommended_fix'] ); ?></p>
														<?php if ( ! empty( $check['doc_link'] ) ) : ?>
															<p style="margin: 0;"><strong><?php esc_html_e( 'Related Documentation', 'trackcommerce-pro' ); ?>:</strong> <a href="<?php echo esc_url( $check['doc_link'] ); ?>" target="_blank" rel="noopener noreferrer" style="color: var(--tc-primary); text-decoration: underline;"><?php esc_html_e( 'View Setup Guide', 'trackcommerce-pro' ); ?> ↗</a></p>
														<?php endif; ?>
													</div>
												</div>
											</td>
										</tr>
									<?php endif; ?>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
			</div>

			<script>
				function tcProToggleVerifyRow(rowId) {
					var el = document.getElementById(rowId);
					if (el) {
						el.style.display = (el.style.display === 'none') ? 'table-row' : 'none';
					}
				}

				function tcProRunFullVerification() {
					var btn = document.getElementById('tc-pro-start-verification-btn');
					var btnIcon = document.getElementById('tc-pro-verify-icon');
					var btnText = document.getElementById('tc-pro-verify-btn-text');
					var progressBox = document.getElementById('tc-pro-verification-progress-box');
					var progressBar = document.getElementById('tc-pro-progress-bar');
					var progressPct = document.getElementById('tc-pro-progress-percentage');
					var progressStepText = document.getElementById('tc-pro-progress-step-text');

					btn.disabled = true;
					btnIcon.classList.add('spin');
					btnText.innerText = '<?php echo esc_js( __( 'Verifying Setup...', 'trackcommerce-pro' ) ); ?>';

					progressBox.style.display = 'block';
					progressBar.style.width = '0%';
					progressPct.innerText = '0%';

					var steps = [
						{ pct: 15, text: '<?php echo esc_js( __( 'Staging enterprise verification parameters...', 'trackcommerce-pro' ) ); ?>' },
						{ pct: 35, text: '<?php echo esc_js( __( 'Pinging Google Tag Manager container & server GTM gateways...', 'trackcommerce-pro' ) ); ?>' },
						{ pct: 55, text: '<?php echo esc_js( __( 'Querying Google Analytics 4 API streams...', 'trackcommerce-pro' ) ); ?>' },
						{ pct: 75, text: '<?php echo esc_js( __( 'Checking Meta Pixel tag configurations and Conversions API deduplication payloads...', 'trackcommerce-pro' ) ); ?>' },
						{ pct: 90, text: '<?php echo esc_js( __( 'Validating window.dataLayer schema structures & Consent Mode v2...', 'trackcommerce-pro' ) ); ?>' }
					];

					var stepIndex = 0;
					function runNextStep() {
						if (stepIndex < steps.length) {
							progressBar.style.width = steps[stepIndex].pct + '%';
							progressPct.innerText = steps[stepIndex].pct + '%';
							progressStepText.innerText = steps[stepIndex].text;
							stepIndex++;
							setTimeout(runNextStep, 300);
						} else {
							jQuery.ajax({
								url: ajaxurl,
								type: 'POST',
								data: {
									action: 'tc_pro_run_verification',
									_wpnonce: '<?php echo esc_js( wp_create_nonce( "tc_pro_run_verification_nonce" ) ); ?>'
								},
								success: function(response) {
									progressBar.style.width = '100%';
									progressPct.innerText = '100%';
									progressStepText.innerText = '<?php echo esc_js( __( 'Verification finished successfully!', 'trackcommerce-pro' ) ); ?>';

									if (response.success) {
										setTimeout(function() {
											location.reload();
										}, 300);
									} else {
										alert('Verification error: ' + (response.data ? response.data.message : 'Unknown response.'));
										resetBtn();
									}
								},
								error: function() {
									alert('Server connection timed out or failed to execute.');
									resetBtn();
								}
							});
						}
					}

					function resetBtn() {
						btn.disabled = false;
						btnIcon.classList.remove('spin');
						btnText.innerText = '<?php echo esc_js( __( 'Verify Tracking Setup', 'trackcommerce-pro' ) ); ?>';
						progressBox.style.display = 'none';
					}

					setTimeout(runNextStep, 100);
				}
			</script>
		</div>

		<!-- Tracking Auto Diagnostics Panel (Enterprise Upgrade v1.4) -->
		<?php
		$diag_engine = isset( $loader->auto_diagnostics ) ? $loader->auto_diagnostics : null;
		$diag_report = $diag_engine ? $diag_engine->get_report() : array(
			'score' => 100,
			'counts' => array( 'critical' => 0, 'warning' => 0, 'optimization' => 0 ),
			'issues' => array(),
			'last_scan' => current_time( 'mysql' ),
		);
		$diag_score = $diag_report['score'];
		$diag_issues = $diag_report['issues'];
		$diag_counts = $diag_report['counts'];
		?>
		<div class="tc-tab-content tc-pro-diagnostics-container" id="tc-tab-diagnostics">
			<div class="tc-section-header">
				<div class="tc-section-header-left">
					<div class="tc-section-accent" style="background: linear-gradient(180deg, var(--tc-success) 0%, var(--tc-primary) 100%);"></div>
					<h2 class="tc-section-title">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
						<?php esc_html_e( 'Automated Tracking Diagnostics (v1.4)', 'trackcommerce-pro' ); ?>
					</h2>
				</div>
				<div>
					<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=trackcommerce-pro&action=tc_pro_run_diagnostics' ), 'tc_pro_run_diagnostics_nonce', '_wpnonce' ) ); ?>" 
					   class="button button-primary">
						<?php esc_html_e( 'Trigger Diagnostic Scan Now', 'trackcommerce-pro' ); ?>
					</a>
				</div>
			</div>

			<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px; margin-bottom: 24px; background: var(--tc-surface); padding: 24px; border-radius: var(--tc-radius-md); border: 1px solid var(--tc-border);">
				<div style="text-align: center; border-right: 1px solid var(--tc-border); padding-right: 24px; display: flex; flex-direction: column; justify-content: center; align-items: center;">
					<div class="tc-score-label" style="margin-bottom: 10px;">
						<?php esc_html_e( 'Diagnostics Health Score', 'trackcommerce-pro' ); ?>
					</div>
					<div class="tc-score-display" style="font-size: 48px; font-weight: 900; color: <?php echo $diag_score >= 85 ? 'var(--tc-success)' : ( $diag_score >= 70 ? 'var(--tc-warning)' : 'var(--tc-danger)' ); ?>;">
						<?php echo esc_html( $diag_score ); ?>/100
					</div>
					<div class="tc-progress-track" style="width: 100%; max-width: 160px; margin: 12px 0;">
						<div class="tc-progress-fill <?php echo $diag_score >= 85 ? 'tc-progress-green' : ( $diag_score >= 70 ? 'tc-progress-orange' : 'tc-progress-red' ); ?>" style="width: <?php echo esc_attr( $diag_score ); ?>%;"></div>
					</div>
					<div style="font-size: 11px; color: var(--tc-text-muted);">
						<?php printf( esc_html__( 'Last Scan: %s', 'trackcommerce-pro' ), esc_html( $diag_report['last_scan'] ) ); ?>
					</div>
				</div>

				<div style="display: flex; flex-direction: column; justify-content: center; gap: 16px;">
					<div style="font-size: 14px; font-weight: 700; color: var(--tc-text-main);">
						<?php esc_html_e( 'Detected Issues Breakdown:', 'trackcommerce-pro' ); ?>
					</div>
					<div style="display: flex; gap: 16px; align-items: center; flex-wrap: wrap;">
						<span class="badge badge-danger" style="padding: 6px 14px; font-size: 12px;">🔴 <?php echo esc_html( $diag_counts['critical'] ); ?> <?php esc_html_e( 'Critical', 'trackcommerce-pro' ); ?></span>
						<span class="badge badge-warning" style="padding: 6px 14px; font-size: 12px;">🟠 <?php echo esc_html( $diag_counts['warning'] ); ?> <?php esc_html_e( 'Warning', 'trackcommerce-pro' ); ?></span>
						<span class="badge badge-success" style="padding: 6px 14px; font-size: 12px;">🟢 <?php echo esc_html( $diag_counts['optimization'] ); ?> <?php esc_html_e( 'Optimization', 'trackcommerce-pro' ); ?></span>
					</div>
				</div>
			</div>

			<!-- Diagnostics Issues Table -->
			<div class="tc-table-scroll">
				<table class="wp-list-table widefat fixed striped" id="tc-pro-diag-table">
					<thead>
						<tr>
							<th style="width: 150px;"><?php esc_html_e( 'Affected System', 'trackcommerce-pro' ); ?></th>
							<th style="width: 120px;"><?php esc_html_e( 'Severity', 'trackcommerce-pro' ); ?></th>
							<th style="width: 250px;"><?php esc_html_e( 'Problem / Issue', 'trackcommerce-pro' ); ?></th>
							<th><?php esc_html_e( 'Impact & Reason', 'trackcommerce-pro' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $diag_issues ) ) : ?>
							<tr>
								<td colspan="4" style="text-align: center; padding: 30px; color: var(--tc-success); font-weight: 600;">
									✔ <?php esc_html_e( 'Outstanding calibration! No tracking diagnostics issues detected.', 'trackcommerce-pro' ); ?>
								</td>
							</tr>
						<?php else : ?>
							<?php foreach ( $diag_issues as $issue ) : ?>
								<?php
								$issue_row_id = 'tc_diag_row_' . esc_attr( $issue['id'] );
								$severity_badge = 'badge-danger';
								$severity_text = __( 'Critical', 'trackcommerce-pro' );
								$severity_color = 'var(--tc-danger)';
								if ( $issue['severity'] === 'High' || $issue['severity'] === 'Medium' ) {
									$severity_badge = 'badge-warning';
									$severity_text = esc_html( $issue['severity'] );
									$severity_color = 'var(--tc-warning)';
								} elseif ( $issue['severity'] === 'Low' ) {
									$severity_badge = 'badge-info';
									$severity_text = __( 'Low', 'trackcommerce-pro' );
									$severity_color = 'var(--tc-primary)';
								}
								?>
								<tr style="cursor: pointer;" onclick="tcProToggleDiagRow('<?php echo esc_js( $issue_row_id ); ?>')">
									<td><span class="badge badge-neutral"><?php echo esc_html( $issue['affected_system'] ); ?></span></td>
									<td><span class="badge <?php echo $severity_badge; ?>"><?php echo esc_html( $severity_text ); ?></span></td>
									<td><strong><?php echo esc_html( $issue['problem'] ); ?></strong></td>
									<td>
										<div style="font-size: 12px; color: var(--tc-text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 450px;">
											<strong><?php esc_html_e( 'Impact', 'trackcommerce-pro' ); ?>:</strong> <?php echo esc_html( $issue['impact'] ); ?>
										</div>
									</td>
								</tr>
								<tr id="<?php echo esc_attr( $issue_row_id ); ?>" style="display: none;">
									<td colspan="4" style="padding: 16px 20px; border-left: 4px solid <?php echo $severity_color; ?>;">
										<div style="font-size: 13px; line-height: 1.6; display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
											<div>
												<p style="margin: 0 0 8px;"><strong><?php esc_html_e( 'Problem Name', 'trackcommerce-pro' ); ?>:</strong> <?php echo esc_html( $issue['problem'] ); ?></p>
												<p style="margin: 0 0 8px;"><strong><?php esc_html_e( 'Affected System', 'trackcommerce-pro' ); ?>:</strong> <?php echo esc_html( $issue['affected_system'] ); ?></p>
												<p style="margin: 0 0 8px;"><strong><?php esc_html_e( 'Detected Time', 'trackcommerce-pro' ); ?>:</strong> <code style="font-family: var(--tc-font-mono); font-size: 11px;"><?php echo esc_html( $issue['detected_time'] ); ?></code></p>
												<p style="margin: 0;"><strong><?php esc_html_e( 'Impact', 'trackcommerce-pro' ); ?>:</strong> <span style="color: var(--tc-danger);"><?php echo esc_html( $issue['impact'] ); ?></span></p>
											</div>
											<div>
												<p style="margin: 0 0 8px;"><strong><?php esc_html_e( 'Technical Reason', 'trackcommerce-pro' ); ?>:</strong></p>
												<p style="margin: 0 0 12px; font-family: var(--tc-font-mono); font-size: 11px; background: #ffffff; padding: 10px; border-radius: 6px; color: var(--tc-text-main); border: 1px solid var(--tc-border);"><?php echo esc_html( $issue['technical_reason'] ); ?></p>
												<p style="margin: 0 0 4px;"><strong><?php esc_html_e( 'Recommended Fix', 'trackcommerce-pro' ); ?>:</strong></p>
												<p style="margin: 0; font-weight: 600; color: var(--tc-success); background: var(--tc-success-light); padding: 8px 12px; border-radius: 6px; border: 1px solid rgba(22,163,74,0.2);">💡 <?php echo esc_html( $issue['recommended_fix'] ); ?></p>
											</div>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<script>
				function tcProToggleDiagRow(rowId) {
					var el = document.getElementById(rowId);
					if (el) {
						el.style.display = (el.style.display === 'none') ? 'table-row' : 'none';
					}
				}
			</script>
		</div>

		<!-- Ecommerce Funnel Analytics System -->
		<?php
		$funnel_engine  = isset( $loader->funnel_engine ) ? $loader->funnel_engine : null;
		$funnel_summary = $funnel_engine ? $funnel_engine->get_funnel_summary( 'all', 'all' ) : array();
		$kpis           = isset( $funnel_summary['kpis'] ) ? $funnel_summary['kpis'] : array();
		$steps          = isset( $funnel_summary['steps'] ) ? $funnel_summary['steps'] : array();
		$drop_diag      = isset( $funnel_summary['drop_off_analysis'] ) ? $funnel_summary['drop_off_analysis'] : array();
		$raw_events     = isset( $funnel_summary['raw_events'] ) ? $funnel_summary['raw_events'] : array();
		?>
		<div class="tc-tab-content tc-pro-funnels-container" id="tc-tab-funnels">
			<div class="tc-section-header">
				<div class="tc-section-header-left">
					<div class="tc-section-accent" style="background: linear-gradient(180deg, #0071e3 0%, #8b5cf6 100%);"></div>
					<div>
						<h2 class="tc-section-title">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 3H2l8 9.46V19l4 2v-8.54L22 3z"></path></svg>
							<?php esc_html_e( 'Ecommerce Funnel Analytics', 'trackcommerce-pro' ); ?>
						</h2>
						<p style="margin: 4px 0 0 0; font-size: 13px; color: var(--tc-text-muted);">
							<?php esc_html_e( 'Track shopper progression from arrival to purchase, pinpoint drop-off friction points, and attribute campaign performance.', 'trackcommerce-pro' ); ?>
						</p>
					</div>
				</div>
				<div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
					<!-- Campaign / Channel Selector -->
					<select id="tc-funnel-channel-filter" onchange="tcProFetchFunnelData();" style="padding: 6px 12px; font-size: 13px; font-weight: 600; border-radius: var(--tc-radius-sm); border: 1px solid var(--tc-border);">
						<option value="all"><?php esc_html_e( 'All Traffic Channels', 'trackcommerce-pro' ); ?></option>
						<option value="facebook_ads"><?php esc_html_e( 'Facebook Ads', 'trackcommerce-pro' ); ?></option>
						<option value="google_ads"><?php esc_html_e( 'Google Ads', 'trackcommerce-pro' ); ?></option>
						<option value="organic_search"><?php esc_html_e( 'Organic Search', 'trackcommerce-pro' ); ?></option>
						<option value="direct"><?php esc_html_e( 'Direct Traffic', 'trackcommerce-pro' ); ?></option>
					</select>

					<!-- Time Range Selector -->
					<select id="tc-funnel-timerange-filter" onchange="tcProFetchFunnelData();" style="padding: 6px 12px; font-size: 13px; font-weight: 600; border-radius: var(--tc-radius-sm); border: 1px solid var(--tc-border);">
						<option value="all"><?php esc_html_e( 'All Time', 'trackcommerce-pro' ); ?></option>
						<option value="30days"><?php esc_html_e( 'Last 30 Days', 'trackcommerce-pro' ); ?></option>
						<option value="7days"><?php esc_html_e( 'Last 7 Days', 'trackcommerce-pro' ); ?></option>
					</select>

					<!-- Advanced Mode Toggle -->
					<button type="button" class="button button-secondary" onclick="tcProToggleFunnelTechView();">
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>
						<span id="tc-funnel-tech-toggle-label"><?php esc_html_e( 'Advanced Raw Log', 'trackcommerce-pro' ); ?></span>
					</button>

					<!-- Reset Funnel Data -->
					<button type="button" class="button button-secondary" onclick="tcProResetFunnelData();" title="<?php esc_attr_e( 'Reset Funnel Cache', 'trackcommerce-pro' ); ?>">
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 4v6h-6"></path><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path></svg>
					</button>
				</div>
			</div>

			<!-- Funnel KPIs Row -->
			<div class="tc-kpi-grid" style="margin-bottom: 24px;">
				<div class="tc-kpi-card">
					<div class="tc-kpi-header">
						<div class="tc-kpi-title"><?php esc_html_e( 'Top-Funnel Visitors', 'trackcommerce-pro' ); ?></div>
						<div class="tc-kpi-icon" style="background: var(--tc-primary-light); color: var(--tc-primary);">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
						</div>
					</div>
					<div class="tc-kpi-value" id="tc-fn-kpi-visitors"><?php echo esc_html( number_format_i18n( isset( $kpis['total_visitors'] ) ? $kpis['total_visitors'] : 0 ) ); ?></div>
					<div class="tc-kpi-desc"><?php esc_html_e( 'Unique landing sessions', 'trackcommerce-pro' ); ?></div>
				</div>

				<div class="tc-kpi-card">
					<div class="tc-kpi-header">
						<div class="tc-kpi-title"><?php esc_html_e( 'Overall Funnel Conversion', 'trackcommerce-pro' ); ?></div>
						<div class="tc-kpi-icon" style="background: var(--tc-success-light); color: var(--tc-success);">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
						</div>
					</div>
					<div class="tc-kpi-value" id="tc-fn-kpi-conversion"><?php echo esc_html( isset( $kpis['overall_conversion'] ) ? $kpis['overall_conversion'] : 0 ); ?>%</div>
					<div class="tc-kpi-desc"><?php esc_html_e( 'Visitor to Purchase completion', 'trackcommerce-pro' ); ?></div>
				</div>

				<div class="tc-kpi-card">
					<div class="tc-kpi-header">
						<div class="tc-kpi-title"><?php esc_html_e( 'Net Funnel Revenue', 'trackcommerce-pro' ); ?></div>
						<div class="tc-kpi-icon" style="background: var(--tc-purple-light); color: var(--tc-purple);">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
						</div>
					</div>
					<div class="tc-kpi-value" id="tc-fn-kpi-revenue"><?php echo esc_html( wc_price( isset( $kpis['total_revenue'] ) ? $kpis['total_revenue'] : 0 ) ); ?></div>
					<div class="tc-kpi-desc"><?php esc_html_e( 'Confirmed purchase revenue', 'trackcommerce-pro' ); ?></div>
				</div>

				<div class="tc-kpi-card">
					<div class="tc-kpi-header">
						<div class="tc-kpi-title"><?php esc_html_e( 'Completed Orders', 'trackcommerce-pro' ); ?></div>
						<div class="tc-kpi-icon" style="background: var(--tc-warning-light); color: #d97706;">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
						</div>
					</div>
					<div class="tc-kpi-value" id="tc-fn-kpi-orders"><?php echo esc_html( number_format_i18n( isset( $kpis['completed_orders'] ) ? $kpis['completed_orders'] : 0 ) ); ?></div>
					<div class="tc-kpi-desc"><?php esc_html_e( 'Successful conversions', 'trackcommerce-pro' ); ?></div>
				</div>
			</div>

			<!-- Visual Funnel Pipeline & Drop-off Analysis Split -->
			<div style="display: grid; grid-template-columns: 1.8fr 1.2fr; gap: 24px; margin-bottom: 24px;">
				<!-- Funnel Steps Visualizer Column -->
				<div style="background: var(--tc-surface); padding: 24px; border-radius: var(--tc-radius-card); border: 1px solid var(--tc-border);">
					<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; padding-bottom: 12px; border-bottom: 1px solid var(--tc-border-subtle);">
						<h3 style="font-size: 16px; font-weight: 700; margin: 0; color: var(--tc-text-main); display: flex; align-items: center; gap: 8px;">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
							<?php esc_html_e( 'Conversion Funnel Progression', 'trackcommerce-pro' ); ?>
						</h3>
						<span class="tc-badge badge-info"><?php esc_html_e( 'Real-time Telemetry', 'trackcommerce-pro' ); ?></span>
					</div>

					<div class="tc-funnel-sequence" id="tc-funnel-steps-container">
						<?php if ( ! empty( $steps ) ) : ?>
							<?php foreach ( $steps as $step_key => $st ) : ?>
								<div class="tc-funnel-step-card" id="tc-fn-step-<?php echo esc_attr( $step_key ); ?>">
									<div class="tc-funnel-step-header">
										<div class="tc-funnel-step-title">
											<?php echo esc_html( $st['title'] ); ?>
										</div>
										<div class="tc-funnel-step-metrics">
											<span style="font-weight: 700; color: var(--tc-text-main); font-size: 14px;">
												<?php echo esc_html( number_format_i18n( $st['users'] ) ); ?> <?php esc_html_e( 'users', 'trackcommerce-pro' ); ?>
											</span>
											<span style="color: var(--tc-text-muted); font-size: 12px;">
												(<?php echo esc_html( number_format_i18n( $st['count'] ) ); ?> <?php esc_html_e( 'events', 'trackcommerce-pro' ); ?>)
											</span>
											<?php if ( $st['value'] > 0 ) : ?>
												<span class="tc-badge badge-success" style="font-size: 12px;">
													<?php echo esc_html( wc_price( $st['value'] ) ); ?>
												</span>
											<?php endif; ?>
										</div>
									</div>

									<div class="tc-funnel-bar-wrapper">
										<div class="tc-funnel-bar-fill" style="width: <?php echo esc_attr( max( $st['conversion_from_top'], 4 ) ); ?>%;"></div>
									</div>

									<div style="display: flex; align-items: center; justify-content: space-between; font-size: 12px; color: var(--tc-text-muted);">
										<div>
											<strong><?php echo esc_html( $st['conversion_from_top'] ); ?>%</strong> <?php esc_html_e( 'of total visitors reached here', 'trackcommerce-pro' ); ?>
										</div>
										<?php if ( $step_key !== 'page_view' && $step_key !== 'refund' ) : ?>
											<div>
												<span style="color: var(--tc-success); font-weight: 600;">✔ <?php echo esc_html( $st['step_conversion'] ); ?>% <?php esc_html_e( 'converted', 'trackcommerce-pro' ); ?></span>
												<span style="margin: 0 4px; color: var(--tc-border);">|</span>
												<span style="color: var(--tc-danger); font-weight: 600;">✖ <?php echo esc_html( $st['drop_off_pct'] ); ?>% <?php esc_html_e( 'dropped', 'trackcommerce-pro' ); ?></span>
											</div>
										<?php endif; ?>
									</div>
								</div>

								<?php if ( $step_key !== 'refund' && $step_key !== 'purchase' ) : ?>
									<div class="tc-funnel-connector">
										<div class="tc-funnel-connector-pill">
											↓ <?php echo esc_html( $st['drop_off_pct'] ); ?>% <?php esc_html_e( 'drop-off', 'trackcommerce-pro' ); ?> (<?php echo esc_html( number_format_i18n( $st['drop_off_users'] ) ); ?> <?php esc_html_e( 'shoppers left', 'trackcommerce-pro' ); ?>)
										</div>
									</div>
								<?php endif; ?>
							<?php endforeach; ?>
						<?php endif; ?>
					</div>
				</div>

				<!-- Drop-off Analysis Diagnostics Column -->
				<div style="display: flex; flex-direction: column; gap: 20px;">
					<!-- Highest Friction Drop Card -->
					<div style="background: #fef2f2; border: 1px solid #fca5a5; border-radius: var(--tc-radius-card); padding: 24px;" id="tc-fn-drop-card">
						<div style="display: flex; align-items: center; gap: 10px; margin-bottom: 12px;">
							<div style="width: 36px; height: 36px; border-radius: var(--tc-radius-md); background: #fee2e2; color: var(--tc-danger); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
								<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
							</div>
							<div>
								<h4 style="font-size: 15px; font-weight: 800; color: #991b1b; margin: 0;">
									<?php esc_html_e( 'Highest Funnel Friction Detected', 'trackcommerce-pro' ); ?>
								</h4>
								<span style="font-size: 12px; color: #7f1d1d;" id="tc-fn-drop-stage">
									<?php echo esc_html( isset( $drop_diag['from_step'] ) ? $drop_diag['from_step'] : '' ); ?> ➔ <?php echo esc_html( isset( $drop_diag['to_step'] ) ? $drop_diag['to_step'] : '' ); ?>
								</span>
							</div>
						</div>

						<div style="background: #ffffff; padding: 16px; border-radius: var(--tc-radius-md); border: 1px solid #fecaca; margin-bottom: 16px;">
							<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
								<span style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: #991b1b;">
									<?php esc_html_e( 'Drop-off Rate', 'trackcommerce-pro' ); ?>
								</span>
								<span style="font-size: 22px; font-weight: 900; color: #dc2626;" id="tc-fn-drop-rate">
									<?php echo esc_html( isset( $drop_diag['drop_off_pct'] ) ? $drop_diag['drop_off_pct'] : '0' ); ?>%
								</span>
							</div>
							<div style="font-size: 12px; color: var(--tc-text-muted);" id="tc-fn-drop-users">
								<?php echo esc_html( number_format_i18n( isset( $drop_diag['lost_users'] ) ? $drop_diag['lost_users'] : 0 ) ); ?> <?php esc_html_e( 'shoppers abandoned at this transition stage.', 'trackcommerce-pro' ); ?>
							</div>
						</div>

						<h5 style="font-size: 13px; font-weight: 700; color: #991b1b; margin: 0 0 8px 0; text-transform: uppercase; letter-spacing: 0.05em;">
							<?php esc_html_e( 'Probable Causes:', 'trackcommerce-pro' ); ?>
						</h5>
						<ul id="tc-fn-drop-causes" style="margin: 0 0 16px 0; padding-left: 20px; font-size: 12px; color: #7f1d1d; line-height: 1.6;">
							<?php if ( ! empty( $drop_diag['possible_causes'] ) ) : ?>
								<?php foreach ( $drop_diag['possible_causes'] as $cause ) : ?>
									<li><?php echo esc_html( $cause ); ?></li>
								<?php endforeach; ?>
							<?php endif; ?>
						</ul>

						<h5 style="font-size: 13px; font-weight: 700; color: #166534; margin: 0 0 8px 0; text-transform: uppercase; letter-spacing: 0.05em;">
							<?php esc_html_e( 'Recommended Fixes:', 'trackcommerce-pro' ); ?>
						</h5>
						<ul id="tc-fn-drop-fixes" style="margin: 0; padding-left: 20px; font-size: 12px; color: #14532d; line-height: 1.6;">
							<?php if ( ! empty( $drop_diag['recommended_fixes'] ) ) : ?>
								<?php foreach ( $drop_diag['recommended_fixes'] as $fix ) : ?>
									<li><strong>✔</strong> <?php echo esc_html( $fix ); ?></li>
								<?php endforeach; ?>
							<?php endif; ?>
						</ul>
					</div>
				</div>
			</div>

			<!-- Advanced Raw Event Stream Panel (Collapsible / Toggle) -->
			<div id="tc-funnel-tech-view" style="display: none; background: #ffffff; padding: 24px; border-radius: var(--tc-radius-card); border: 1px solid var(--tc-border); margin-top: 24px;">
				<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--tc-border-subtle);">
					<h3 style="font-size: 16px; font-weight: 700; margin: 0; color: var(--tc-text-main); display: flex; align-items: center; gap: 8px;">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>
						<?php esc_html_e( 'Advanced Funnel Event Stream', 'trackcommerce-pro' ); ?>
					</h3>
					<span class="tc-badge badge-neutral"><?php esc_html_e( 'Raw Technical Telemetry', 'trackcommerce-pro' ); ?></span>
				</div>

				<div class="tc-table-scroll">
					<table class="wp-list-table widefat fixed striped" id="tc-funnel-raw-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Event Name', 'trackcommerce-pro' ); ?></th>
								<th><?php esc_html_e( 'Event ID', 'trackcommerce-pro' ); ?></th>
								<th><?php esc_html_e( 'Timestamp', 'trackcommerce-pro' ); ?></th>
								<th><?php esc_html_e( 'Source / Medium', 'trackcommerce-pro' ); ?></th>
								<th><?php esc_html_e( 'Campaign', 'trackcommerce-pro' ); ?></th>
								<th><?php esc_html_e( 'Session ID', 'trackcommerce-pro' ); ?></th>
								<th><?php esc_html_e( 'Value', 'trackcommerce-pro' ); ?></th>
							</tr>
						</thead>
						<tbody id="tc-funnel-raw-tbody">
							<?php if ( ! empty( $raw_events ) ) : ?>
								<?php foreach ( $raw_events as $re ) : ?>
									<tr>
										<td>
											<span class="tc-badge badge-info" style="font-family: var(--tc-font-mono);">
												<?php echo esc_html( $re['event_name'] ); ?>
											</span>
										</td>
										<td style="font-family: var(--tc-font-mono); font-size: 11px;">
											<?php echo esc_html( $re['event_id'] ); ?>
										</td>
										<td style="font-size: 12px; color: var(--tc-text-muted);">
											<?php echo esc_html( $re['timestamp'] ); ?>
										</td>
										<td>
											<strong><?php echo esc_html( $re['source'] ); ?></strong>
										</td>
										<td style="font-size: 12px;">
											<?php echo esc_html( $re['campaign'] ); ?>
										</td>
										<td style="font-family: var(--tc-font-mono); font-size: 11px; color: var(--tc-text-muted);">
											<?php echo esc_html( $re['session_id'] ); ?>
										</td>
										<td>
											<strong><?php echo esc_html( $re['value'] > 0 ? wc_price( $re['value'] ) : '-' ); ?></strong>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php else : ?>
								<tr>
									<td colspan="7" style="text-align: center; color: var(--tc-text-muted);">
										<?php esc_html_e( 'No raw funnel events recorded yet.', 'trackcommerce-pro' ); ?>
									</td>
								</tr>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>

			<script>
				function tcProToggleFunnelTechView() {
					var el = document.getElementById('tc-funnel-tech-view');
					var label = document.getElementById('tc-funnel-tech-toggle-label');
					if (el) {
						if (el.style.display === 'none') {
							el.style.display = 'block';
							if (label) label.innerText = 'Hide Raw Log';
						} else {
							el.style.display = 'none';
							if (label) label.innerText = 'Advanced Raw Log';
						}
					}
				}

				function tcProFetchFunnelData() {
					var channel = document.getElementById('tc-funnel-channel-filter').value;
					var timeRange = document.getElementById('tc-funnel-timerange-filter').value;

					jQuery.post(ajaxurl, {
						action: 'tc_pro_get_funnel_data',
						channel: channel,
						time_range: timeRange,
						nonce: '<?php echo esc_js( wp_create_nonce( 'tc_pro_admin_action' ) ); ?>'
					}, function(response) {
						if (response.success && response.data) {
							var data = response.data;
							// Update KPIs
							if (data.kpis) {
								document.getElementById('tc-fn-kpi-visitors').innerText = Number(data.kpis.total_visitors).toLocaleString();
								document.getElementById('tc-fn-kpi-conversion').innerText = data.kpis.overall_conversion + '%';
								document.getElementById('tc-fn-kpi-orders').innerText = Number(data.kpis.completed_orders).toLocaleString();
							}

							// Update drop-off analysis card
							if (data.drop_off_analysis) {
								var da = data.drop_off_analysis;
								document.getElementById('tc-fn-drop-stage').innerText = da.from_step + ' ➔ ' + da.to_step;
								document.getElementById('tc-fn-drop-rate').innerText = da.drop_off_pct + '%';
								document.getElementById('tc-fn-drop-users').innerText = Number(da.lost_users).toLocaleString() + ' shoppers abandoned at this transition stage.';

								var causesList = document.getElementById('tc-fn-drop-causes');
								causesList.innerHTML = '';
								if (da.possible_causes) {
									da.possible_causes.forEach(function(c) {
										var li = document.createElement('li');
										li.innerText = c;
										causesList.appendChild(li);
									});
								}

								var fixesList = document.getElementById('tc-fn-drop-fixes');
								fixesList.innerHTML = '';
								if (da.recommended_fixes) {
									da.recommended_fixes.forEach(function(f) {
										var li = document.createElement('li');
										li.innerHTML = '<strong>✔</strong> ' + f;
										fixesList.appendChild(li);
									});
								}
							}
						}
					});
				}

				function tcProResetFunnelData() {
					if (!confirm('Are you sure you want to reset all funnel metrics?')) return;

					jQuery.post(ajaxurl, {
						action: 'tc_pro_reset_funnel_data',
						nonce: '<?php echo esc_js( wp_create_nonce( 'tc_pro_admin_action' ) ); ?>'
					}, function(response) {
						if (response.success) {
							location.reload();
						}
					});
				}
			</script>
		</div>

		<!-- Pixel Quality Inspector (Enterprise Upgrade v1.3) -->
		<?php
		$pq_inspector = isset( $loader->pixel_quality_inspector ) ? $loader->pixel_quality_inspector : null;
		$pq_score = $pq_inspector ? $pq_inspector->get_average_quality_score() : 100;
		$pq_logs = $pq_inspector ? $pq_inspector->get_recent_logs() : array();
		?>
		<div class="tc-tab-content tc-pro-pixel-inspector-container" id="tc-tab-pixel-quality">
			<div class="tc-section-header">
				<div class="tc-section-header-left">
					<div class="tc-section-accent" style="background: linear-gradient(180deg, var(--tc-warning) 0%, var(--tc-danger) 100%);"></div>
					<h2 class="tc-section-title">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
						<?php esc_html_e( 'Enterprise Pixel Quality Inspector (v1.3)', 'trackcommerce-pro' ); ?>
					</h2>
				</div>
				<div>
					<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=trackcommerce-pro&action=tc_pro_clear_pixel_logs' ), 'tc_pro_clear_pixel_logs_nonce', '_wpnonce' ) ); ?>" 
					   class="button button-secondary"
					   onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to reset and clear all Pixel Quality logs?', 'trackcommerce-pro' ); ?>');">
						<?php esc_html_e( 'Reset Quality Log Cache', 'trackcommerce-pro' ); ?>
					</a>
				</div>
			</div>

			<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 24px; margin-bottom: 24px; background: var(--tc-surface); padding: 24px; border-radius: var(--tc-radius-md); border: 1px solid var(--tc-border);">
				<div style="text-align: center; border-right: 1px solid var(--tc-border); padding-right: 24px; display: flex; flex-direction: column; justify-content: center; align-items: center;">
					<div class="tc-score-label" style="margin-bottom: 10px;">
						<?php esc_html_e( 'Overall Event Quality Score', 'trackcommerce-pro' ); ?>
					</div>
					<div class="tc-score-display" style="font-size: 48px; font-weight: 900; color: <?php echo $pq_score >= 85 ? 'var(--tc-success)' : ( $pq_score >= 70 ? 'var(--tc-warning)' : 'var(--tc-danger)' ); ?>;">
						<?php echo esc_html( $pq_score ); ?>%
					</div>
					<div class="tc-progress-track" style="width: 100%; max-width: 160px; margin: 12px 0;">
						<div class="tc-progress-fill <?php echo $pq_score >= 85 ? 'tc-progress-green' : ( $pq_score >= 70 ? 'tc-progress-orange' : 'tc-progress-red' ); ?>" style="width: <?php echo esc_attr( $pq_score ); ?>%;"></div>
					</div>
					<div style="font-size: 12px; font-weight: 600; color: var(--tc-text-main);">
						<?php
						if ( $pq_score >= 85 ) {
							esc_html_e( 'Perfect / Optimal Calibrated', 'trackcommerce-pro' );
						} elseif ( $pq_score >= 70 ) {
							esc_html_e( 'Needs Calibration & Tuning', 'trackcommerce-pro' );
						} else {
							esc_html_e( 'Critical Parameters Missing!', 'trackcommerce-pro' );
						}
						?>
					</div>
				</div>

				<div>
					<div style="font-size: 14px; font-weight: 700; color: var(--tc-text-main); margin-bottom: 10px; display: flex; align-items: center; gap: 6px;">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
						<?php esc_html_e( 'Actionable Optimization Recommendations:', 'trackcommerce-pro' ); ?>
					</div>
					<ul style="margin: 0; padding-left: 18px; font-size: 13px; line-height: 1.6; color: var(--tc-text-muted); list-style-type: disc;">
						<?php
						$has_action_item = false;
						$missing_trans_id = false;
						$missing_capi_user = false;
						$unhashed_capi = false;

						foreach ( $pq_logs as $log ) {
							if ( ! empty( $log['errors'] ) ) {
								foreach ( $log['errors'] as $err ) {
									if ( strpos( strtolower( $err ), 'transaction_id' ) !== false || strpos( strtolower( $err ), 'transaction id' ) !== false ) {
										$missing_trans_id = true;
									}
									if ( strpos( strtolower( $err ), 'user_data' ) !== false ) {
										$missing_capi_user = true;
									}
									if ( strpos( strtolower( $err ), 'sha-256' ) !== false ) {
										$unhashed_capi = true;
									}
								}
							}
						}

						if ( $missing_trans_id ) {
							$has_action_item = true;
							echo '<li><strong style="color: var(--tc-danger);">' . esc_html__( 'Critical', 'trackcommerce-pro' ) . ':</strong> ' . esc_html__( 'Purchase events are missing transaction IDs. Ensure order variables are populated in WooCommerce.', 'trackcommerce-pro' ) . '</li>';
						}
						if ( $missing_capi_user ) {
							$has_action_item = true;
							echo '<li><strong style="color: var(--tc-danger);">' . esc_html__( 'Critical', 'trackcommerce-pro' ) . ':</strong> ' . esc_html__( 'Meta Conversions API events are missing user identification. Update checkout mapping options.', 'trackcommerce-pro' ) . '</li>';
						}
						if ( $unhashed_capi ) {
							$has_action_item = true;
							echo '<li><strong style="color: var(--tc-warning);">' . esc_html__( 'Security Risk', 'trackcommerce-pro' ) . ':</strong> ' . esc_html__( 'Meta CAPI is receiving unhashed customer identifiers. Verify hashing hooks inside class-meta-capi.php.', 'trackcommerce-pro' ) . '</li>';
						}

						if ( ! $has_action_item ) {
							if ( $pq_score >= 90 ) {
								echo '<li style="color: var(--tc-success); list-style-type: none; margin-left: -18px;">✔ ' . esc_html__( 'Perfect! No critical parameter faults found. Your tag structures are highly calibrated.', 'trackcommerce-pro' ) . '</li>';
							} else {
								echo '<li>' . esc_html__( 'Review standard warnings in individual event rows below to check for optional schema fields (e.g., category, brand, coupon).', 'trackcommerce-pro' ) . '</li>';
							}
						}
						?>
					</ul>
				</div>
			</div>

			<!-- Quality Trace Log Table -->
			<div class="tc-table-scroll">
				<table class="wp-list-table widefat fixed striped" id="tc-pro-pq-table">
					<thead>
						<tr>
							<th style="width: 120px;"><?php esc_html_e( 'Timestamp', 'trackcommerce-pro' ); ?></th>
							<th style="width: 150px;"><?php esc_html_e( 'Event Name', 'trackcommerce-pro' ); ?></th>
							<th style="width: 140px;"><?php esc_html_e( 'Channel / Source', 'trackcommerce-pro' ); ?></th>
							<th style="width: 180px;"><?php esc_html_e( 'Deduplication ID', 'trackcommerce-pro' ); ?></th>
							<th style="width: 110px; text-align: center;"><?php esc_html_e( 'Quality', 'trackcommerce-pro' ); ?></th>
							<th><?php esc_html_e( 'Status & Diagnostics', 'trackcommerce-pro' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $pq_logs ) ) : ?>
							<tr>
								<td colspan="6" style="text-align: center; padding: 30px; color: var(--tc-text-muted);">
									<?php esc_html_e( 'No quality logs captured yet. Execute transactions or visit storefront pages to populate tracing analytics.', 'trackcommerce-pro' ); ?>
								</td>
							</tr>
						<?php else : ?>
							<?php foreach ( $pq_logs as $index => $log ) : ?>
								<?php
								$row_id = 'tc_pq_row_' . esc_attr( $log['id'] );
								$row_score = intval( $log['score'] );
								$has_issues = ! empty( $log['errors'] ) || ! empty( $log['warnings'] ) || ! empty( $log['optimizations'] );
								?>
								<tr style="cursor: pointer;" onclick="tcProTogglePqRow('<?php echo esc_js( $row_id ); ?>')">
									<td><code style="font-family: var(--tc-font-mono); font-size: 11px; color: var(--tc-text-muted);"><?php echo esc_html( substr( $log['timestamp'], 11 ) ); ?></code></td>
									<td><strong style="color: var(--tc-primary);"><?php echo esc_html( $log['event_name'] ); ?></strong></td>
									<td><span class="badge badge-info"><?php echo esc_html( $log['source'] ); ?></span></td>
									<td><code style="font-family: var(--tc-font-mono); font-size: 11px;"><?php echo esc_html( $log['event_id'] ? $log['event_id'] : '-' ); ?></code></td>
									<td style="text-align: center;">
										<strong style="color: <?php echo $row_score >= 85 ? 'var(--tc-success)' : ( $row_score >= 70 ? 'var(--tc-warning)' : 'var(--tc-danger)' ); ?>;">
											<?php echo esc_html( $row_score ); ?>%
										</strong>
									</td>
									<td>
										<div style="display: flex; gap: 6px; font-size: 11px; font-weight: 600;">
											<?php if ( ! empty( $log['errors'] ) ) : ?>
												<span class="badge badge-danger">✕ <?php echo count( $log['errors'] ); ?> Critical</span>
											<?php endif; ?>
											<?php if ( ! empty( $log['warnings'] ) ) : ?>
												<span class="badge badge-warning">⚠ <?php echo count( $log['warnings'] ); ?> Warning</span>
											<?php endif; ?>
											<?php if ( ! empty( $log['optimizations'] ) ) : ?>
												<span class="badge badge-neutral">ℹ <?php echo count( $log['optimizations'] ); ?> Optimize</span>
											<?php endif; ?>
											<?php if ( ! $has_issues ) : ?>
												<span class="badge badge-success">✔ Validated</span>
											<?php endif; ?>
										</div>
									</td>
								</tr>
								<tr id="<?php echo esc_attr( $row_id ); ?>" style="display: none;">
									<td colspan="6" style="padding: 16px 20px;">
										<div style="font-size: 13px; line-height: 1.5;">
											<strong><?php esc_html_e( 'Validation Checklist & Payload Analysis:', 'trackcommerce-pro' ); ?></strong>
											<?php if ( ! empty( $log['errors'] ) ) : ?>
												<div style="margin-top: 8px;">
													<span style="font-weight: 600; color: var(--tc-danger);"><?php esc_html_e( 'Critical Failures:', 'trackcommerce-pro' ); ?></span>
													<ul style="margin: 4px 0 0; padding-left: 20px; list-style-type: disc;">
														<?php foreach ( $log['errors'] as $err ) : ?>
															<li>✕ <?php echo esc_html( $err ); ?></li>
														<?php endforeach; ?>
													</ul>
												</div>
											<?php endif; ?>
											<?php if ( ! empty( $log['warnings'] ) ) : ?>
												<div style="margin-top: 8px;">
													<span style="font-weight: 600; color: var(--tc-warning);"><?php esc_html_e( 'Parameter Warnings:', 'trackcommerce-pro' ); ?></span>
													<ul style="margin: 4px 0 0; padding-left: 20px; list-style-type: disc;">
														<?php foreach ( $log['warnings'] as $warn ) : ?>
															<li>⚠ <?php echo esc_html( $warn ); ?></li>
														<?php endforeach; ?>
													</ul>
												</div>
											<?php endif; ?>
											<?php if ( ! empty( $log['optimizations'] ) ) : ?>
												<div style="margin-top: 8px;">
													<span style="font-weight: 600; color: var(--tc-primary);"><?php esc_html_e( 'Optimizations:', 'trackcommerce-pro' ); ?></span>
													<ul style="margin: 4px 0 0; padding-left: 20px; list-style-type: disc;">
														<?php foreach ( $log['optimizations'] as $opt ) : ?>
															<li>ℹ <?php echo esc_html( $opt ); ?></li>
														<?php endforeach; ?>
													</ul>
												</div>
											<?php endif; ?>
											<?php if ( ! $has_issues ) : ?>
												<p style="color: var(--tc-success); margin: 6px 0 0;">
													✔ <?php esc_html_e( 'Pristine event payload. Strictly complies with Google GA4 and Meta Conversions API schema documentation.', 'trackcommerce-pro' ); ?>
												</p>
											<?php endif; ?>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<script>
				function tcProTogglePqRow(rowId) {
					var el = document.getElementById(rowId);
					if (el) {
						el.style.display = (el.style.display === 'none') ? 'table-row' : 'none';
					}
				}
			</script>
		</div>

		<!-- WooCommerce Refund Metrics Panel (v1.2) -->
		<div class="tc-tab-content tc-pro-refund-stats-container" id="tc-tab-refunds">
			<div class="tc-section-header">
				<div class="tc-section-header-left">
					<div class="tc-section-accent" style="background: linear-gradient(180deg, var(--tc-primary) 0%, var(--tc-success) 100%);"></div>
					<h2 class="tc-section-title">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
						<?php esc_html_e( 'WooCommerce Refund Metrics & Analytics (v1.2)', 'trackcommerce-pro' ); ?>
					</h2>
				</div>
			</div>
			<div class="tc-stat-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px;">
				<!-- Today's Refunds -->
				<div class="tc-pro-stat-box">
					<div class="tc-pro-stat-icon-wrapper" style="background: var(--tc-primary-light); color: var(--tc-primary);">
						<span class="dashicons dashicons-money-alt"></span>
					</div>
					<div style="font-size: 11px; font-weight: 600; color: var(--tc-text-muted); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 6px;">
						<?php esc_html_e( "Today's Refunds", 'trackcommerce-pro' ); ?>
					</div>
					<div style="font-size: 24px; font-weight: 800; color: var(--tc-text-main); margin: 4px 0;">
						<?php echo function_exists( 'wc_price' ) ? wp_kses_post( wc_price( $refund_stats['today_value'] ) ) : '$' . number_format( (float) $refund_stats['today_value'], 2 ); ?>
					</div>
					<div style="font-size: 12px; color: var(--tc-text-muted);">
						<?php printf( _n( '%d refund transaction', '%d refund transactions', $refund_stats['today_count'], 'trackcommerce-pro' ), $refund_stats['today_count'] ); ?>
					</div>
				</div>

				<!-- Weekly Refunds -->
				<div class="tc-pro-stat-box">
					<div class="tc-pro-stat-icon-wrapper" style="background: var(--tc-success-light); color: var(--tc-success);">
						<span class="dashicons dashicons-chart-bar"></span>
					</div>
					<div style="font-size: 11px; font-weight: 600; color: var(--tc-text-muted); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 6px;">
						<?php esc_html_e( 'Weekly Refunds (7 Days)', 'trackcommerce-pro' ); ?>
					</div>
					<div style="font-size: 24px; font-weight: 800; color: var(--tc-text-main); margin: 4px 0;">
						<?php echo function_exists( 'wc_price' ) ? wp_kses_post( wc_price( $refund_stats['weekly_value'] ) ) : '$' . number_format( (float) $refund_stats['weekly_value'], 2 ); ?>
					</div>
					<div style="font-size: 12px; color: var(--tc-text-muted);">
						<?php printf( _n( '%d refund transaction', '%d refund transactions', $refund_stats['weekly_count'], 'trackcommerce-pro' ), $refund_stats['weekly_count'] ); ?>
					</div>
				</div>

				<!-- Monthly Refunds -->
				<div class="tc-pro-stat-box">
					<div class="tc-pro-stat-icon-wrapper" style="background: var(--tc-warning-light); color: #d97706;">
						<span class="dashicons dashicons-calendar"></span>
					</div>
					<div style="font-size: 11px; font-weight: 600; color: var(--tc-text-muted); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 6px;">
						<?php esc_html_e( 'Monthly Refunds (30 Days)', 'trackcommerce-pro' ); ?>
					</div>
					<div style="font-size: 24px; font-weight: 800; color: var(--tc-text-main); margin: 4px 0;">
						<?php echo function_exists( 'wc_price' ) ? wp_kses_post( wc_price( $refund_stats['monthly_value'] ) ) : '$' . number_format( (float) $refund_stats['monthly_value'], 2 ); ?>
					</div>
					<div style="font-size: 12px; color: var(--tc-text-muted);">
						<?php printf( _n( '%d refund transaction', '%d refund transactions', $refund_stats['monthly_count'], 'trackcommerce-pro' ), $refund_stats['monthly_count'] ); ?>
					</div>
				</div>

				<!-- Refund Rate -->
				<div class="tc-pro-stat-box">
					<div class="tc-pro-stat-icon-wrapper" style="background: var(--tc-danger-light); color: var(--tc-danger);">
						<span class="dashicons dashicons-percent"></span>
					</div>
					<div style="font-size: 11px; font-weight: 600; color: var(--tc-text-muted); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 6px;">
						<?php esc_html_e( 'Refund Rate & Revenue', 'trackcommerce-pro' ); ?>
					</div>
					<div style="font-size: 24px; font-weight: 800; color: var(--tc-danger); margin: 4px 0;">
						<?php echo esc_html( $refund_stats['refund_rate'] ); ?>%
					</div>
					<div style="font-size: 12px; color: var(--tc-text-muted);">
						<?php printf( __( 'Total Refunded: %s (%d orders)', 'trackcommerce-pro' ), function_exists( 'wc_price' ) ? wp_kses_post( wc_price( $refund_stats['total_value'] ) ) : '$' . number_format( (float) $refund_stats['total_value'], 2 ), $refund_stats['total_count'] ); ?>
					</div>
				</div>
			</div>
		</div>

		<!-- Main Grid: Health Score Card + Telemetry Event Debugger -->
		<div class="tc-tab-content tc-pro-dashboard-grid" id="tc-tab-debugger" style="display: grid; grid-template-columns: 1fr 3fr; gap: 24px;">

			<!-- Left Column: Health Score Card -->
			<div class="tc-pro-card tc-pro-health-card">
				<div class="tc-section-header" style="margin-bottom: 16px;">
					<div class="tc-section-header-left">
						<div class="tc-section-accent"></div>
						<h2 class="tc-section-title">
							<?php esc_html_e( 'Health Score', 'trackcommerce-pro' ); ?>
						</h2>
					</div>
				</div>

				<!-- Circular Progress Ring -->
				<div class="tc-pro-score-circle" style="text-align: center; position: relative; width: 110px; height: 110px; margin: 10px auto 20px;">
					<?php 
					$ring_color = $score >= 75 ? 'var(--tc-success)' : ( $score >= 50 ? 'var(--tc-warning)' : 'var(--tc-danger)' );
					?>
					<svg width="110" height="110" viewBox="0 0 100 100" style="transform: rotate(-90deg);">
					  <circle cx="50" cy="50" r="42" fill="none" stroke="#e2e8f0" stroke-width="8"/>
					  <circle cx="50" cy="50" r="42" fill="none" stroke="<?php echo $ring_color; ?>" stroke-width="8"
					    stroke-dasharray="263.8"
					    stroke-dashoffset="<?php echo 263.8 - (263.8 * $score / 100); ?>"
					    stroke-linecap="round"/>
					</svg>
					<div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%,-50%); text-align: center; width: 100%;">
					  <div style="font-size: 22px; font-weight: 800; color: var(--tc-text-main); line-height: 1;"><?php echo $score; ?></div>
					  <div style="font-size: 10px; color: var(--tc-text-muted); margin-top: 2px;">/ 100</div>
					</div>
				</div>

				<div style="text-align: center; margin-bottom: 20px; font-size: 13px; font-weight: 600; color: var(--tc-text-main);">
					<?php
					if ( $score >= 100 ) {
						esc_html_e( 'Excellent Tracking Active!', 'trackcommerce-pro' );
					} elseif ( $score >= 50 ) {
						esc_html_e( 'Tracking Setup Incomplete', 'trackcommerce-pro' );
					} else {
						esc_html_e( 'At Risk. Basic Tracking Only.', 'trackcommerce-pro' );
					}
					?>
				</div>

				<!-- Setup checklist -->
				<div class="tc-pro-checklist">
					<?php foreach ( $checks as $id => $check ) : ?>
						<div class="tc-checklist-item">
							<span class="tc-dot <?php 
								if ( $check['status'] === 'active' ) {
									echo 'tc-dot-active';
								} elseif ( $check['status'] === 'warning' ) {
									echo 'tc-dot-warning';
								} else {
									echo 'tc-dot-inactive';
								}
							?>"></span>
							<span style="color: var(--tc-text-main); font-size: 13px;">
								<?php echo esc_html( $check['label'] ); ?>
							</span>
						</div>
					<?php endforeach; ?>
				</div>

				<div style="margin-top: 24px;">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=trackcommerce-pro-settings' ) ); ?>" class="button button-primary tc-btn-full-mobile" style="width: 100%; display: flex !important; justify-content: center !important;">
						<?php esc_html_e( 'Configure Credentials', 'trackcommerce-pro' ); ?>
					</a>
				</div>
			</div>

			<!-- Right Column: Telemetry Event Debugger Log -->
			<div class="tc-pro-card tc-pro-logs-card">
				<div class="tc-section-header">
					<div class="tc-section-header-left">
						<div class="tc-section-accent"></div>
						<h2 class="tc-section-title">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>
							<?php esc_html_e( 'Telemetry Event Debugger Log', 'trackcommerce-pro' ); ?>
						</h2>
					</div>
					<div>
						<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=trackcommerce-pro&action=tc_pro_clear_logs' ), 'tc_pro_clear_logs_nonce', '_wpnonce' ) ); ?>" 
						   class="button button-secondary"
						   onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to clear all debugging telemetry logs?', 'trackcommerce-pro' ); ?>');">
							<?php esc_html_e( 'Clear Debugger Logs', 'trackcommerce-pro' ); ?>
						</a>
					</div>
				</div>

				<!-- Search Input -->
				<div style="margin-bottom: 20px;">
					<input type="text" id="tc-pro-search-logs" placeholder="<?php esc_attr_e( 'Search logs by event name or product...', 'trackcommerce-pro' ); ?>" 
						   style="width: 100%; max-width: 380px;" onkeyup="tcProFilterLogs()" />
				</div>

				<!-- Logs Table -->
				<div class="tc-table-scroll">
					<table class="wp-list-table widefat fixed striped" id="tc-pro-logs-table">
						<thead>
							<tr>
								<th style="width: 110px;"><?php esc_html_e( 'Timestamp', 'trackcommerce-pro' ); ?></th>
								<th style="width: 140px;"><?php esc_html_e( 'Event Name', 'trackcommerce-pro' ); ?></th>
								<th style="width: 130px;"><?php esc_html_e( 'Channel / Source', 'trackcommerce-pro' ); ?></th>
								<th><?php esc_html_e( 'Item / Context', 'trackcommerce-pro' ); ?></th>
								<th style="width: 100px;"><?php esc_html_e( 'Value', 'trackcommerce-pro' ); ?></th>
								<th style="width: 150px;"><?php esc_html_e( 'Deduplication ID', 'trackcommerce-pro' ); ?></th>
								<th style="width: 80px; text-align: center;"><?php esc_html_e( 'Status', 'trackcommerce-pro' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php if ( empty( $logs ) ) : ?>
								<tr class="no-logs-row">
									<td colspan="7" style="text-align: center; padding: 40px; color: var(--tc-text-muted);">
										<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-bottom: 8px; color: #cbd5e1;"><path d="M22 12h-4l-3 9L9 3l-3 9H2"></path></svg>
										<div><strong><?php esc_html_e( 'No ecommerce tracking events recorded yet.', 'trackcommerce-pro' ); ?></strong></div>
										<p style="margin: 4px 0 0; font-size: 12px; color: var(--tc-text-muted);"><?php esc_html_e( 'Perform storefront test actions (view items, add to cart, check out) to populate telemetry.', 'trackcommerce-pro' ); ?></p>
									</td>
								</tr>
							<?php else : ?>
								<?php foreach ( $logs as $index => $log ) : ?>
									<tr class="tc-pro-log-row" data-index="<?php echo esc_attr( $index ); ?>" style="cursor: pointer;" onclick="tcProToggleRow(<?php echo esc_js( $index ); ?>)">
										<td><code style="font-family: var(--tc-font-mono); font-size: 11px; color: var(--tc-text-muted);"><?php echo esc_html( substr( $log['timestamp'], 11 ) ); ?></code></td>
										<td>
											<strong style="color: var(--tc-primary); font-family: var(--tc-font-mono); font-size: 12px;"><?php echo esc_html( $log['event'] ); ?></strong>
										</td>
										<td><span class="badge badge-info"><?php echo esc_html( $log['source'] ); ?></span></td>
										<td><?php echo esc_html( $log['product'] ); ?></td>
										<td><code><?php echo function_exists( 'wc_price' ) ? wp_kses_post( wc_price( $log['value'] ) ) : '$' . number_format( (float) $log['value'], 2 ); ?></code></td>
										<td>
											<code style="font-family: var(--tc-font-mono); font-size: 11px; background: var(--tc-surface); padding: 4px 8px; border-radius: 4px; border: 1px solid var(--tc-border);">
												<?php echo esc_html( $log['event_id'] ? $log['event_id'] : '-' ); ?>
											</code>
										</td>
										<td style="text-align: center;">
											<?php if ( $log['status'] === 'Success' ) : ?>
												<span style="color: var(--tc-success); font-size: 16px;" title="Success">●</span>
											<?php else : ?>
												<span style="color: var(--tc-danger); font-size: 16px;" title="Failed">●</span>
											<?php endif; ?>
										</td>
									</tr>
									<!-- Expandable Detail Row -->
									<tr class="tc-pro-log-detail" id="tc-pro-detail-<?php echo esc_attr( $index ); ?>" style="display: none;">
										<td colspan="7" style="padding: 16px 20px;">
											<div style="font-size: 12px; line-height: 1.5; color: var(--tc-text-main);">
												<strong><?php esc_html_e( 'Event Telemetry Details:', 'trackcommerce-pro' ); ?></strong>
												<p style="margin: 6px 0 12px; background: #ffffff; padding: 12px; border: 1px dashed var(--tc-border); border-radius: 6px; font-family: var(--tc-font-mono); overflow-x: auto; white-space: pre-wrap;">
													<?php echo esc_html( $log['details'] ); ?>
												</p>
												<strong><?php esc_html_e( 'Deduplication Event ID Alignment Matcher:', 'trackcommerce-pro' ); ?></strong>
												<p style="margin: 6px 0 0; font-family: var(--tc-font-mono); font-size: 11px;">
													Event ID: <strong style="color: var(--tc-primary);"><?php echo esc_html( $log['event_id'] ? $log['event_id'] : 'None generated (Browser client-side only)' ); ?></strong>
													<br/>
													<span style="color: var(--tc-text-muted); font-size: 11px;">
														<?php if ( $log['event_id'] ) : ?>
															✔ Paired with a matching deduplication key. Meta CAPI and Meta Pixel will cross-reference this ID to count only 1 conversion.
														<?php else: ?>
															ℹ Standard page-view style telemetry without transactional tracking keys.
														<?php endif; ?>
													</span>
												</p>
											</div>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>

				<script>
					function tcProToggleRow(index) {
						var el = document.getElementById('tc-pro-detail-' + index);
						if (el) {
							el.style.display = (el.style.display === 'none') ? 'table-row' : 'none';
						}
					}

					function tcProFilterLogs() {
						var input = document.getElementById('tc-pro-search-logs');
						var filter = input.value.toLowerCase();
						var table = document.getElementById('tc-pro-logs-table');
						var rows = table.getElementsByClassName('tc-pro-log-row');

						for (var i = 0; i < rows.length; i++) {
							var row = rows[i];
							var text = row.innerText.toLowerCase();
							var index = row.getAttribute('data-index');
							var detailRow = document.getElementById('tc-pro-detail-' + index);

							if (text.indexOf(filter) > -1) {
								row.style.display = '';
							} else {
								row.style.display = 'none';
								if (detailRow) {
									detailRow.style.display = 'none';
								}
							}
						}
					}
				</script>
			</div>
		</div>
	</div>
	<?php
}
