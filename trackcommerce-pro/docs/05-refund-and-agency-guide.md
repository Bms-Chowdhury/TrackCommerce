# TrackCommerce Pro Documentation

## Module 5: Refund Tracking & Agency Portfolio Dashboard Guide

This guide covers real-time WooCommerce refund dispatching and central management of multi-store portfolios.

---

## 1. WooCommerce Refund Tracking Guide

Standard pixel integrations fail to account for returned merchandise, causing marketing dashboards to report inflated revenues. TrackCommerce Pro contains a backend listener that triggers refund events in real-time when full or partial refunds are processed in WooCommerce.

### How it Works
When a store administrator clicks "Refund" on an order page in WooCommerce:
1. **Partial Refund**: The plugin extracts the refunded line-items, quantities, and custom refund values.
2. **Full Refund**: The plugin references the order total, tax, and shipping parameters.
3. **Automated Dispatch**: Secure, non-blocking HTTP requests are initiated to:
   - **GA4 Measurement Protocol**: Dispatches a standardized `refund` event containing item arrays and transaction totals.
   - **Meta Conversions API**: Sends a server-side `Refund` or customized custom event with order metadata.
   - **Server GTM**: Forwards the refund payload to your server-side gateway.

### Enabling Refund Tracking
1. Go to **TrackCommerce Pro** -> **Settings**.
2. Locate the **WooCommerce Refund Tracking** section.
3. Check the **Enable Refund Tracking** box.
4. Click **Save Tracking Configuration**.

---

## 2. Multi-Store Agency Dashboard Guide

The **Agency Portfolio Dashboard** is a built-in control panel that allows agencies or multi-store owners to centrally monitor the status, health, and event volume of multiple connected stores without logging into each site individually.

### Step 1: Adding a Store to the Portfolio
1. Navigate to **TrackCommerce Pro** -> **Agency**.
2. Under **Portfolio Overview**, click **Add Portfolio Store**.
3. Fill in the store details:
   - **Store Name**: e.g., `West Coast Boutique`.
   - **Store URL**: e.g., `https://boutique.example.com`.
   - **API Token / Connection Endpoint**: Set the remote sync credentials.
4. Click **Save Store**.

### Step 2: Role-Based Access Control (RBAC)
Agencies can control who can view and manage the Portfolio tab to prevent unauthorized access.
1. Scroll to the **Agency Access Controls** section at the bottom of the Agency tab.
2. Select the minimum required user capability:
   - `Administrator` (Only administrators can access the Agency tab).
   - `Editor` (Allows editors and administrators to view).
   - `Shop Manager` (Allows shop managers to view).
3. Click **Update Role Permissions**.

### Step 3: Monitoring Portfolio Health
Once stores are linked, the Agency dashboard aggregates metrics to show:
- **Status**: Live connection status (`Active`, `Syncing`, `Offline`).
- **Health Score**: Automated diagnostic grade for each store.
- **Monthly Revenue**: Synced order values showing performance.
- **Conversion Rate**: Average conversion percentage for the remote store.
- **Sync History**: Audit logs showing when each remote store was updated.
- **Manual Sync**: Click **Sync All Stores** to trigger a real-time REST API poll of all linked portfolio nodes.
