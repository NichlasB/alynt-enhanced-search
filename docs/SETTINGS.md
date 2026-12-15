# Settings Reference

Open **Settings > Enhanced Search** to configure the plugin. Search settings are stored as an array in `alynt_es_settings`. Diagnostic recording has a separate option.

**Option name:** `alynt_es_settings`
**Option group:** `alynt_es_settings_group`
**Sanitize callback:** `Alynt_ES_Admin_Settings_Sanitizer::sanitize_settings()`

---

## General Settings

| Option Key | Type | Default | Validation on save | Section | Description |
|------------|------|---------|--------------|-----|-------------|
| `post_types` | array | `['post', 'page', 'product']` | Validated against registered public post types on save | General | Search uses saved content types that are still registered and public. WooCommerce and the Products selection enable the product toggle. |
| `results_per_page` | int | `12` | Whole numbers from 1 to 50. Invalid values retain the saved setting. | General | Results per page. Saved values are limited to 1–50 when search reads them. |
| `max_columns` | int | `3` | Whole numbers from 1 to 5. Invalid values retain the saved setting. | General | Controls grid density. The layout reflows as the available width changes. |

---

## Display Settings

| Option Key | Type | Default | Validation on save | Section | Description |
|------------|------|---------|--------------|-----|-------------|
| `show_excerpt` | bool | `true` | Saved as a boolean | Display | Whether to show excerpt text on result cards |
| `excerpt_length` | int | `20` | Whole numbers from 5 to 100. Invalid values retain the saved setting. | Display | Word limit used when trimming excerpts. |
| `show_featured_images_general` | bool | `true` | Saved as a boolean | Display | Show featured image thumbnails on non-product result cards |
| `show_featured_images_products` | bool | `true` | Saved as a boolean | Display | Show featured image thumbnails on WooCommerce product cards |

---

## Color Settings

Each color is saved as a string. Enter a six-digit hex value with a leading `#`, such as `#ffffff`. Invalid input keeps the saved color. The table shows defaults for fresh settings. Saved palettes are preserved on upgrade.

| Option Key | Default | Section | Description |
|------------|---------|-----|-------------|
| `search_icon_color` | `#333333` | Colors | Color of the shortcode icon in the Blocksy header |
| `search_page_bg_color` | `#ffffff` | Colors | Background color of the search results page |
| `main_title_text_color` | `#333333` | Colors | Color of the main search results heading |
| `toggle_pill_bg_color` | `#f0f0f0` | Colors | Background color of inactive content-type toggle pills |
| `toggle_pill_text_color` | `#666666` | Colors | Text color of inactive toggle pills |
| `toggle_pill_active_bg_color` | `#007cba` | Colors | Background color of the active toggle pill |
| `toggle_pill_active_text_color` | `#ffffff` | Colors | Text color of the active toggle pill |
| `result_card_border_color` | `#e0e0e0` | Colors | Border color of result cards |
| `card_title_text_color` | `#333333` | Colors | Color of result card title text |
| `card_excerpt_container_bg_color` | `#f9f9f9` | Colors | Background color of the excerpt container within a card |
| `card_excerpt_text_color` | `#666666` | Colors | Color of excerpt text |
| `category_border_color` | `#cccccc` | Colors | Border color of category or tag badges |
| `category_text_color` | `#666666` | Colors | Text color of category or tag badges |
| `category_bg_color` | `#f9f9f9` | Colors | Background color of category or tag badges |
| `product_image_bg_color` | `#ffffff` | Colors | Background color behind product featured images |
| `result_card_bg_color` | `#ffffff` | Colors | Background color of result cards |
| `pagination_item_bg_color` | `#f0f0f0` | Colors | Background color of pagination page buttons |
| `pagination_item_text_color` | `#333333` | Colors | Text color of pagination page buttons |
| `pagination_current_bg_color` | `#007cba` | Colors | Background color of the current page indicator |
| `pagination_current_text_color` | `#ffffff` | Colors | Text color of the current page indicator |
| `pagination_item_border_color` | `#767676` | Colors | Border color of pagination page buttons |
| `search_form_border_color` | `#767676` | Colors | Border color of the search form input |
| `search_form_bg_color` | `#ffffff` | Colors | Background color of the search form input |
| `search_submit_bg_color` | `#007cba` | Colors | Background color of the search submit button |
| `search_submit_bg_hover_color` | `#005a87` | Colors | Hover background color of the search submit button |
| `search_submit_text_color` | `#ffffff` | Colors | Text color of the search submit button |
| `search_submit_text_hover_color` | `#ffffff` | Colors | Hover text color of the search submit button |

---

## Custom CSS

| Option key | Type | Default | Validation on save | Section | Description |
|------------|------|---------|--------------------|---------|-------------|
| `custom_css` | string | `''` | Strips HTML tags and limits CSS to 10,000 characters. Use a relative path inside `url()` for local assets. Imports, absolute URLs, inline data URLs, resource-loading image functions, and script expressions are rejected. | Custom CSS | Adds inline styling on WordPress search pages. |

A rejected edit preserves the saved value. The search page checks saved CSS before rendering it. Existing styles that fail the policy stay visible to administrators for editing. The editor can restore a rejected draft for the submitting administrator once within five minutes, provided the submission fits the draft size limit and storage succeeds. To leave the enhanced editor, press Escape, then Tab or Shift+Tab.

## Search diagnostics

| Option key | Type | Default | Validation on save | Section |
|------------|------|---------|--------------------|---------|
| `alynt_es_diagnostics_enabled` | bool | `false` | When enabled, stored as a boolean through the `alynt_es_diagnostics` option group. | Search diagnostics |

Administrators can enable recording, download events as JSON, or clear them. The log stores timestamps and predefined event codes for conditions such as query failures, rate-counter write failures, and unavailable cache-control headers. The log holds up to 100 recent events from the past seven days per site and expires after seven days without a new event. Turning recording off stops new entries.

## Data and uninstall

- Deactivation preserves saved settings and clears registered legacy result-cache entries.
- Deleting the plugin through WordPress removes `alynt_es_settings`, `alynt_es_diagnostics_enabled`, the legacy `alynt_es_cache_keys` registry, and discoverable plugin transients. The uninstall routine also clears historical network-level settings and registry entries on multisite.
- Temporary data includes the diagnostics log, per-admin rejected CSS drafts, search request counters, and any legacy cached results. Untracked entries stored only in an external object cache expire at their original lifetime, typically one minute for request counters and five minutes for rejected CSS drafts.
