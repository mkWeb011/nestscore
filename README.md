# NestScore – Location Score & Maps for Property Listings

WordPress plugin for real estate agencies: a **0–100 location score** for every listing, the **nearest schools, transport, shops, doctors and parks with walking times**, and a **map** of them. OpenStreetMap data, no paid map key. Optional AI-written descriptions through the WordPress AI Client.

Free on WordPress.org; **NestScore Pro** (separate add-on) adds buyer profiles, reach maps, travel time to work, 3D sun & shadows, comparison, e-mail alerts, free-text search and adapters for Houzez, RealHomes, WP Residence and Estatik.

## How it works

```
save listing ─▶ WP-Cron job ─▶ PropertyEnricher
                                ├─ Geocoder        Nominatim (cached decorator)
                                ├─ PlaceFinder     Overpass: 10 categories, one query
                                ├─ WalkingTimes    openrouteservice Matrix │ straight-line estimate (fallback decorator)
                                └─ LocationReport  facts only, stored as JSON post meta
render ─▶ ScoreProfiles + LocationScorer ─▶ score per profile (pure functions, no I/O)
```

* Facts are stored, scores are derived: a new buyer profile needs no new API calls.
* Nothing is sent anywhere until the site owner enables **Location services** (WordPress.org guideline 7).
* The map engine (`assets/js/map.js`) is ~10 KB of our own code: no third-party CDN (guideline 8).

## Extension points

| Hook | For |
|---|---|
| `nestscore_service_providers` (filter) | add-ons register their ServiceProvider in the same DI container |
| `nestscore_score_profiles` (filter) | add `ScoreProfile` objects |
| `nestscore_listing_sources` (filter) | teach NestScore another post type (`ListingSource`, `MetaListingSource`) |
| `nestscore_card_footer` (action) | buttons under listing cards |
| `nestscore_settings_sections` (action) | extra settings in the same form |
| `nestscore_booted` (action) | container is ready |

## Development

```bash
composer install && composer check     # PHPCS (WPCS), PHPStan, PHPUnit
npm install && npm run env:start       # local WordPress with the plugin
```

Shortcodes: `[nestscore_score id="42"]`, `[nestscore_map mode="all" height="500"]`.
WP-CLI: `wp nestscore enrich --stale`, `wp nestscore describe 42 --lang=en --save`, `wp nestscore stats`.

License: GPL-2.0-or-later.
