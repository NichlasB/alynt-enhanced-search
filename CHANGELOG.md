# Changelog

All notable changes to this project will be documented in this file.

## [1.3.0] - 2026-12-15

### Added

- Embed the full search interface with `[alynt_es_results]` in a theme or builder search template using the existing `alynt_es_override_search_template` filter.
- Enable site-local search diagnostics from the settings page, download recent events as JSON, or clear them.
- Use server-rendered results and pagination when JavaScript is unavailable.

### Changed

- Search requests use the current WordPress query and saved settings. Shared result caching was removed.
- Result counts use WordPress plural rules and number formatting. Search updates announce loading, results, and errors to screen readers.
- Uninstall removes plugin-owned settings, diagnostics, and discoverable temporary data in batches across multisite installations.

### Fixed

- Pagination and Retry use the visible search term. Stale result pages offer a link back to the first page.
- Explicit searches for `0` use the plugin’s search and ranking rules. Results with missing permalinks are omitted.
- AJAX, standalone, and embedded searches share a per-address limit with serialized counter updates.
- Custom CSS uses the same validation when saving and rendering. Invalid new submissions preserve the previous saved CSS.
- Improved keyboard focus, CSS editor navigation, default contrast, reduced-motion support, and mobile reflow.

## [1.2.1] - 2026-05-29

### Fixed
- Scale the header shortcode search icon down from 32px to 20px on screens 999px wide and below

## [1.2.0] - 2026-05-02

### Added
- CodeMirror-powered CSS editor support for the custom CSS admin setting
- JavaScript synchronization between the CodeMirror instance and the saved textarea value

### Changed
- Refactor search shell style enqueueing to reduce duplication in plugin bootstrap logic
- Replace the tracked deployment script with a committed `deploy.example.sh` template for local setup
- Expand ignored local-only deployment and session artifacts in Git

## [1.1.0] - 2026-03-24

### Added
- Track cached search results for cleanup. The results used a 30-second lifetime.

### Changed
- Reorganized the plugin loader, AJAX search, and result formatting.
- Updated uninstall cleanup for settings and transients.
- Improved admin settings validation and the release build workflow.

### Fixed
- JavaScript assets updated for new search features

## [1.0.0] - 2025-01-01

### Added
- AJAX-powered search with live results and no page reload
- Responsive grid layout with configurable 1–5 columns
- Content-type toggle pills to filter between all results and products
- WooCommerce integration with in-stock product filtering
- Optional featured image display for general posts and products
- Configurable excerpt display with adjustable word count
- 26 admin color picker settings covering all UI elements
- Custom CSS field for additional style overrides
- Transient-based search result caching (30-second TTL)
- Plugin-provided search results template (overrides theme template)
- `[alynt_es_search]` shortcode with button and icon display modes
- Settings page under Settings > Enhanced Search
- Automatic cache clear on plugin deactivation and uninstall
- Full uninstall cleanup (options, user meta, post meta, transients)
