# Changelog - TrackCommerce Pro

All notable changes to the TrackCommerce Pro plugin will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [2.1.0] - 2026-07-20
### Added
- **Upgrade Routines**: Automatically handle data migration and database state when upgrading from earlier plugin versions.
- **Uninstall script (`uninstall.php`)**: Complete secure clean-up of plugin options, transients, and logs to ensure 100% GDPR, CCPA, and database clutter compliance upon removal.
- **Languages folder & Text Domain integration**: Plugin-wide internationalization loading hooks, preparing translation-readiness via `.pot` and localized `.po/.mo` files.
- **Commercial Release Package Checklist**: Verification routines for enterprise deployments.

### Improved
- **Version Constants**: Centralized and synchronized across primary entry headers and loader files.
- **Sanitization & Escaping**: Reinforced internal escaping calls inside settings pages, pixel quality dashboards, and agency sync tools to comply with WordPress.org security parameters.
- **Local Debugger Purge Actions**: Streamlined the AJAX purge action with tight user capability checks (`manage_options`).

---

## [2.0.0] - 2026-05-15
### Added
- **Multi-Store Agency Portfolio Dashboard**: Connect and monitor multiple remote store endpoints, tracking their health scores, real-time events, and sync logs in a single central view.
- **Auto Diagnostics Engine**: Automated system scanning that detects missing tracking IDs, invalid API tokens, broken DataLayers, or duplicate events, and generates actionable, detailed recommendations.
- **Pixel Quality Inspector**: Score the quality of tracking events based on required schema parameters (transaction ID, currency, user data matching, and event matching metrics).

### Improved
- **Deduplication Alignment**: Optimized browser-server deduplication matching on purchase, add-to-cart, and begin-checkout events, leading to a 99.8% reduction in over-reporting.
- **Asynchronous Dispatch**: Offloaded Conversions API (CAPI) payload construction to minimize latency impact on order submission screens.

---

## [1.2.0] - 2026-02-10
### Added
- **Durable Refund Tracking**: Instant backend dispatch of full or partial refund telemetry to GA4, Meta, and Server GTM whenever an order is modified in WooCommerce.
- **Google Ads Conversion Tracking**: Integrated direct support for Google Ads conversions and dynamic remarketing snippets.

### Fixed
- Fixed an edge-case rounding error inside multi-currency carts where the value string could mismap with trailing decimal spaces.

---

## [1.1.0] - 2025-10-05
### Added
- **Server GTM Gateway Proxying**: Option to route GA4 data and client-side tracking assets through custom GTM Server-Side endpoints to bypass tracking limits and ad-blockers.
- **Google Consent Mode v2**: Added options to set default storage permissions (`granted` vs `denied`) for marketing, analytics, personalization, and user-data matching.

---

## [1.0.0] - 2025-06-20
### Added
- **Initial Core Release**: Standardized DataLayer loops for major WooCommerce steps (views, carts, checkout steps, purchases).
- **Direct Browser Pixel Tagging**: Asynchronous integration of GTM scripts, GA4 tracking codes, and Meta Pixel assets.
- **Local Event Debugger**: Real-time admin logging panel showing tracking payload history, timestamps, event details, and diagnostics.
