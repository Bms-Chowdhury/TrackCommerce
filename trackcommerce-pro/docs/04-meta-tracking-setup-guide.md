# TrackCommerce Pro Documentation

## Module 4: Meta Pixel & Conversions API (CAPI) Setup Guide

This guide describes how to connect Meta Pixel and set up the Conversions API (CAPI) with full event deduplication and matching parameters.

---

## 1. Meta Pixel & Conversions API (CAPI) Overview

Meta recommends a **redundant hybrid integration**—combining browser-side tracking (Meta Pixel) with server-side pipelines (Conversions API) to capture all conversion steps.

Because the same event is reported twice (once by the browser, once by the server), the platform requires:
1. **Identical Event Names**: e.g., both must fire a `Purchase` event.
2. **Identical Event IDs**: Both events must share the same unique `event_id` string so Meta can discard the duplicate.
3. **Advanced Matching Parameters**: Hashed customer data must be sent with server events to match them to Facebook users.

TrackCommerce Pro automates these steps out of the box.

---

## 2. Step-by-Step Configuration

### Step 1: Locate Your Meta Pixel ID
1. Go to your **Meta Events Manager** dashboard.
2. Select your Data Source.
3. Copy your **Pixel ID** from the upper-left (or under the Settings tab).

### Step 2: Generate a System Access Token
1. In Meta Events Manager, click on the **Settings** tab for your selected Pixel.
2. Scroll down to the **Conversions API** section.
3. Locate the **Set up manually** subsection.
4. Click **Generate access token**.
5. Copy the long cryptographic token string (starts with `EAAG...`).

### Step 3: Set up Settings in TrackCommerce Pro
1. Navigate to **TrackCommerce Pro** -> **Settings**.
2. Paste your **Meta Pixel ID**.
3. Check the box to **Enable Meta Pixel Tracking**.
4. Check the box to **Enable Conversions API**.
5. Paste your copied **System Access Token** into the token field.
6. Click **Save Tracking Configuration**.

---

## 3. How to Verify Deduplication and Match Quality

### Testing via Meta Test Events tool
To verify that events are being received and deduplicated in real-time:
1. In Meta Events Manager, navigate to the **Test Events** tab of your pixel.
2. Under "Test Server Conversions", locate your **Test Event Code** (e.g., `TEST12345`). Note that in a production release, you can use standard browser tracking or enter a test code.
3. Browse your store, add items to your cart, and complete a test purchase.
4. Look at the Test Events log in Meta. You should see each event listed with a status of:
   - **Processed**: The initial frontend event.
   - **Deduplicated**: The corresponding server CAPI event has been successfully matched and discarded because it shared an identical `event_id` with the browser pixel.
5. In your **TrackCommerce Pro** -> **Dashboard**, look at the **Real-Time Debugger** logs. Verify that the `event_id` column contains identical hash strings for both browser and server purchase dispatches.
