# GridPane Cache Exclusion Instructions

Exclude WordPress search responses from page caching so visitors get current results and a fresh search nonce.

## Routes to check

- A query-string search like `/?s=example`. Match the `s` query parameter in the page-cache rule, including when other query parameters are present.
- Any pretty search path configured on the site, such as `/search/example/`.
- POST requests to `/wp-admin/admin-ajax.php` used for live search. Confirm your cache already bypasses these requests or use GridPane’s supported cache exclusion settings.

Nginx `location` rules match the request path. Query strings require a cache rule that can inspect request parameters. See the [GridPane knowledge base](https://gridpane.com/kb/) for the configuration method that applies to your site’s cache setup.

## Cache headers

The plugin sends these headers when WordPress processes a search request through `send_headers` and headers are still available.

```http
Cache-Control: no-cache, no-store, must-revalidate
Pragma: no-cache
Expires: 0
```

A page-cache hit can be served before WordPress runs. Check repeated requests with the cache’s response headers as well as the plugin’s headers.

## Verify the exclusion

1. Open a logged-out session and visit a query-string search twice. Test the pretty search path too if the site uses one.
2. In your browser’s Network panel, inspect the search page headers and confirm your page cache reports a bypass.
3. Edit the search term and confirm the POST to `admin-ajax.php` returns current results. Follow a pagination link and check the new results.
4. If testing immediately after a cache rule change, purge the affected cached search URLs before repeating the checks.

Each AJAX search runs a fresh WordPress query. Redis or another persistent object cache can still store short-lived request counters and optional diagnostics.
