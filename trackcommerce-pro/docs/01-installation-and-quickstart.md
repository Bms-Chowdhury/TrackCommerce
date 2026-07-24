# TrackCommerce Pro Documentation

## Module 1: Installation, Quick Start Guide & User Manual

Welcome to TrackCommerce Pro. This guide covers how to install, quickly configure, and manage your tracking infrastructure.

---

## 1. Installation Guide

TrackCommerce Pro is packaged as a standard WordPress plugin. It requires **WooCommerce (v5.0+)** and **PHP (v8.0+)** to be active on your server.

### Method A: Upload via WordPress Admin
1. Download the commercial plugin ZIP archive (`trackcommerce-pro.zip`).
2. Go to your WordPress Admin dashboard and navigate to **Plugins** -> **Add New**.
3. Click the **Upload Plugin** button at the top of the page.
4. Click **Choose File**, select the `trackcommerce-pro.zip` file, and click **Install Now**.
5. Once the file is uploaded, click **Activate Plugin**.

### Method B: Upload via FTP/SFTP
1. Extract the `trackcommerce-pro.zip` archive on your local computer.
2. Open your preferred FTP client (e.g., FileZilla, Cyberduck) and connect to your web host.
3. Navigate to your WordPress root directory, then into `/wp-content/plugins/`.
4. Upload the extracted `trackcommerce-pro` folder. Ensure the folder hierarchy is `/wp-content/plugins/trackcommerce-pro/trackcommerce-pro.php`.
5. Navigate to **Plugins** -> **Installed Plugins** in your WordPress dashboard, locate **TrackCommerce Pro**, and click **Activate**.

---

## 2. Quick Start Guide

Get up and running in less than 5 minutes by following these three steps:

### Step 1: Access Settings
Navigate to the new **TrackCommerce Pro** sidebar item in your WordPress menu, and select **Settings**.

### Step 2: Input Your Identifiers
- **Google Tag Manager**: Enter your GTM Container ID (e.g., `GTM-MS3B7X2`) and check **Enable GTM Tracking**.
- **Google Analytics 4**: Enter your GA4 Measurement ID (e.g., `G-1ABC2DEF3G`) and check **Enable GA4 Tracking**.
- **Meta (Facebook)**: Enter your Meta Pixel ID (e.g., `123456789012345`) and check **Enable Meta Pixel Tracking**.

### Step 3: Enable Server Conversions (CAPI)
For accurate attribution, paste your **Meta Conversions API System Access Token** into the field and check **Enable Conversions API**.

### Step 4: Save & Verify
Click **Save Tracking Configuration** at the bottom of the page. Then go to **TrackCommerce Pro** -> **Diagnostics** and click **Verify My Tracking** to run an instant connection audit.

---

## 3. User Manual

This section describes how to navigate, interpret, and use TrackCommerce Pro on a day-to-day basis.

### The Tracking Lifecycle
TrackCommerce Pro operates automatically. When a visitor navigates your store, the plugin:
1. **Initializes Consent**: Checks default Google Consent Mode v2 variables.
2. **Generates DataLayer**: Pushes structured variables (items, value, currency, SKU, category) to the client-side `window.dataLayer` array.
3. **Fires Frontend Pixels**: Triggers GTM and Meta tags asynchronously to avoid page rendering delay.
4. **Dispatches Server-to-Server Backups**: When a customer purchases or requests a refund, secure, non-blocking requests are dispatched to Meta CAPI and GA4 Measurement Protocol using identical `event_id` keys to ensure duplicate events are automatically combined.

### Accessing the Real-Time Debugger
To monitor active events:
1. Navigate to **TrackCommerce Pro** -> **Dashboard**.
2. Scroll to the **Real-Time Debugger** tab.
3. You will see live logs of events (`page_view`, `view_item`, `add_to_cart`, `purchase`, etc.) complete with deduplication IDs, response times, and status tags.
4. Click **Clear Debugger Logs** to purge history or **Refresh Logs** to fetch the latest tracking metrics.
