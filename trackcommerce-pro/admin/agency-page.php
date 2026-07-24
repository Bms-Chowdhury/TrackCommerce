<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register Agency Submenu under the primary TrackCommerce Pro menu.
 */
add_action( 'admin_menu', 'trackcommerce_pro_add_agency_menu', 99 );
function trackcommerce_pro_add_agency_menu() {
	// Only expose if agency mode is unlocked
	$loader = \TrackCommercePro\Plugin_Loader::get_instance();
	if ( ! isset( $loader->agency_dashboard ) ) {
		return;
	}

	// Dynamic RBAC Role requirements check
	$required_role = get_option( 'tc_pro_agency_rbac_role', 'administrator' );
	$capability = $required_role === 'shop_manager' ? 'assign_tos' : 'manage_options'; // assign_tos is owned by both administrators and shop_managers in WooCommerce

	add_submenu_page(
		'trackcommerce-pro',
		__( 'Agency Portfolio', 'trackcommerce-pro' ),
		__( 'Agency Dashboard', 'trackcommerce-pro' ),
		$capability,
		'trackcommerce-pro-agency',
		'trackcommerce_pro_render_agency_page'
	);
}

/**
 * Render the Unified Agency Dashboard.
 */
function trackcommerce_pro_render_agency_page() {
	if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'assign_tos' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access the agency portfolio dashboard.', 'trackcommerce-pro' ) );
	}

	// Load dynamic portfolios
	$stores = get_option( 'tc_pro_agency_stores', array() );
	$rbac_role = get_option( 'tc_pro_agency_rbac_role', 'administrator' );

	// Calculate overall KPIs
	$total_score = 0;
	$healthy_count = 0;
	$scanned_count = 0;

	foreach ( $stores as $store ) {
		if ( $store['score'] !== '-' ) {
			$total_score += intval( $store['score'] );
			$scanned_count++;
			if ( intval( $store['score'] ) >= 75 ) {
				$healthy_count++;
			}
		}
	}

	$avg_score = $scanned_count > 0 ? round( $total_score / $scanned_count ) : 100;
	?>
	<div class="wrap trackcommerce-pro-wrap">

		<!-- Hero Header Banner -->
		<div class="tc-hero-banner" style="margin-bottom: 24px;">
			<div class="tc-hero-header-content">
				<div class="tc-hero-title-area">
					<h1>
						<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
						<?php esc_html_e( 'Enterprise Agency Portfolio & Client Store Analytics', 'trackcommerce-pro' ); ?>
					</h1>
					<p class="tc-hero-subtitle">
						<?php esc_html_e( 'Unified Multi-Site Telemetry Command Center, Remote Node Pings & RBAC Team Permissions', 'trackcommerce-pro' ); ?>
					</p>
				</div>
				<div class="tc-hero-actions">
					<button class="button button-primary button-large" onclick="tcProOpenAddStoreModal()" style="background: #ffffff !important; color: #0f172a !important; border: none !important;">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
						<?php esc_html_e( 'Add Store Node', 'trackcommerce-pro' ); ?>
					</button>
				</div>
			</div>
		</div>

		<!-- Summary Metric Cards -->
		<div class="tc-kpi-grid">
			<!-- Stat 1: Total Site Nodes -->
			<div class="tc-kpi-card">
				<div class="tc-kpi-header">
					<div class="tc-kpi-title"><?php esc_html_e( 'Total Site Nodes', 'trackcommerce-pro' ); ?></div>
					<div class="tc-kpi-icon" style="background: var(--tc-primary-light); color: var(--tc-primary);">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
					</div>
				</div>
				<div class="tc-kpi-value"><?php echo count( $stores ); ?></div>
				<div class="tc-kpi-desc"><?php esc_html_e( 'Registered Client Endpoints', 'trackcommerce-pro' ); ?></div>
			</div>

			<!-- Stat 2: Avg Tracking Score -->
			<div class="tc-kpi-card">
				<?php
				$avg_color = $avg_score >= 85 ? 'var(--tc-success)' : ( $avg_score >= 70 ? 'var(--tc-warning)' : 'var(--tc-danger)' );
				?>
				<div class="tc-kpi-header">
					<div class="tc-kpi-title"><?php esc_html_e( 'Avg Tracking Score', 'trackcommerce-pro' ); ?></div>
					<div class="tc-kpi-icon" style="background: var(--tc-warning-light); color: <?php echo $avg_color; ?>;">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
					</div>
				</div>
				<div class="tc-kpi-value" style="color: <?php echo $avg_color; ?>;"><?php echo esc_html( $avg_score ); ?>%</div>
				<div class="tc-kpi-desc"><?php esc_html_e( 'Portfolio Average Health', 'trackcommerce-pro' ); ?></div>
			</div>

			<!-- Stat 3: Healthy Site Nodes -->
			<div class="tc-kpi-card">
				<div class="tc-kpi-header">
					<div class="tc-kpi-title"><?php esc_html_e( 'Healthy Site Nodes', 'trackcommerce-pro' ); ?></div>
					<div class="tc-kpi-icon" style="background: var(--tc-success-light); color: var(--tc-success);">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
					</div>
				</div>
				<div class="tc-kpi-value" style="color: var(--tc-success);"><?php echo esc_html( $healthy_count ); ?></div>
				<div class="tc-kpi-desc"><?php esc_html_e( 'Passing ≥ 75% Health Benchmark', 'trackcommerce-pro' ); ?></div>
			</div>

			<!-- Stat 4: Sync Schedule status -->
			<div class="tc-kpi-card">
				<div class="tc-kpi-header">
					<div class="tc-kpi-title"><?php esc_html_e( 'Automated Cron Sync', 'trackcommerce-pro' ); ?></div>
					<div class="tc-kpi-icon" style="background: var(--tc-purple-light); color: var(--tc-purple);">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"></polyline><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path></svg>
					</div>
				</div>
				<div class="tc-kpi-value" style="font-size: 20px;">
					<?php
					$next_run = wp_next_scheduled( 'tc_pro_agency_sync_cron' );
					if ( $next_run ) {
						echo esc_html( date_i18n( 'H:i:s', $next_run ) );
					} else {
						esc_html_e( 'Inactive', 'trackcommerce-pro' );
					}
					?>
				</div>
				<div class="tc-kpi-desc"><?php esc_html_e( 'Next Scheduled Background Ping', 'trackcommerce-pro' ); ?></div>
			</div>
		</div>

		<!-- Main Portfolio Grid Card -->
		<div class="tc-pro-card">
			<div class="tc-section-header">
				<div class="tc-section-header-left">
					<div class="tc-section-accent"></div>
					<h2 class="tc-section-title"><?php esc_html_e( 'Enterprise Client Store Tracking Nodes Portfolio', 'trackcommerce-pro' ); ?></h2>
				</div>
				<div>
					<button class="button button-primary" onclick="tcProOpenAddStoreModal()">
						<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
						<?php esc_html_e( 'Add Store Node', 'trackcommerce-pro' ); ?>
					</button>
				</div>
			</div>

			<!-- Search, Filter, and Sort Controls Section -->
			<div style="display: flex; flex-wrap: wrap; gap: 15px; background: var(--tc-surface); padding: 16px 20px; border-radius: var(--tc-radius-md); border: 1px solid var(--tc-border); margin-bottom: 20px; align-items: center; justify-content: space-between;">
				<div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center;">
					<!-- Search Input -->
					<input type="text" id="tc-pro-agency-search" placeholder="<?php esc_attr_e( 'Search by store name or url...', 'trackcommerce-pro' ); ?>" style="width: 250px;" onkeyup="tcProApplyFilters()">
					
					<!-- Filter Status -->
					<select id="tc-pro-agency-filter-status" onchange="tcProApplyFilters()">
						<option value="all"><?php esc_html_e( 'All Connectivity Statuses', 'trackcommerce-pro' ); ?></option>
						<option value="Online"><?php esc_html_e( 'Online Only', 'trackcommerce-pro' ); ?></option>
						<option value="Offline"><?php esc_html_e( 'Offline / Error', 'trackcommerce-pro' ); ?></option>
					</select>

					<!-- Filter Grade -->
					<select id="tc-pro-agency-filter-grade" onchange="tcProApplyFilters()">
						<option value="all"><?php esc_html_e( 'All Health Grades', 'trackcommerce-pro' ); ?></option>
						<option value="A"><?php esc_html_e( 'Grade A Only', 'trackcommerce-pro' ); ?></option>
						<option value="B"><?php esc_html_e( 'Grade B Only', 'trackcommerce-pro' ); ?></option>
						<option value="C"><?php esc_html_e( 'Grade C Only', 'trackcommerce-pro' ); ?></option>
						<option value="D"><?php esc_html_e( 'Grade D Only', 'trackcommerce-pro' ); ?></option>
						<option value="F"><?php esc_html_e( 'Grade F Only', 'trackcommerce-pro' ); ?></option>
					</select>
				</div>

				<div style="display: flex; gap: 10px; align-items: center;">
					<!-- Sort options -->
					<select id="tc-pro-agency-sort" onchange="tcProApplyFilters()">
						<option value="score_desc"><?php esc_html_e( 'Sort: Score (High ➔ Low)', 'trackcommerce-pro' ); ?></option>
						<option value="score_asc"><?php esc_html_e( 'Sort: Score (Low ➔ High)', 'trackcommerce-pro' ); ?></option>
						<option value="name_asc"><?php esc_html_e( 'Sort: Store Name A-Z', 'trackcommerce-pro' ); ?></option>
						<option value="latency_asc"><?php esc_html_e( 'Sort: Lowest Latency', 'trackcommerce-pro' ); ?></option>
						<option value="last_scan_desc"><?php esc_html_e( 'Sort: Last Sync Recency', 'trackcommerce-pro' ); ?></option>
					</select>

					<!-- Sync All Button -->
					<button id="tc-pro-agency-refresh-btn" class="button button-secondary" onclick="tcProRefreshAllStores()">
						<span id="tc-pro-agency-refresh-icon" class="dashicons dashicons-update"></span>
						<?php esc_html_e( 'Sync Portfolio', 'trackcommerce-pro' ); ?>
					</button>
				</div>
			</div>

			<!-- Portfolio Table -->
			<div class="tc-table-scroll">
				<table class="wp-list-table widefat fixed striped" id="tc-pro-agency-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Client / Store Nodes', 'trackcommerce-pro' ); ?></th>
							<th style="width: 180px;"><?php esc_html_e( 'Endpoint Domain', 'trackcommerce-pro' ); ?></th>
							<th style="width: 120px;"><?php esc_html_e( 'Status', 'trackcommerce-pro' ); ?></th>
							<th style="width: 100px; text-align: center;"><?php esc_html_e( 'Health', 'trackcommerce-pro' ); ?></th>
							<th style="width: 80px; text-align: center;"><?php esc_html_e( 'Grade', 'trackcommerce-pro' ); ?></th>
							<th style="width: 150px;"><?php esc_html_e( 'Active Tags', 'trackcommerce-pro' ); ?></th>
							<th style="width: 110px;"><?php esc_html_e( 'Latency Trace', 'trackcommerce-pro' ); ?></th>
							<th style="width: 130px; text-align: right;"><?php esc_html_e( 'Actions', 'trackcommerce-pro' ); ?></th>
						</tr>
					</thead>
					<tbody id="tc-pro-agency-table-body">
						<?php if ( empty( $stores ) ) : ?>
							<tr>
								<td colspan="8" style="text-align: center; padding: 40px; color: var(--tc-text-muted);">
									<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-bottom: 8px; color: #cbd5e1;"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line></svg>
									<div><strong><?php esc_html_e( 'No registered clients or store nodes.', 'trackcommerce-pro' ); ?></strong></div>
									<p style="margin: 4px 0 0; font-size: 12px; color: var(--tc-text-muted);"><?php esc_html_e( 'Click "Add Store Node" to configure remote tracking telemetry targets.', 'trackcommerce-pro' ); ?></p>
								</td>
							</tr>
						<?php endif; ?>

						<?php foreach ( $stores as $id => $store ) : ?>
							<?php
							$status_badge = $store['status'] === 'Online' ? 'badge-success' : 'badge-danger';
							$status_text = $store['status'] === 'Online' ? __( 'Online', 'trackcommerce-pro' ) : __( 'Offline', 'trackcommerce-pro' );

							$score_val = $store['score'] !== '-' ? intval( $store['score'] ) : 0;
							$score_color = 'var(--tc-danger)';
							if ( $score_val >= 85 ) {
								$score_color = 'var(--tc-success)';
							} elseif ( $score_val >= 70 ) {
								$score_color = 'var(--tc-warning)';
							}

							$last_scan_ts = ! empty( $store['last_scan'] ) ? strtotime( $store['last_scan'] ) : 0;
							?>
							<tr class="tc-agency-row" 
								data-id="<?php echo esc_attr( $id ); ?>"
								data-name="<?php echo esc_attr( strtolower( $store['name'] ) ); ?>"
								data-url="<?php echo esc_attr( strtolower( $store['url'] ) ); ?>"
								data-status="<?php echo esc_attr( $store['status'] ); ?>"
								data-score="<?php echo esc_attr( $score_val ); ?>"
								data-grade="<?php echo esc_attr( $store['grade'] ); ?>"
								data-latency="<?php echo esc_attr( $store['latency'] !== '-' ? intval( $store['latency'] ) : 9999 ); ?>"
								data-last-scan="<?php echo esc_attr( $last_scan_ts ); ?>">
								
								<td>
									<strong style="font-size: 14px; color: var(--tc-text-main);"><?php echo esc_html( $store['name'] ); ?></strong>
									<?php if ( $store['is_local'] ) : ?>
										<span class="badge badge-info" style="margin-left: 6px;"><?php esc_html_e( 'Local Host', 'trackcommerce-pro' ); ?></span>
									<?php endif; ?>
								</td>
								<td>
									<a href="<?php echo esc_url( $store['url'] ); ?>" target="_blank" rel="noopener noreferrer" style="color: var(--tc-primary); font-weight: 500; text-decoration: none;"><?php echo esc_html( str_replace( array( 'http://', 'https://' ), '', rtrim( $store['url'], '/' ) ) ); ?> ↗</a>
								</td>
								<td>
									<span class="badge <?php echo $status_badge; ?>">
										<?php echo esc_html( $status_text ); ?>
									</span>
								</td>
								<td style="text-align: center;">
									<strong style="font-size: 14px; color: <?php echo $score_color; ?>;"><?php echo esc_html( $store['score'] ); ?>%</strong>
								</td>
								<td style="text-align: center;">
									<strong style="color: <?php echo $score_color; ?>; font-size: 14px;"><?php echo esc_html( $store['grade'] ); ?></strong>
								</td>
								<td>
									<div style="font-family: var(--tc-font-mono); font-size: 11px; line-height: 1.4; color: var(--tc-text-muted);">
										<div>GTM: <?php echo esc_html( $store['gtm_id'] ); ?></div>
										<div>GA4: <?php echo esc_html( $store['ga4_id'] ); ?></div>
										<div>Meta: <?php echo esc_html( $store['pixel_id'] ); ?></div>
									</div>
								</td>
								<td>
									<code style="font-family: var(--tc-font-mono); font-size: 11px; color: var(--tc-text-muted);"><?php echo esc_html( $store['latency'] !== '-' ? $store['latency'] . ' ms' : '-' ); ?></code>
								</td>
								<td>
									<div style="display: flex; gap: 6px; justify-content: flex-end;">
										<button class="button button-small button-secondary" onclick="tcProOpenEditStoreModal(<?php echo esc_attr( json_encode( $store ) ); ?>)" title="<?php esc_attr_e( 'Edit Settings', 'trackcommerce-pro' ); ?>">
											<span class="dashicons dashicons-edit"></span>
										</button>
										<?php if ( ! $store['is_local'] ) : ?>
											<button class="button button-small button-danger" onclick="tcProDeleteStore('<?php echo esc_js( $id ); ?>')" title="<?php esc_attr_e( 'Delete Site', 'trackcommerce-pro' ); ?>">
												<span class="dashicons dashicons-trash"></span>
											</button>
										<?php else : ?>
											<a href="<?php echo esc_url( admin_url( 'admin.php?page=trackcommerce-pro' ) ); ?>" class="button button-small button-primary" title="<?php esc_attr_e( 'Analyze Local Debugger', 'trackcommerce-pro' ); ?>">
												<span class="dashicons dashicons-chart-line"></span>
											</a>
										<?php endif; ?>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>

						<tr id="tc-pro-agency-no-results" style="display: none;">
							<td colspan="8" style="text-align: center; padding: 40px; color: var(--tc-text-muted);">
								<div><strong><?php esc_html_e( 'No matching store nodes found.', 'trackcommerce-pro' ); ?></strong></div>
								<p style="margin: 4px 0 0; font-size: 12px; color: var(--tc-text-muted);"><?php esc_html_e( 'Refine search keywords or adjust filter status tags.', 'trackcommerce-pro' ); ?></p>
							</td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>

		<!-- RBAC and Global Settings Section -->
		<div class="tc-pro-card">
			<div class="tc-section-header">
				<div class="tc-section-header-left">
					<div class="tc-section-accent" style="background: linear-gradient(180deg, var(--tc-primary) 0%, var(--tc-purple) 100%);"></div>
					<h2 class="tc-section-title">
						<?php esc_html_e( 'Enterprise Agency Security & Team Access (RBAC)', 'trackcommerce-pro' ); ?>
					</h2>
				</div>
			</div>
			
			<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 40px;">
				<div>
					<p style="margin: 0 0 16px; font-size: 13px; color: var(--tc-text-muted); line-height: 1.6;">
						<?php esc_html_e( 'Configure access permissions for the unified agency dashboard. By default, only full WordPress Administrators can access, register, and refresh tracking client configurations. You can optionally allow WooCommerce Shop Managers to monitor and export tracking health signals.', 'trackcommerce-pro' ); ?>
					</p>
					<div style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px; flex-wrap: wrap;">
						<label style="font-weight: 600; font-size: 13px; color: var(--tc-text-main); min-width: 200px;"><?php esc_html_e( 'Minimum Role Requirement:', 'trackcommerce-pro' ); ?></label>
						<select id="tc-pro-agency-rbac-role-select" style="padding: 8px 12px; min-width: 200px;">
							<option value="administrator" <?php selected( $rbac_role, 'administrator' ); ?>><?php esc_html_e( 'Administrator Only', 'trackcommerce-pro' ); ?></option>
							<option value="shop_manager" <?php selected( $rbac_role, 'shop_manager' ); ?>><?php esc_html_e( 'Shop Manager & Administrator', 'trackcommerce-pro' ); ?></option>
						</select>
						<button class="button button-secondary" onclick="tcProSaveRBACSettings()"><?php esc_html_e( 'Save Security Rules', 'trackcommerce-pro' ); ?></button>
					</div>
				</div>
				<div style="border-left: 1px solid var(--tc-border); padding-left: 30px; font-size: 12px; color: var(--tc-text-muted);">
					<strong style="color: var(--tc-text-main); display: block; margin-bottom: 6px;"><?php esc_html_e( 'Access Guidelines:', 'trackcommerce-pro' ); ?></strong>
					<ul style="margin: 0; padding-left: 15px; list-style-type: disc; line-height: 1.6;">
						<li><?php esc_html_e( 'Administrators always possess absolute configuration permissions.', 'trackcommerce-pro' ); ?></li>
						<li><?php esc_html_e( 'Shop Managers cannot register, edit, or delete store nodes if strict administrative rules are saved.', 'trackcommerce-pro' ); ?></li>
						<li><?php esc_html_e( 'All API calls, sync schedules, and CSV exports enforce these security capability checkpoints.', 'trackcommerce-pro' ); ?></li>
					</ul>
				</div>
			</div>
		</div>

	</div>

	<!-- Add Client Store Modal Dialog -->
	<div id="tc-pro-add-store-modal" class="tc-pro-modal-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 99999; align-items: center; justify-content: center;">
		<div class="tc-pro-modal-box">
			<div class="tc-pro-modal-header" style="display: flex; justify-content: space-between; align-items: center;">
				<h3 style="margin: 0; font-size: 15px; color: var(--tc-text-main); font-weight: 700; display: flex; align-items: center; gap: 8px;">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color: var(--tc-primary);"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
					<?php esc_html_e( 'Add New Client Store Node', 'trackcommerce-pro' ); ?>
				</h3>
				<button onclick="tcProCloseAddStoreModal()" class="tc-pro-modal-close">&times;</button>
			</div>
			<div style="padding: 24px;">
				<form id="tc-pro-add-store-form" onsubmit="tcProSubmitAddStore(event)">
					<div style="margin-bottom: 14px;">
						<label style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 12px; color: var(--tc-text-main);"><?php esc_html_e( 'Store/Client Name *', 'trackcommerce-pro' ); ?></label>
						<input type="text" id="add-store-name" required placeholder="e.g. Aura Boutique" style="width: 100%;">
					</div>
					<div style="margin-bottom: 14px;">
						<label style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 12px; color: var(--tc-text-main);"><?php esc_html_e( 'Store Endpoint URL *', 'trackcommerce-pro' ); ?></label>
						<input type="url" id="add-store-url" required placeholder="https://client-store-domain.com" style="width: 100%;">
					</div>
					<div style="margin-bottom: 14px;">
						<label style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 12px; color: var(--tc-text-main);"><?php esc_html_e( 'Primary Client Email', 'trackcommerce-pro' ); ?></label>
						<input type="email" id="add-store-email" placeholder="client@domain.com" style="width: 100%;">
					</div>
					<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 24px;">
						<div>
							<label style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 11px; color: var(--tc-text-main);">GTM Container ID</label>
							<input type="text" id="add-store-gtm" placeholder="GTM-XXXXXX" style="width: 100%; font-size: 11px; font-family: var(--tc-font-mono);">
						</div>
						<div>
							<label style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 11px; color: var(--tc-text-main);">GA4 Measurement ID</label>
							<input type="text" id="add-store-ga4" placeholder="G-XXXXXXXXXX" style="width: 100%; font-size: 11px; font-family: var(--tc-font-mono);">
						</div>
						<div>
							<label style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 11px; color: var(--tc-text-main);">Meta Pixel ID</label>
							<input type="text" id="add-store-pixel" placeholder="15 digits" style="width: 100%; font-size: 11px; font-family: var(--tc-font-mono);">
						</div>
					</div>
					<div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--tc-border); padding-top: 20px;">
						<button type="button" class="button button-secondary" onclick="tcProCloseAddStoreModal()"><?php esc_html_e( 'Cancel', 'trackcommerce-pro' ); ?></button>
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Register Node', 'trackcommerce-pro' ); ?></button>
					</div>
				</form>
			</div>
		</div>
	</div>

	<!-- Edit Client Store Modal Dialog -->
	<div id="tc-pro-edit-store-modal" class="tc-pro-modal-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 99999; align-items: center; justify-content: center;">
		<div class="tc-pro-modal-box">
			<div class="tc-pro-modal-header" style="display: flex; justify-content: space-between; align-items: center;">
				<h3 style="margin: 0; font-size: 15px; color: var(--tc-text-main); font-weight: 700; display: flex; align-items: center; gap: 8px;">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: var(--tc-primary);"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
					<?php esc_html_e( 'Edit Client Store Node', 'trackcommerce-pro' ); ?>
				</h3>
				<button onclick="tcProCloseEditStoreModal()" class="tc-pro-modal-close">&times;</button>
			</div>
			<div style="padding: 24px;">
				<form id="tc-pro-edit-store-form" onsubmit="tcProSubmitEditStore(event)">
					<input type="hidden" id="edit-store-id">
					<div style="margin-bottom: 14px;">
						<label style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 12px; color: var(--tc-text-main);"><?php esc_html_e( 'Store/Client Name *', 'trackcommerce-pro' ); ?></label>
						<input type="text" id="edit-store-name" required style="width: 100%;">
					</div>
					<div style="margin-bottom: 14px;">
						<label style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 12px; color: var(--tc-text-main);"><?php esc_html_e( 'Store Endpoint URL *', 'trackcommerce-pro' ); ?></label>
						<input type="url" id="edit-store-url" required style="width: 100%;">
					</div>
					<div style="margin-bottom: 14px;">
						<label style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 12px; color: var(--tc-text-main);"><?php esc_html_e( 'Primary Client Email', 'trackcommerce-pro' ); ?></label>
						<input type="email" id="edit-store-email" style="width: 100%;">
					</div>
					<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 24px;">
						<div>
							<label style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 11px; color: var(--tc-text-main);">GTM Container ID</label>
							<input type="text" id="edit-store-gtm" style="width: 100%; font-size: 11px; font-family: var(--tc-font-mono);">
						</div>
						<div>
							<label style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 11px; color: var(--tc-text-main);">GA4 Measurement ID</label>
							<input type="text" id="edit-store-ga4" style="width: 100%; font-size: 11px; font-family: var(--tc-font-mono);">
						</div>
						<div>
							<label style="display: block; font-weight: 600; margin-bottom: 6px; font-size: 11px; color: var(--tc-text-main);">Meta Pixel ID</label>
							<input type="text" id="edit-store-pixel" style="width: 100%; font-size: 11px; font-family: var(--tc-font-mono);">
						</div>
					</div>
					<div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--tc-border); padding-top: 20px;">
						<button type="button" class="button button-secondary" onclick="tcProCloseEditStoreModal()"><?php esc_html_e( 'Cancel', 'trackcommerce-pro' ); ?></button>
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Configurations', 'trackcommerce-pro' ); ?></button>
					</div>
				</form>
			</div>
		</div>
	</div>

	<!-- Secure Javascript for interactive filtering, sorting, syncing, and modals -->
	<script>
		// Open Modals
		function tcProOpenAddStoreModal() {
			document.getElementById('tc-pro-add-store-modal').style.display = 'flex';
		}
		function tcProCloseAddStoreModal() {
			document.getElementById('tc-pro-add-store-modal').style.display = 'none';
			document.getElementById('tc-pro-add-store-form').reset();
		}
		function tcProOpenEditStoreModal(store) {
			document.getElementById('edit-store-id').value = store.id;
			document.getElementById('edit-store-name').value = store.name;
			document.getElementById('edit-store-url').value = store.url;
			document.getElementById('edit-store-email').value = store.email || '';
			document.getElementById('edit-store-gtm').value = store.gtm_id === '-' ? '' : store.gtm_id;
			document.getElementById('edit-store-ga4').value = store.ga4_id === '-' ? '' : store.ga4_id;
			document.getElementById('edit-store-pixel').value = store.pixel_id === '-' ? '' : store.pixel_id;

			// Do not allow editing keys or url of the local store node for security
			if (store.is_local) {
				document.getElementById('edit-store-url').disabled = true;
				document.getElementById('edit-store-gtm').disabled = true;
				document.getElementById('edit-store-ga4').disabled = true;
				document.getElementById('edit-store-pixel').disabled = true;
			} else {
				document.getElementById('edit-store-url').disabled = false;
				document.getElementById('edit-store-gtm').disabled = false;
				document.getElementById('edit-store-ga4').disabled = false;
				document.getElementById('edit-store-pixel').disabled = false;
			}

			document.getElementById('tc-pro-edit-store-modal').style.display = 'flex';
		}
		function tcProCloseEditStoreModal() {
			document.getElementById('tc-pro-edit-store-modal').style.display = 'none';
			document.getElementById('tc-pro-edit-store-form').reset();
		}

		// Apply Dynamic Filtering, Searching, and Sorting
		function tcProApplyFilters() {
			var query = document.getElementById('tc-pro-agency-search').value.toLowerCase().trim();
			var statusFilter = document.getElementById('tc-pro-agency-filter-status').value;
			var gradeFilter = document.getElementById('tc-pro-agency-filter-grade').value;
			var sortVal = document.getElementById('tc-pro-agency-sort').value;

			var rows = Array.from(document.getElementsByClassName('tc-agency-row'));
			var visibleCount = 0;

			// Filtering
			rows.forEach(function(row) {
				var name = row.getAttribute('data-name');
				var url = row.getAttribute('data-url');
				var status = row.getAttribute('data-status');
				var grade = row.getAttribute('data-grade');

				var matchesQuery = !query || name.indexOf(query) !== -1 || url.indexOf(query) !== -1;
				var matchesStatus = statusFilter === 'all' || status === statusFilter;
				var matchesGrade = gradeFilter === 'all' || grade === gradeFilter;

				if (matchesQuery && matchesStatus && matchesGrade) {
					row.style.display = 'table-row';
					visibleCount++;
				} else {
					row.style.display = 'none';
				}
			});

			// Sorting visible ones
			if (visibleCount > 1) {
				var tableBody = document.getElementById('tc-pro-agency-table-body');
				rows.sort(function(a, b) {
					if (sortVal === 'score_desc' || sortVal === 'score_asc') {
						var scoreA = parseInt(a.getAttribute('data-score'));
						var scoreB = parseInt(b.getAttribute('data-score'));
						return sortVal === 'score_desc' ? scoreB - scoreA : scoreA - scoreB;
					} else if (sortVal === 'name_asc') {
						var nameA = a.getAttribute('data-name');
						var nameB = b.getAttribute('data-name');
						return nameA.localeCompare(nameB);
					} else if (sortVal === 'latency_asc') {
						var latA = parseInt(a.getAttribute('data-latency'));
						var latB = parseInt(b.getAttribute('data-latency'));
						return latA - latB;
					} else if (sortVal === 'last_scan_desc') {
						var timeA = parseInt(a.getAttribute('data-last-scan'));
						var timeB = parseInt(b.getAttribute('data-last-scan'));
						return timeB - timeA;
					}
					return 0;
				});

				// Re-attach in sorted order
				rows.forEach(function(row) {
					tableBody.appendChild(row);
				});
			}

			// Show no results row if empty
			document.getElementById('tc-pro-agency-no-results').style.display = visibleCount === 0 ? 'table-row' : 'none';
		}

		// Sync / Refresh All Stores AJAX Loop
		function tcProRefreshAllStores() {
			var btn = document.getElementById('tc-pro-agency-refresh-btn');
			var icon = document.getElementById('tc-pro-agency-refresh-icon');
			
			btn.disabled = true;
			icon.style.animation = 'tc-spin 1.2s linear infinite';

			jQuery.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'tc_pro_agency_refresh_stores',
					_wpnonce: '<?php echo esc_js( wp_create_nonce( "tc_pro_agency_action_nonce" ) ); ?>'
				},
				success: function(response) {
					icon.style.animation = 'none';
					btn.disabled = false;
					if (response.success) {
						location.reload();
					} else {
						alert('Sync error: ' + (response.data ? response.data.message : 'Unknown response.'));
					}
				},
				error: function() {
					icon.style.animation = 'none';
					btn.disabled = false;
					alert('Connection timeout during portfolio ping sync.');
				}
			});
		}

		// Submit Add Store
		function tcProSubmitAddStore(e) {
			e.preventDefault();
			
			jQuery.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'tc_pro_agency_add_store',
					store_name: jQuery('#add-store-name').val(),
					store_url: jQuery('#add-store-url').val(),
					store_email: jQuery('#add-store-email').val(),
					gtm_id: jQuery('#add-store-gtm').val(),
					ga4_id: jQuery('#add-store-ga4').val(),
					pixel_id: jQuery('#add-store-pixel').val(),
					_wpnonce: '<?php echo esc_js( wp_create_nonce( "tc_pro_agency_action_nonce" ) ); ?>'
				},
				success: function(response) {
					if (response.success) {
						tcProCloseAddStoreModal();
						location.reload();
					} else {
						alert('Add error: ' + (response.data ? response.data.message : 'Unknown.'));
					}
				},
				error: function() {
					alert('Unable to reach server to add store node.');
				}
			});
		}

		// Submit Edit Store
		function tcProSubmitEditStore(e) {
			e.preventDefault();

			jQuery.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'tc_pro_agency_edit_store',
					store_id: jQuery('#edit-store-id').val(),
					store_name: jQuery('#edit-store-name').val(),
					store_url: jQuery('#edit-store-url').val(),
					store_email: jQuery('#edit-store-email').val(),
					gtm_id: jQuery('#edit-store-gtm').val(),
					ga4_id: jQuery('#edit-store-ga4').val(),
					pixel_id: jQuery('#edit-store-pixel').val(),
					_wpnonce: '<?php echo esc_js( wp_create_nonce( "tc_pro_agency_action_nonce" ) ); ?>'
				},
				success: function(response) {
					if (response.success) {
						tcProCloseEditStoreModal();
						location.reload();
					} else {
						alert('Edit error: ' + (response.data ? response.data.message : 'Unknown.'));
					}
				},
				error: function() {
					alert('Unable to reach server to update store node.');
				}
			});
		}

		// Delete Store node
		function tcProDeleteStore(storeId) {
			if (confirm('Are you absolutely sure you want to remove this client store from your portfolio tracking? This cannot be undone.')) {
				jQuery.ajax({
					url: ajaxurl,
					type: 'POST',
					data: {
						action: 'tc_pro_agency_delete_store',
						store_id: storeId,
						_wpnonce: '<?php echo esc_js( wp_create_nonce( "tc_pro_agency_action_nonce" ) ); ?>'
					},
					success: function(response) {
						if (response.success) {
							location.reload();
						} else {
							alert('Delete error: ' + (response.data ? response.data.message : 'Unknown.'));
						}
					},
					error: function() {
						alert('Unable to complete request.');
					}
				});
			}
		}

		// Save RBAC Settings
		function tcProSaveRBACSettings() {
			var selectedRole = document.getElementById('tc-pro-agency-rbac-role-select').value;
			jQuery.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'tc_pro_agency_save_rbac',
					rbac_role: selectedRole,
					_wpnonce: '<?php echo esc_js( wp_create_nonce( "tc_pro_agency_action_nonce" ) ); ?>'
				},
				success: function(response) {
					if (response.success) {
						alert(response.data.message);
						location.reload(); // Refresh to register correct cap submenus
					} else {
						alert('Error saving rule: ' + (response.data ? response.data.message : 'Unknown.'));
					}
				},
				error: function() {
					alert('Network error while saving RBAC.');
				}
			});
		}

		// Run initially to setup default sort/filter visual state
		document.addEventListener('DOMContentLoaded', function() {
			tcProApplyFilters();
		});
	</script>
	<?php
}
