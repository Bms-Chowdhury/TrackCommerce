# TrackCommerce Pro

TrackCommerce Pro is an enterprise-grade WooCommerce tracking infrastructure designed for high-volume stores, digital agencies, and marketing specialists. It bridges the gap between browser-side interactions and server-side compliance, providing pixel-perfect event collection, real-time deduplication, attribution modeling, and client-server alignment.

---

## Key Features

- **Advanced DataLayer Engine**: Rich, standardized schemas for WooCommerce frontend interactions (`view_item`, `add_to_cart`, `begin_checkout`, `purchase`, etc.).
- **Server GTM Gateway Proxying**: Route tracking requests through a secure first-party gateway URL, reducing ad-blocker impact.
- **Dual-Engine GA4 Tracking**: Seamlessly combines browser-side `gtag.js` tagging with secure, server-side GA4 Measurement Protocol backup events.
- **Unified Meta Pixel & Conversions API (CAPI)**: Direct browser pixels synchronized with server CAPI pipelines using unique `event_id` hashes for flawless deduplication.
- **Durable Refund Tracking**: Dispatches instant server-to-server refund telemetry to GA4, Meta, and Server GTM when orders are refunded.
- **Multi-Store Agency Portfolio Dashboard**: Centrally view, sync, and monitor tracking health, connection statuses, and pixel quality scores across multiple stores.
- **Automated Diagnostics & Real-Time Debugger**: Deep analysis of missing IDs, broken DataLayers, invalid API keys, and configuration suggestions with visual logs.
- **Privacy & Consent Compliance**: Native Google Consent Mode v2 support (`granted`/`denied` storage states) aligned with global GDPR/CCPA criteria.

---

## Requirements

- **WordPress**: 5.8 or higher
- **PHP**: 8.0 or higher
- **WooCommerce**: 5.0 or higher
- **HTTPS**: Required for Conversions API and Server-Side GTM proxying.

---

## Installation

### Manual Installation via WordPress Dashboard
1. Download the `trackcommerce-pro.zip` file.
2. Log in to your WordPress Admin panel and navigate to **Plugins** -> **Add New**.
3. Click **Upload Plugin** at the top, select your zip archive, and click **Install Now**.
4. Once completed, click **Activate Plugin**.

### Installation via FTP
1. Extract the `trackcommerce-pro` folder on your local machine.
2. Connect to your web server using an FTP/SFTP client.
3. Upload the extracted `trackcommerce-pro` folder to the `/wp-content/plugins/` directory.
4. Log in to your WordPress dashboard, navigate to **Plugins**, locate **TrackCommerce Pro**, and click **Activate**.

---

## Quick Configuration Setup

After activation, a new menu called **TrackCommerce Pro** will appear in your WordPress sidebar.

1. Navigate to **TrackCommerce Pro** -> **Settings**.
2. **Configure GTM**: Enter your **Google Tag Manager Container ID** (e.g., `GTM-XXXXXXX`) and toggle "Enable GTM Tracking".
3. **Configure GA4**: Add your **GA4 Measurement ID** (e.g., `G-XXXXXXXXXX`) and ensure "Enable GA4 Tracking" is checked.
4. **Configure Meta**: Fill in your **Meta Pixel ID** and generate a **System Access Token** from Meta Events Manager to activate the Conversions API (CAPI).
5. **Enable Consent Mode & Server-Side Tracking** if your marketing stack requires advanced cookie-less attribution.
6. Click **Save Tracking Configuration**.

---

## Developer Hooks & Filters

TrackCommerce Pro includes hooks and filters for developers to extend or alter tracking payloads.

### Filters

#### `trackcommerce_pro_datalayer_payload`
Modify the raw frontend datalayer array before it is rendered to the client browser.
```php
add_filter( 'trackcommerce_pro_datalayer_payload', function( $payload, $event_name ) {
    if ( $event_name === 'purchase' ) {
        $payload['ecommerce']['custom_partner_tag'] = 'agency_partner_123';
    }
    return $payload;
}, 10, 2 );
```

#### `trackcommerce_pro_capi_event_data`
Modify server-side Meta Conversions API parameters before payload dispatch.
```php
add_filter( 'trackcommerce_pro_capi_event_data', function( $event_data, $event_name, $order_id ) {
    $event_data['custom_data']['store_brand'] = 'Enterprise Store';
    return $event_data;
}, 10, 3 );
```

#### `trackcommerce_pro_ga4_mp_payload`
Alter the Measurement Protocol payload structure for server backup events.
```php
add_filter( 'trackcommerce_pro_ga4_mp_payload', function( $body, $order ) {
    $body['non_personalized_ads'] = true;
    return $body;
}, 10, 2 );
```

### Actions

#### `trackcommerce_pro_event_dispatched`
Fires after any event is logged in the Local debugger database.
```php
add_action( 'trackcommerce_pro_event_dispatched', function( $event_data ) {
    error_log( 'TrackCommerce Pro logged event: ' . $event_data['event_name'] );
});
```

---

## FAQ

#### 1. How is deduplication handled between Browser and Server events?
We auto-generate a cryptographically secure, unique `event_id` string for browser actions (like purchases or add-to-carts) and store it in the session/cookie. When the server fires CAPI or GA4 backup calls, it matches this exact `event_id`, allowing platforms like Meta to de-duplicate matching payloads with 100% accuracy.

#### 2. Does this plugin affect store loading speeds?
No. All frontend scripts are loaded asynchronously (`async`) and deferred (`defer`). Server-side tracking calls (CAPI and Measurement Protocol) utilize non-blocking asynchronous WordPress HTTP API requests (`wp_safe_remote_post` with custom timeouts), protecting checkout transaction speed.

#### 3. Where are tracking logs stored?
The plugin stores real-time event logs locally inside the standard `wp_options` table under `trackcommerce_pro_debugger_logs`. This keeps setup simple and avoids complex custom SQL setups unless relational databases are requested. You can view, search, and purge these logs directly in the Debugger tab.

---

## Troubleshooting

- **No Data in GTM or GA4**: Verify your IDs in Settings. Make sure no other tracking plugins are injecting the same container, causing collision.
- **Meta CAPI Failures**: Run the **Auto Diagnostics Engine** in the admin dashboard. It verifies if your System Access Token is valid and tests direct secure loopback to Meta's servers.
- **Server GTM Timeout**: Ensure your Server-Side URL begins with `https://` and is accessible globally without basic authentication headers blocking the proxy.

---

## Support & Commercial Inquiries

For premium support, custom agency setups, or enterprise volume licensing, contact:
- **Support Portal**: [https://trackcommerce-pro.io/support](https://trackcommerce-pro.io/support)
- **Email**: `enterprise-support@trackcommerce-pro.io`
- **Updates**: Seamless commercial updates are made available directly through your WordPress Plugins updater.
