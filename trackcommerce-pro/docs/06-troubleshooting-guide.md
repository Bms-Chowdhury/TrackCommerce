# TrackCommerce Pro Documentation

## Module 6: Advanced Diagnostics & Troubleshooting Reference

This module is a technical reference guide for resolving tracking conflicts, validating compliance, and reviewing security constraints.

---

## 1. Diagnostics Checklist

When validating the TrackCommerce Pro installation, run this visual checklist:

```
[WordPress Admin Menu] -> [TrackCommerce Pro] -> [Diagnostics]
       │
       ├─► 1. Verify GTM Code Snippet Injected ──────► [ PASS / FAIL ]
       ├─► 2. Test GA4 Measurement API Connection ──► [ PASS / FAIL ]
       ├─► 3. Test Meta Conversions API (CAPI) ─────► [ PASS / FAIL ]
       ├─► 4. Validate Client-Side DataLayer ────────► [ PASS / FAIL ]
       └─► 5. Check Consent Mode Integration ────────► [ PASS / FAIL ]
```

---

## 2. Resolving Common Errors

### Error: "Duplication Rate High in Meta Events Manager"
- **Cause**: This happens if the frontend Meta Pixel and the server-side Conversions API (CAPI) are dispatching matching events but are not attaching matching `event_id` keys, or if the server event is delayed by more than 48 hours.
- **Fix**: Check your caching plugin settings. If you use page caching (like WP Rocket, Litespeed Cache, or Cloudflare), ensure that tracking session cookies are excluded from caching. This guarantees that a unique `event_id` is fresh for every user.

### Error: "Missing or Insufficient Permissions" (GA4 Measurement Protocol)
- **Cause**: Your GA4 API Secret is incorrect, has been deleted in Google Analytics, or contains trailing spaces from copy-paste.
- **Fix**: Go to Google Analytics -> Data Streams -> select your stream -> Measurement Protocol API secrets. Revoke the old secret, generate a fresh one, and copy-paste it directly without leading/trailing space characters.

### Error: "Server GTM: Connection Test Warning / Reachability Failed"
- **Cause**: Standard GTM server configurations return a `400` or `204` on general index paths if no client-side collect requests are attached, which is normal. However, if the server returns a `404` or `502`, your tagging container is down, unmapped, or suspended by your hosting provider.
- **Fix**: Check your Google Cloud console (or Stape dashboard) to verify that the container instance is active and has sufficient CPU allocation under load.

---

## 3. Contacting Enterprise Support

If diagnostics fail and problems persist:
1. Navigate to **TrackCommerce Pro** -> **Diagnostics**.
2. Click **Export System Info & Audit Logs** (this generates an obfuscated JSON with your settings and last 5 error logs).
3. Open a support ticket at [https://trackcommerce-pro.io/support](https://trackcommerce-pro.io/support) and attach your exported JSON payload.
4. An Enterprise Integration Engineer will review your routing and respond within 12-24 hours.
