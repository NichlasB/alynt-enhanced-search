# Alynt Enhanced Search

A minimalistic, AJAX-powered search plugin for WordPress featuring a responsive grid layout, content-type filtering, and WooCommerce product integration.

## Features

- **Live search** updates results as visitors type. The form and pagination also work without JavaScript.
- **Responsive results** use a configurable grid with optional excerpts and thumbnails.
- **WooCommerce search** offers a toggle between general content and in-stock products when products are enabled.
- **Layout and colors** can be adjusted through 27 color settings and a search-page CSS editor.
- **Shortcodes** insert a search trigger or embed the full results interface in a theme or builder.
- **Search diagnostics** can record and export recent failures for troubleshooting.

## Requirements

- **WordPress:** 6.0 or later
- **PHP:** 7.4 or later
- **WooCommerce:** Optional. Activate it and include **Products** in the search post types to display the product toggle.

## Installation

1. In WordPress, choose **Plugins > Add New Plugin > Upload Plugin** and upload the release ZIP. For a manual install, extract the `alynt-enhanced-search` folder into `wp-content/plugins/`.
2. Activate **Alynt Enhanced Search** through **Plugins > Installed Plugins**.
3. Open **Settings > Enhanced Search** to choose content types and adjust the layout.

## Usage

### Search Page

By default the plugin supplies the search results template and uses the active theme’s header and footer. Visit a WordPress search URL such as `/?s=query`. Live search starts after three characters. Visitors can submit shorter terms with the search button or Enter.

### Shortcode

Use the shortcode to add a search trigger anywhere:

```
[alynt_es_search]
[alynt_es_search type="icon"]
[alynt_es_search type="button" text="Find something" class="my-custom-class"]
```

**Attributes:**

| Attribute | Values | Default | Description |
|-----------|--------|---------|-------------|
| `type` | `button`, `icon` | `button` | Display style for the search trigger |
| `text` | any string | `Search` | Button label (used when `type="button"`) |
| `class` | any string | _(empty)_ | Additional CSS class(es) on the wrapper |

Clicking the button or icon takes the user to the WordPress search results page.

### Embed search results in a custom template

For a theme or builder such as Builderius, create a template assigned to WordPress search results and place `[alynt_es_results]` in its main content area once. The surrounding template supplies the header, footer, and main landmark. Keep that template active and use the [template override filter](docs/HOOKS.md#alynt_es_override_search_template) to let it render the search route.

## Configuration

Navigate to **Settings > Enhanced Search** in the WordPress admin.

### General

| Setting | Description |
|---------|-------------|
| Post Types | Select which post types appear in search results |
| Results Per Page | Number of results per page (1–50, default 12) |
| Maximum Columns | Grid setting from 1 to 5, default 3. The layout reflows on narrower screens. |

### Display

| Setting | Description |
|---------|-------------|
| Show Excerpt | Toggle excerpt display on result cards |
| Excerpt Length | Word count for excerpts (5–100, default 20) |
| Show Featured Images (Posts) | Show thumbnail images for non-product results |
| Show Featured Images (Products) | Show thumbnail images for WooCommerce products |

### Colors

The 27 color settings cover the search form, result cards, category badges, toggle pills, and pagination. Each field accepts a six-digit hex color such as `#333333`.

### Custom CSS

Use **Custom CSS** to add styles to the search page. The editor accepts up to 10,000 characters and keeps the previous saved CSS if validation rejects a change. For editor behavior and validation details, see the [Custom CSS settings](docs/SETTINGS.md#custom-css).

For a full settings reference see [docs/SETTINGS.md](docs/SETTINGS.md).

### Search diagnostics

Administrators can enable search diagnostics under **Settings → Enhanced Search** to investigate query, cache, or response-header failures. The same panel shows recent events and lets administrators download or clear them. For retention and privacy details, see the [settings reference](docs/SETTINGS.md#search-diagnostics).

## FAQ

**Does this plugin replace my theme's search template?**
Yes, by default. To use a theme or builder template instead, follow [the embedded search setup](#embed-search-results-in-a-custom-template).

**Does it work without WooCommerce?**
Yes. General search works with the configured public content types. The product toggle appears when WooCommerce is active and Products is selected in the plugin’s settings.

**When do search changes take effect?**
Each AJAX search uses the current search settings and runs through the current WordPress query filters.

**What happens when I deactivate or delete the plugin?**
Deactivation preserves saved search settings. Deleting the plugin through WordPress removes its settings, diagnostics, and discoverable temporary data. See [Data and uninstall](docs/SETTINGS.md#data-and-uninstall).

## Local development

Use Node.js 20 or 22 and newer for the development toolchain. Run `composer install` and `npm ci` in the repository. Use `npm run build` to generate both front-end and admin assets, `npm run lint` for PHP code standards, `npm test` for PHPUnit, and `npm run test:js` for the JavaScript suite. With WP-CLI available, `npm run pot` refreshes the translation template.

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for the full version history.

## License

[GPL v2 or later](LICENSE).
