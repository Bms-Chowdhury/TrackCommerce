# TrackCommerce Pro Documentation

## Module 3: Google Analytics 4 (GA4) & Server GTM Setup Guide

Learn how to configure Google Analytics 4 and establish a high-performance first-party Server GTM proxy.

---

## 1. Google Analytics 4 (GA4) Setup Guide

TrackCommerce Pro features a hybrid GA4 tracking engine. It initiates tracking directly on the frontend using standard `gtag.js` but utilizes the secure GA4 Measurement Protocol to fire server-side backups for purchases and refunds, guaranteeing 100% accurate conversion records.

### Step 1: Locate Your Measurement ID
1. Log in to your **Google Analytics** account.
2. Navigate to **Admin** (bottom-left gear icon).
3. In the Property column, click **Data Streams** and select your Web Stream.
4. Copy the **Measurement ID** (formatted as `G-XXXXXXXXXX`).

### Step 2: Generate an API Secret for Measurement Protocol
To authorize server-to-server backups:
1. In the same Web Stream details page, scroll down to **Additional settings** and click **Measurement Protocol API secrets**.
2. Click **Create**, enter a name (e.g., `TrackCommerce Pro`), and click **Create**.
3. Copy the generated **Secret value** string.

### Step 3: Configure settings in TrackCommerce Pro
1. Go to **TrackCommerce Pro** -> **Settings**.
2. Paste your **GA4 Measurement ID** and **Measurement Protocol API Secret**.
3. Check the box to **Enable GA4 Tracking**.
4. Click **Save Tracking Configuration**.

---

## 2. Server GTM (SGTM) Setup Guide

Server-Side Google Tag Manager allows you to run GTM tags on a private server (hosted via Google Cloud Run, AWS, or Stape) under your own first-party subdomain (e.g., `gtm.yourstore.com`). This completely circumvents tracking restrictions and ad-blockers.

### Step 1: Create a Server GTM Container
1. Log in to your **Google Tag Manager** account.
2. Create a new Container.
3. Select **Server** as the target platform.
4. Follow the setup steps to provision a tagging server (Google Cloud's Cloud Run setup is recommended and scales to zero for cost-efficiency).

### Step 2: Set up Your Custom First-Party Subdomain
1. In your tagging server settings, map a custom subdomain (e.g., `gtm.yourstore.com`) pointing to your GTM server endpoint.
2. Ensure your DNS records (`A` or `CNAME` records) are fully propagated.

### Step 3: Configure Settings in TrackCommerce Pro
1. Open **TrackCommerce Pro** -> **Settings**.
2. Scroll to the **Server-Side GTM Tracking** section.
3. Check **Enable Server GTM**.
4. Paste your custom subdomain URL (e.g., `https://gtm.yourstore.com`) in the **Server GTM URL** field. Make sure to include the `https://` prefix.
5. Click **Test Server GTM**. The plugin will test reaching your server's `/g/collect` or standard routing endpoints to verify connectivity.
6. Once the status changes to **Connected**, click **Save Tracking Configuration**.
