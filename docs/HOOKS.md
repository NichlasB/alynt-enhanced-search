# Hooks Reference

## Custom Hooks

### `alynt_es_override_search_template`

Available since 1.1.0. The search template loader applies this filter during `template_include` on WordPress search requests.

| Parameter | Type | Meaning |
|-----------|------|---------|
| `$override` | bool | Whether Alynt Enhanced Search supplies its bundled search template. Defaults to `true`. |
| `$template` | string | Path to the template WordPress has selected so far. |

Return `false` when a theme or builder supplies the search template. Once that template is active and contains `[alynt_es_results]`, register the filter in site-specific code.

```php
add_filter( 'alynt_es_override_search_template', '__return_false' );
```

The plugin only applies this filter on search requests. A site with multiple search templates can inspect `$template` in a callback registered for two arguments.

## WordPress Hooks Used

### Actions

| Hook | Callback | When it runs |
|------|----------|--------------|
| `plugins_loaded` | `Alynt_Enhanced_Search::load_textdomain()` | Registers the path for plugin translations. |
| `init` | `Alynt_Enhanced_Search::init()` | Loads components for the front end, admin, or AJAX. |
| `wp_enqueue_scripts` | `Alynt_Enhanced_Search::enqueue_scripts()` | Enqueues front-end assets for the shortcode or search results. |
| `wp_enqueue_scripts`, priority 20 | `Alynt_ES_Search_Style_Manager::enqueue_dynamic_styles()` | Applies saved colors and search-page CSS after the base styles. |
| `send_headers` | `Alynt_ES_Search_Style_Manager::add_cache_headers()` | Sends no-store headers on WordPress search requests. |
| `admin_enqueue_scripts` | `Alynt_Enhanced_Search::enqueue_admin_scripts()` | Enqueues settings and code editor assets on the plugin’s settings screen. |
| `admin_menu` | `Alynt_ES_Admin_Settings_Page::add_admin_menu()` | Adds **Settings > Enhanced Search**. |
| `admin_init` | `Alynt_ES_Admin_Settings_Registry::init_settings()` and `Alynt_ES_Diagnostics_Admin::register_settings()` | Register the search settings and the diagnostics opt-in. |
| `wp_ajax_alynt_es_search` and `wp_ajax_nopriv_alynt_es_search` | `Alynt_ES_Ajax_Handler::handle_search()` | Handle authenticated and guest search requests. |
| `admin_post_alynt_es_export_diagnostics` | `Alynt_ES_Diagnostics_Admin::export()` | Downloads recent diagnostics as JSON after capability and nonce checks. |
| `admin_post_alynt_es_clear_diagnostics` | `Alynt_ES_Diagnostics_Admin::clear()` | Clears confirmed diagnostic events after capability and nonce checks. |
| `admin_notices` and `network_admin_notices` | `alynt_es_requirements_notice()` | Reports unsupported WordPress or PHP versions when the plugin cannot load. |

WordPress also calls the registered activation and deactivation callbacks for this plugin. Deleting the plugin through WordPress invokes `uninstall.php`.

### Filters

| Hook | Callback | When it runs |
|------|----------|--------------|
| `template_include` | `Alynt_ES_Search_Template_Loader::load_search_template()` | Chooses the bundled search template when the override is enabled. |
| `posts_search` | `Alynt_ES_Search_Query_Service::custom_search_filter()` | Applies the plugin’s matching rules during a search. |
| `posts_orderby` | `Alynt_ES_Search_Query_Service::custom_search_orderby()` | Applies the plugin’s result ranking during a search. |

The query service registers its two query filters at priority 10 for one search and removes them when the call finishes. They apply to the plugin’s marked query.

## AJAX Action

Send a POST request to WordPress’s `admin-ajax.php` with `action=alynt_es_search`. Both guests and signed-in users can search. Signed-in users require the `read` capability. Nonempty plugin searches share a budget of 30 per 60 seconds per site and remote address across AJAX, the standalone template, and `[alynt_es_results]`. The plugin checks this budget before its results query. Empty searches and rejected AJAX nonces leave the budget untouched.

| Field | Type | Description |
|-------|------|-------------|
| `action` | string | `alynt_es_search` |
| `nonce` | string | Nonce created with `wp_create_nonce( 'alynt_es_nonce' )`. |
| `query` | string | Search term, trimmed and limited to 200 characters. |
| `type` | string | `general` for configured non-product content or `products` for WooCommerce products. Defaults to `general`. |
| `page` | integer | Requested page from 1 to 1,000. Defaults to 1. |

A successful response has `success: true` and a `data` object.

| Data field | Type | Description |
|------------|------|-------------|
| `posts` | array | Search results on the requested page. Each item contains `id`, `title`, `url`, `excerpt`, `featured_image`, `categories`, and `type`. Category entries have `name` and `slug`. A missing image is represented by an empty value. |
| `pagination` | array | Ordered controls. Items use `type` and `text`. Navigable items also have `page` and may include `current` or `aria_label`. |
| `total` | integer | Total matching results reported by the WordPress query. |
| `search_term` | string | The normalized search term. |
| `result_count_text` | string | Localized announcement included when there are displayable results. |
| `page_unavailable` | boolean | When true, the requested page has no results and pagination offers a return to the first page. |
| `unavailable` | boolean | When true, the selected search type has no eligible content types. |

Errors have `success: false` and a `data` object containing a localized `message` and a machine-readable `code`.

| HTTP status | Code | Meaning |
|-------------|------|---------|
| 403 | `session_expired` | The nonce was rejected. |
| 403 | `permission_denied` | The signed-in account lacks search access. |
| 429 | `rate_limited` | The request limit was reached temporarily. The `Retry-After` header reports the seconds remaining. |
| 500 | `alynt_es_search_query_failed` | WordPress could not complete the search. |
| 503 | `search_unavailable` | The request counter was temporarily unavailable. |

## Shortcodes

Both shortcodes are registered in `public/class-shortcode.php`.

### `[alynt_es_search]`

Renders a link to the WordPress search results page.

| Attribute | Default | Description |
|-----------|---------|-------------|
| `type` | `button` | `button` for a text link styled as a button or `icon` for the search icon. |
| `text` | `Search` | Label for the button variant. |
| `class` | Empty | Additional CSS classes on the wrapper. |

### `[alynt_es_results]`

Renders the search interface inside a WordPress search template, with server-rendered results and pagination enhanced by JavaScript. The surrounding template supplies the header, footer, and main landmark. The shortcode takes no attributes and renders only on WordPress search requests. Use it once per template. A rate-limited embedded view displays the limit message in the surrounding page. The standalone search template sends an HTTP 429 response with `Retry-After`.

For a custom search template, pair it with the [template override filter](#alynt_es_override_search_template).
