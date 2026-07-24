<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handle settings save submission via admin-post.
 */
add_action( 'admin_post_tc_pro_save_settings', 'trackcommerce_pro_save_settings_handler' );

function trackcommerce_pro_save_settings_handler() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Unauthorized user permissions.', 'trackcommerce-pro' ) );
	}

	check_admin_referer( 'tc_pro_save_settings_action', 'tc_pro_save_settings_nonce' );

	$loader   = \TrackCommercePro\Plugin_Loader::get_instance();
	$settings = $loader->settings;

	// Save fields safely
	$settings->set( 'enable_gtm', isset( $_POST['enable_gtm'] ) ? '1' : '0' );
	$settings->set( 'gtm_container_id', isset( $_POST['gtm_container_id'] ) ? sanitize_text_field( wp_unslash( $_POST['gtm_container_id'] ) ) : '' );

	$settings->set( 'enable_ga4', isset( $_POST['enable_ga4'] ) ? '1' : '0' );
	$settings->set( 'ga4_measurement_id', isset( $_POST['ga4_measurement_id'] ) ? sanitize_text_field( wp_unslash( $_POST['ga4_measurement_id'] ) ) : '' );

	$settings->set( 'enable_pixel', isset( $_POST['enable_pixel'] ) ? '1' : '0' );
	$settings->set( 'meta_pixel_id', isset( $_POST['meta_pixel_id'] ) ? sanitize_text_field( wp_unslash( $_POST['meta_pixel_id'] ) ) : '' );

	$settings->set( 'enable_capi', isset( $_POST['enable_capi'] ) ? '1' : '0' );
	$settings->set( 'meta_capi_token', isset( $_POST['meta_capi_token'] ) ? sanitize_text_field( wp_unslash( $_POST['meta_capi_token'] ) ) : '' );

	$settings->set( 'enable_server_gtm', isset( $_POST['enable_server_gtm'] ) ? '1' : '0' );
	$settings->set( 'server_gtm_url', isset( $_POST['server_gtm_url'] ) ? sanitize_text_field( wp_unslash( $_POST['server_gtm_url'] ) ) : '' );

	// Save Refund Tracking Settings (v1.2)
	$settings->set( 'enable_refund_tracking', isset( $_POST['enable_refund_tracking'] ) ? '1' : '0' );
	$settings->set( 'refund_matching_type', isset( $_POST['refund_matching_type'] ) ? sanitize_text_field( wp_unslash( $_POST['refund_matching_type'] ) ) : 'order_id' );

	// Save Consent Mode v2 Settings (v1.6)
	$settings->set( 'enable_consent_mode', isset( $_POST['enable_consent_mode'] ) ? '1' : '0' );
	$settings->set( 'consent_default_analytics', isset( $_POST['consent_default_analytics'] ) ? sanitize_text_field( wp_unslash( $_POST['consent_default_analytics'] ) ) : 'granted' );
	$settings->set( 'consent_default_ad_storage', isset( $_POST['consent_default_ad_storage'] ) ? sanitize_text_field( wp_unslash( $_POST['consent_default_ad_storage'] ) ) : 'granted' );
	$settings->set( 'consent_default_ad_user_data', isset( $_POST['consent_default_ad_user_data'] ) ? sanitize_text_field( wp_unslash( $_POST['consent_default_ad_user_data'] ) ) : 'granted' );
	$settings->set( 'consent_default_ad_personalization', isset( $_POST['consent_default_ad_personalization'] ) ? sanitize_text_field( wp_unslash( $_POST['consent_default_ad_personalization'] ) ) : 'granted' );

	wp_safe_redirect( admin_url( 'admin.php?page=trackcommerce-pro-settings&updated=true' ) );
	exit;
}

/**
 * Render Tracking Settings Page.
 */
function trackcommerce_pro_render_settings() {
	$loader   = \TrackCommercePro\Plugin_Loader::get_instance();
	$settings = $loader->settings;

	$is_updated = isset( $_GET['updated'] ) && $_GET['updated'] === 'true';
	$ss_status  = $settings->get( 'server_gtm_status', 'unknown' );
	?>
	<div class="wrap trackcommerce-pro-wrap">
		
		<!-- Hero Header -->
		<div class="tc-hero-banner" style="margin-bottom: 24px;">
			<div class="tc-hero-header-content">
				<div class="tc-hero-title-area">
					<h1>
						<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
						<?php esc_html_e( 'Enterprise Tracking Credentials & API Configurations', 'trackcommerce-pro' ); ?>
					</h1>
					<p class="tc-hero-subtitle">
						<?php esc_html_e( 'Manage Google Tag Manager, GA4 Measurement IDs, Meta Pixel & Conversions API Tokens, Server-Side GTM Endpoints, and EEA Privacy Settings', 'trackcommerce-pro' ); ?>
					</p>
				</div>
				<div class="tc-hero-actions">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=trackcommerce-pro' ) ); ?>" class="button button-secondary button-large" style="background: rgba(255,255,255,0.15) !important; color: #ffffff !important; border: 1px solid rgba(255,255,255,0.3) !important;">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"></polyline></svg>
						<?php esc_html_e( 'Back to Debugger', 'trackcommerce-pro' ); ?>
					</a>
				</div>
			</div>
		</div>

		<?php if ( $is_updated ) : ?>
			<div class="tc-notice tc-notice-success">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
				<span><?php esc_html_e( 'Tracking configurations saved successfully!', 'trackcommerce-pro' ); ?></span>
			</div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tc_pro_save_settings">
			<?php wp_nonce_field( 'tc_pro_save_settings_action', 'tc_pro_save_settings_nonce' ); ?>

			<!-- 1. Google Tag Manager Container -->
			<div class="tc-pro-settings-container">
				<div class="tc-section-header">
					<div class="tc-section-header-left">
						<div class="tc-section-accent" style="background: linear-gradient(180deg, #4285f4 0%, #34a853 100%);"></div>
						<h2 class="tc-section-title"><?php esc_html_e( 'Google Tag Manager Integration', 'trackcommerce-pro' ); ?></h2>
					</div>
				</div>

				<div class="tc-settings-row">
					<div class="tc-settings-label">
						<?php esc_html_e( 'Enable GTM Script', 'trackcommerce-pro' ); ?>
					</div>
					<div class="tc-settings-input">
						<label class="tc-toggle-wrap">
							<input type="checkbox" name="enable_gtm" value="1" <?php checked( $settings->get( 'enable_gtm', '0' ), '1' ); ?>>
							<span class="tc-toggle"></span>
							<span style="font-size: 13px; font-weight: 500; color: var(--tc-text-main);"><?php esc_html_e( 'Inject official Google Tag Manager web container snippet into head & body tags.', 'trackcommerce-pro' ); ?></span>
						</label>
					</div>
				</div>

				<div class="tc-settings-row">
					<div class="tc-settings-label">
						<label for="gtm_container_id"><?php esc_html_e( 'Container ID Key', 'trackcommerce-pro' ); ?></label>
					</div>
					<div class="tc-settings-input">
						<input type="text" id="gtm_container_id" name="gtm_container_id" value="<?php echo esc_attr( $settings->get( 'gtm_container_id', '' ) ); ?>" placeholder="GTM-XXXXXXX" style="width: 100%; max-width: 320px; font-family: var(--tc-font-mono);">
						<p class="description" style="margin-top: 6px; font-size: 12px; color: var(--tc-text-muted);"><?php esc_html_e( 'Found inside your Google Tag Manager workspace header (Format: GTM-XXXXXXX).', 'trackcommerce-pro' ); ?></p>
					</div>
				</div>
			</div>

			<!-- 2. Google Analytics 4 -->
			<div class="tc-pro-settings-container">
				<div class="tc-section-header">
					<div class="tc-section-header-left">
						<div class="tc-section-accent" style="background: linear-gradient(180deg, #fbbc05 0%, #ea4335 100%);"></div>
						<h2 class="tc-section-title"><?php esc_html_e( 'Google Analytics 4 Measurement', 'trackcommerce-pro' ); ?></h2>
					</div>
				</div>

				<div class="tc-settings-row">
					<div class="tc-settings-label">
						<?php esc_html_e( 'Enable Direct GA4 Tagging', 'trackcommerce-pro' ); ?>
					</div>
					<div class="tc-settings-input">
						<label class="tc-toggle-wrap">
							<input type="checkbox" name="enable_ga4" value="1" <?php checked( $settings->get( 'enable_ga4', '0' ), '1' ); ?>>
							<span class="tc-toggle"></span>
							<span style="font-size: 13px; font-weight: 500; color: var(--tc-text-main);"><?php esc_html_e( 'Inject gtag.js script and dispatch WooCommerce ecommerce data layers directly to GA4.', 'trackcommerce-pro' ); ?></span>
						</label>
					</div>
				</div>

				<div class="tc-settings-row">
					<div class="tc-settings-label">
						<label for="ga4_measurement_id"><?php esc_html_e( 'Measurement ID Key', 'trackcommerce-pro' ); ?></label>
					</div>
					<div class="tc-settings-input">
						<input type="text" id="ga4_measurement_id" name="ga4_measurement_id" value="<?php echo esc_attr( $settings->get( 'ga4_measurement_id', '' ) ); ?>" placeholder="G-XXXXXXXXXX" style="width: 100%; max-width: 320px; font-family: var(--tc-font-mono);">
						<p class="description" style="margin-top: 6px; font-size: 12px; color: var(--tc-text-muted);"><?php esc_html_e( 'Found under GA4 Data Streams settings (Format: G-XXXXXXXXXX).', 'trackcommerce-pro' ); ?></p>
					</div>
				</div>
			</div>

			<!-- 3. Meta Pixel & Conversions API -->
			<div class="tc-pro-settings-container">
				<div class="tc-section-header">
					<div class="tc-section-header-left">
						<div class="tc-section-accent" style="background: linear-gradient(180deg, #1877f2 0%, var(--tc-purple) 100%);"></div>
						<h2 class="tc-section-title"><?php esc_html_e( 'Meta Pixel & Conversions API (CAPI)', 'trackcommerce-pro' ); ?></h2>
					</div>
				</div>

				<div class="tc-settings-row">
					<div class="tc-settings-label">
						<?php esc_html_e( 'Enable Meta Pixel (Browser)', 'trackcommerce-pro' ); ?>
					</div>
					<div class="tc-settings-input">
						<label class="tc-toggle-wrap">
							<input type="checkbox" name="enable_pixel" value="1" <?php checked( $settings->get( 'enable_pixel', '0' ), '1' ); ?>>
							<span class="tc-toggle"></span>
							<span style="font-size: 13px; font-weight: 500; color: var(--tc-text-main);"><?php esc_html_e( 'Load fbp pixel script on client-side storefront pages.', 'trackcommerce-pro' ); ?></span>
						</label>
					</div>
				</div>

				<div class="tc-settings-row">
					<div class="tc-settings-label">
						<label for="meta_pixel_id"><?php esc_html_e( 'Meta Pixel ID', 'trackcommerce-pro' ); ?></label>
					</div>
					<div class="tc-settings-input">
						<input type="text" id="meta_pixel_id" name="meta_pixel_id" value="<?php echo esc_attr( $settings->get( 'meta_pixel_id', '' ) ); ?>" placeholder="123456789012345" style="width: 100%; max-width: 320px; font-family: var(--tc-font-mono);">
					</div>
				</div>

				<div class="tc-settings-row">
					<div class="tc-settings-label">
						<?php esc_html_e( 'Enable Conversions API (Server)', 'trackcommerce-pro' ); ?>
					</div>
					<div class="tc-settings-input">
						<label class="tc-toggle-wrap">
							<input type="checkbox" name="enable_capi" value="1" <?php checked( $settings->get( 'enable_capi', '0' ), '1' ); ?>>
							<span class="tc-toggle"></span>
							<span style="font-size: 13px; font-weight: 500; color: var(--tc-text-main);"><?php esc_html_e( 'Transmit server-to-server events to bypass ad-blockers and iOS privacy constraints.', 'trackcommerce-pro' ); ?></span>
						</label>
					</div>
				</div>

				<div class="tc-settings-row">
					<div class="tc-settings-label">
						<label for="meta_capi_token"><?php esc_html_e( 'Access Token Key', 'trackcommerce-pro' ); ?></label>
					</div>
					<div class="tc-settings-input">
						<textarea id="meta_capi_token" name="meta_capi_token" rows="3" style="width: 100%; font-family: var(--tc-font-mono); font-size: 12px;" placeholder="EAAG..."><?php echo esc_textarea( $settings->get( 'meta_capi_token', '' ) ); ?></textarea>
						<p class="description" style="margin-top: 6px; font-size: 12px; color: var(--tc-text-muted);"><?php esc_html_e( 'Generated inside Meta Events Manager under Settings -> Conversions API -> Generate Access Token.', 'trackcommerce-pro' ); ?></p>
					</div>
				</div>
			</div>

			<!-- 4. Server-Side Google Tag Manager -->
			<div class="tc-pro-settings-container">
				<div class="tc-section-header">
					<div class="tc-section-header-left">
						<div class="tc-section-accent" style="background: linear-gradient(180deg, var(--tc-purple) 0%, var(--tc-primary) 100%);"></div>
						<h2 class="tc-section-title"><?php esc_html_e( 'Server-Side GTM Endpoint Routing', 'trackcommerce-pro' ); ?></h2>
					</div>
				</div>

				<div class="tc-settings-row">
					<div class="tc-settings-label">
						<?php esc_html_e( 'Enable Server GTM', 'trackcommerce-pro' ); ?>
					</div>
					<div class="tc-settings-input">
						<label class="tc-toggle-wrap">
							<input type="checkbox" name="enable_server_gtm" value="1" <?php checked( $settings->get( 'enable_server_gtm', '0' ), '1' ); ?>>
							<span class="tc-toggle"></span>
							<span style="font-size: 13px; font-weight: 500; color: var(--tc-text-main);"><?php esc_html_e( 'Proxy client-side tracking requests through your custom Cloud Run / Stape container endpoint.', 'trackcommerce-pro' ); ?></span>
						</label>
					</div>
				</div>

				<div class="tc-settings-row">
					<div class="tc-settings-label">
						<label for="server_gtm_url"><?php esc_html_e( 'Server Container Endpoint URL', 'trackcommerce-pro' ); ?></label>
					</div>
					<div class="tc-settings-input">
						<input type="url" id="server_gtm_url" name="server_gtm_url" value="<?php echo esc_url( $settings->get( 'server_gtm_url', '' ) ); ?>" placeholder="https://sgtm.yourdomain.com" style="width: 100%; max-width: 420px; font-family: var(--tc-font-mono);">
						<div style="margin-top: 12px; display: flex; align-items: center; gap: 12px;">
							<button type="button" class="button button-secondary" id="tc-pro-test-server-btn">
								<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg>
								<?php esc_html_e( 'Test Server Connection', 'trackcommerce-pro' ); ?>
							</button>
							<span class="spinner" id="tc-pro-test-spinner" style="float: none; margin: 0; vertical-align: middle;"></span>
						</div>
					</div>
				</div>

				<div class="tc-settings-row">
					<div class="tc-settings-label">
						<?php esc_html_e( 'Connection Status', 'trackcommerce-pro' ); ?>
					</div>
					<div class="tc-settings-input">
						<div style="display: flex; align-items: center; gap: 12px; margin-bottom: 8px;">
							<?php
							if ( $ss_status === 'connected' ) {
								$badge_class = 'badge-success';
								$badge_text  = __( 'Connected', 'trackcommerce-pro' );
							} elseif ( $ss_status === 'warning' ) {
								$badge_class = 'badge-warning';
								$badge_text  = __( 'Warning', 'trackcommerce-pro' );
							} elseif ( $ss_status === 'failed' ) {
								$badge_class = 'badge-danger';
								$badge_text  = __( 'Failed', 'trackcommerce-pro' );
							} else {
								$badge_class = 'badge-neutral';
								$badge_text  = __( 'Not Tested', 'trackcommerce-pro' );
							}
							?>
							<span class="badge <?php echo esc_attr( $badge_class ); ?>" id="tc-pro-server-status-badge" style="padding: 6px 12px; font-size: 12px;">
								<?php echo esc_html( $badge_text ); ?>
							</span>
						</div>
						<div id="tc-pro-server-status-text" style="font-size: 12px; color: var(--tc-text-muted); line-height: 1.5;">
							<?php echo esc_html( $settings->get( 'server_gtm_message', __( 'No connection audit records. Enter container URL and trigger "Test Connection".', 'trackcommerce-pro' ) ) ); ?>
						</div>
					</div>
				</div>
			</div>

			<!-- 5. WooCommerce Refund Sync (v1.2) -->
			<div class="tc-pro-settings-container">
				<div class="tc-section-header">
					<div class="tc-section-header-left">
						<div class="tc-section-accent" style="background: linear-gradient(180deg, var(--tc-success) 0%, var(--tc-primary) 100%);"></div>
						<h2 class="tc-section-title"><?php esc_html_e( 'Enterprise Automated Refund Offline Sync (v1.2)', 'trackcommerce-pro' ); ?></h2>
					</div>
				</div>

				<div class="tc-settings-row">
					<div class="tc-settings-label">
						<?php esc_html_e( 'Enable Refund Tracking', 'trackcommerce-pro' ); ?>
					</div>
					<div class="tc-settings-input">
						<label class="tc-toggle-wrap">
							<input type="checkbox" name="enable_refund_tracking" value="1" <?php checked( $settings->get( 'enable_refund_tracking', '1' ), '1' ); ?>>
							<span class="tc-toggle"></span>
							<span style="font-size: 13px; font-weight: 500; color: var(--tc-text-main);"><?php esc_html_e( 'Automatically dispatch server-to-server refund event payloads when WooCommerce orders are refunded.', 'trackcommerce-pro' ); ?></span>
						</label>
					</div>
				</div>

				<div class="tc-settings-row">
					<div class="tc-settings-label">
						<label for="refund_matching_type"><?php esc_html_e( 'Deduplication Matcher', 'trackcommerce-pro' ); ?></label>
					</div>
					<div class="tc-settings-input">
						<select id="refund_matching_type" name="refund_matching_type" style="width: 100%; max-width: 280px;">
							<option value="order_id" <?php selected( $settings->get( 'refund_matching_type', 'order_id' ), 'order_id' ); ?>><?php esc_html_e( 'WooCommerce Order ID Key', 'trackcommerce-pro' ); ?></option>
							<option value="transaction_id" <?php selected( $settings->get( 'refund_matching_type', 'order_id' ), 'transaction_id' ); ?>><?php esc_html_e( 'Payment Gateway Transaction ID Key', 'trackcommerce-pro' ); ?></option>
						</select>
						<p class="description" style="margin-top: 6px; font-size: 12px; color: var(--tc-text-muted);"><?php esc_html_e( 'Determine the transaction reference schema to match previous purchases and prevent duplicate attribution.', 'trackcommerce-pro' ); ?></p>
					</div>
				</div>
			</div>

			<!-- 6. Google Consent Mode v2 Settings (v1.6) -->
			<div class="tc-pro-settings-container">
				<div class="tc-section-header">
					<div class="tc-section-header-left">
						<div class="tc-section-accent" style="background: linear-gradient(180deg, var(--tc-primary) 0%, var(--tc-purple) 100%);"></div>
						<h2 class="tc-section-title"><?php esc_html_e( 'Google Consent Mode v2 Alignment Settings (v1.6)', 'trackcommerce-pro' ); ?></h2>
					</div>
				</div>

				<div class="tc-settings-row">
					<div class="tc-settings-label">
						<?php esc_html_e( 'Enable Consent Mode v2', 'trackcommerce-pro' ); ?>
					</div>
					<div class="tc-settings-input">
						<label class="tc-toggle-wrap">
							<input type="checkbox" name="enable_consent_mode" value="1" <?php checked( $settings->get( 'enable_consent_mode', '0' ), '1' ); ?>>
							<span class="tc-toggle"></span>
							<span style="font-size: 13px; font-weight: 500; color: var(--tc-text-main);"><?php esc_html_e( 'Block tracking tags dynamically and transmit default privacy parameters based on EEA compliance.', 'trackcommerce-pro' ); ?></span>
						</label>
					</div>
				</div>

				<div class="tc-settings-row">
					<div class="tc-settings-label">
						<label for="consent_default_analytics"><?php esc_html_e( 'Default Analytics Storage', 'trackcommerce-pro' ); ?></label>
					</div>
					<div class="tc-settings-input">
						<select id="consent_default_analytics" name="consent_default_analytics" style="width: 100%; max-width: 220px;">
							<option value="granted" <?php selected( $settings->get( 'consent_default_analytics', 'granted' ), 'granted' ); ?>><?php esc_html_e( 'Granted', 'trackcommerce-pro' ); ?></option>
							<option value="denied" <?php selected( $settings->get( 'consent_default_analytics', 'granted' ), 'denied' ); ?>><?php esc_html_e( 'Denied', 'trackcommerce-pro' ); ?></option>
						</select>
					</div>
				</div>

				<div class="tc-settings-row">
					<div class="tc-settings-label">
						<label for="consent_default_ad_storage"><?php esc_html_e( 'Default Ad Storage', 'trackcommerce-pro' ); ?></label>
					</div>
					<div class="tc-settings-input">
						<select id="consent_default_ad_storage" name="consent_default_ad_storage" style="width: 100%; max-width: 220px;">
							<option value="granted" <?php selected( $settings->get( 'consent_default_ad_storage', 'granted' ), 'granted' ); ?>><?php esc_html_e( 'Granted', 'trackcommerce-pro' ); ?></option>
							<option value="denied" <?php selected( $settings->get( 'consent_default_ad_storage', 'granted' ), 'denied' ); ?>><?php esc_html_e( 'Denied', 'trackcommerce-pro' ); ?></option>
						</select>
					</div>
				</div>

				<div class="tc-settings-row">
					<div class="tc-settings-label">
						<label for="consent_default_ad_user_data"><?php esc_html_e( 'Default Ad User Data', 'trackcommerce-pro' ); ?></label>
					</div>
					<div class="tc-settings-input">
						<select id="consent_default_ad_user_data" name="consent_default_ad_user_data" style="width: 100%; max-width: 220px;">
							<option value="granted" <?php selected( $settings->get( 'consent_default_ad_user_data', 'granted' ), 'granted' ); ?>><?php esc_html_e( 'Granted', 'trackcommerce-pro' ); ?></option>
							<option value="denied" <?php selected( $settings->get( 'consent_default_ad_user_data', 'granted' ), 'denied' ); ?>><?php esc_html_e( 'Denied', 'trackcommerce-pro' ); ?></option>
						</select>
					</div>
				</div>

				<div class="tc-settings-row">
					<div class="tc-settings-label">
						<label for="consent_default_ad_personalization"><?php esc_html_e( 'Default Ad Personalization', 'trackcommerce-pro' ); ?></label>
					</div>
					<div class="tc-settings-input">
						<select id="consent_default_ad_personalization" name="consent_default_ad_personalization" style="width: 100%; max-width: 220px;">
							<option value="granted" <?php selected( $settings->get( 'consent_default_ad_personalization', 'granted' ), 'granted' ); ?>><?php esc_html_e( 'Granted', 'trackcommerce-pro' ); ?></option>
							<option value="denied" <?php selected( $settings->get( 'consent_default_ad_personalization', 'granted' ), 'denied' ); ?>><?php esc_html_e( 'Denied', 'trackcommerce-pro' ); ?></option>
						</select>
					</div>
				</div>
			</div>

			<!-- Save Settings Submit Bar -->
			<div style="margin-top: 30px; margin-bottom: 50px;">
				<button type="submit" name="submit_settings" class="button button-primary button-large" style="padding: 12px 28px !important; font-size: 15px !important;">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
					<?php esc_html_e( 'Save Tracking Configuration', 'trackcommerce-pro' ); ?>
				</button>
			</div>
		</form>
	</div>
	<?php
}
