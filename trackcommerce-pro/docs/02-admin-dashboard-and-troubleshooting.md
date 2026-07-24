# TrackCommerce Pro Documentation

## Module 2: Admin Dashboard & Troubleshooting Guide

This guide covers the specialized administration dashboards, automated diagnostics, and real-world troubleshooting steps.

---

## 1. Admin Dashboard Guide

The TrackCommerce Pro admin interface is divided into several sections designed to give merchants and agencies complete oversight of their tracking quality.

### Section A: Health Audit Hub
- **Overall Grade**: An automated letter grade (A, B, C, D, or F) reflecting your overall tracking health. It aggregates scores from script integrations, DataLayer validations, server API reachability, and deduplication alignment.
- **Diagnostics Status**: A list of verified checkpoints. If a critical identifier is missing or unreachable, the system changes the status to `FAIL` and provides immediate remediation.

### Section B: Real-Time Debugger Logs
The local logs list the most recent 100 tracking events captured on the store.
- **Event Name**: e.g., `view_item`, `add_to_cart`, `purchase`, `refund`.
- **Source**: Displays whether the event was dispatched browser-side (`Browser`) or server-side (`Server`).
- **Event ID**: The unique cryptographic string used to align browser and server matching.
- **Response**: Details response status (e.g., `200 OK` or specific error messages returned by Meta/Google).
- **Time**: High-precision timestamp showing execution latency.

### Section C: Pixel Quality Inspector
Scores individual tracking events based on recommended data parameters:
- **Required Parameters**: Assesses presence of `transaction_id`, `currency`, `value`, and `items`.
- **User Parameters**: Checks if hashed customer parameters (`em`, `ph`, `ct`, `st`) are mapped correctly for improved Meta Match Quality.
- **Deduplication Check**: Ensures corresponding Browser and Server events share identical `event_id` keys.

---

## 2. Troubleshooting Guide

If you experience tracking discrepancies or configuration errors, review these standard scenarios.

### Scenario A: "No Events Detected in GA4/GTM"
1. **Verify ID Format**: Ensure your GA4 ID starts with `G-` and GTM starts with `GTM-`.
2. **Check Browser Console**: Open your browser's Developer Tools (F12) and inspect the `Console` tab. If you see mixed content blocker errors, ensure your WordPress site is fully served over HTTPS.
3. **Inspect the DataLayer**: Run `console.log(window.dataLayer)` in your browser console. It should contain an array of objects representing site events. If it is undefined, verify that "Enable GTM Tracking" is toggled on in settings.

### Scenario B: "Meta Conversions API (CAPI) Dispatches Fail"
1. **Validate Access Token**: Go to **TrackCommerce Pro** -> **Diagnostics** and click **Test Conversions API**. The system performs an isolated HTTP POST directly to the Meta Graph API.
2. **Check Event Logs**: In the Real-Time Debugger, inspect any `purchase` event marked as `CAPI Error`. Look for status codes such as:
   - `400 Bad Request`: Usually means the Pixel ID is incorrect, or the Access Token is invalid or expired.
   - `401 Unauthorized`: Your Access Token lacks appropriate administrative scopes. Generate a fresh token in Meta Events Manager.

### Scenario C: "Ad-Blockers are intercepting GA4 and Pixel events"
1. **Configure Server GTM Proxying**: Create a first-party Server GTM container (e.g., `https://gtm.yourdomain.com`).
2. Navigate to **TrackCommerce Pro Settings** -> **Server-Side GTM Tracking**.
3. Check **Enable Server GTM** and paste your custom Server URL.
4. All client-side analytics calls are automatically proxied through this first-party endpoint, preventing browser ad-blockers from identifying and rejecting tracking domains.
