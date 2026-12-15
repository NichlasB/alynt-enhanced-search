=== Alynt Enhanced Search ===
Contributors: alynt
Tags: search, ajax search, woocommerce, shortcode
Requires at least: 6.0
Tested up to: 7.1.2
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A minimalistic, AJAX-powered search plugin with grid layout and WooCommerce integration.

== Description ==

Alynt Enhanced Search adds an AJAX-powered search experience to WordPress with a responsive results grid, content-type filtering, and optional WooCommerce product support.

= Features =

* Live search with an HTML form and pagination that also work without JavaScript
* Responsive results grid with configurable excerpts, thumbnails, and colors
* Optional WooCommerce search for in-stock products
* Search triggers with `[alynt_es_search]` and embedded results with `[alynt_es_results]`
* Optional diagnostics with JSON export and clear controls

== Installation ==

1. Upload the release ZIP through Plugins > Add New Plugin > Upload Plugin, or extract the plugin folder into `wp-content/plugins/`.
2. Activate Alynt Enhanced Search through Plugins > Installed Plugins.
3. Go to Settings > Enhanced Search to choose content types, layout, and colors.

== Frequently Asked Questions ==

= How can I investigate search failures? =

Administrators can enable diagnostics under Settings > Enhanced Search. The panel shows up to 100 events from the past seven days and lets administrators download or clear them. The log stores timestamps and predefined event codes.

= How do I configure this plugin? =

Go to Settings > Enhanced Search in the WordPress admin.

= How can I use search in a custom template? =

Assign your theme or builder template to WordPress search results and add `[alynt_es_results]` once. Use the `alynt_es_override_search_template` filter to let that template render the search route.

== Changelog ==

= 1.3.0 =
* Added an embeddable search results shortcode and a filter for custom search templates.
* Added optional search diagnostics with JSON export and a clear control.
* Added server-rendered results and pagination alongside live search.
* Improved keyboard focus, search feedback, mobile reflow, and localization.
* Search requests use current settings. Uninstall removes plugin data in batches across multisite installations.

= 1.2.1 =
* Fixed the header shortcode search icon size on screens 999px wide and below.

= 1.2.0 =
* Added a code editor for custom CSS in the plugin settings.

= 1.1.0 =
* Tracked cached search results for cleanup and updated the uninstall routine.
* Reorganized AJAX search, result formatting, and the plugin loader.
* Improved admin settings validation and the release build workflow.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.3.0 =
Search results now use the current WordPress query. If a custom template owns your search route, verify its template override filter and results shortcode after upgrading.

= 1.0.0 =
Initial release.
