# Changelog

All notable changes to this project are documented here. Format: [Keep a Changelog](https://keepachangelog.com/), versions: [SemVer](https://semver.org/).

## [1.0.0] - 2026-11-13

First public release as **NestScore** (formerly the PropertyPulse learning project).

### WordPress.org review preparation
- Every PHP file now stops when loaded outside WordPress (`ABSPATH` check).
- Pre-rendered HTML (cards, results, block wrappers) is escaped at output with `wp_kses()` / `wp_kses_data()`; new `AllowedHtml` lists the tags and attributes our templates use (`nestscore_allowed_html` filter for add-ons).
- Settings page is printed by `View::display()` instead of echoing a rendered string.
- Abilities API category renamed to `nestscore-real-estate` (prefixed).
- Plugin name shortened to "NestScore" so the directory slug is `nestscore` (matches the text domain).
- Plugin Check: values in exception messages are escaped (`esc_html`, `esc_url`, casts); filter names are written out (`nestscore_score_profiles`, `nestscore_listing_sources`).
- Translations load the WordPress.org way (translate.wordpress.org); no `load_plugin_textdomain()`. The Serbian strings stay in the source repo under `languages/` for upload there.
- readme: Tested up to 7.2, map tiles explained under privacy, tags without trademarks, screenshot list matches the images.

### Added
- Location score v2: ten categories, nearest places with walking times, distance-decay scoring.
- Score profiles as data (`nestscore_score_profiles` filter); facts stored once, scores derived per profile.
- Optional real walking times with the owner's openrouteservice key (Matrix API), with fallback to estimates.
- Built-in map engine (no Leaflet/CDN): tiles, markers, popups, polygons, nearby places legend.
- Shortcodes `[nestscore_score]` and `[nestscore_map]`.
- Extension points for add-ons: service providers, listing sources (theme adapters), card footer, settings sections.
- Explicit opt-in for external services, WordPress.org readme with an External services section.

### Changed
- Leaflet from unpkg.com removed (WordPress.org guideline 8).

## [0.9.0] - 2026-11-10 (PropertyPulse)

### Added
- Listing post type, cities and features taxonomies, typed meta fields.
- Neighborhood score from OpenStreetMap (Nominatim + Overpass), background enrichment with WP-Cron.
- Blocks: property search, neighborhood score, property map.
- AI descriptions and alt text through the WordPress AI Client; demo mode.
- Abilities API: `nestscore/search-properties`.
- REST API, Agent role, settings page, admin columns, WP-CLI commands, Serbian translation.
- CI (PHPCS, PHPStan, PHPUnit, JS lint, wp-env smoke test) and release workflow.
