=== NB Private Page Bypass ===
Contributors: nb
Tags: private page, bypass url, access cookie, noindex, 404
Requires at least: 6.0
Requires PHP: 8.1
Tested up to: 6.6
Stable tag: 1.1.0-beta.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Protects one configured WordPress Page behind a server-side bypass key and a signed access cookie.

== Description ==

NB Private Page Bypass protects a single published WordPress Page. The Page is selected by slug from WordPress Admin > Settings > NB Private Page, or locked by `NB_PRIVATE_PAGE_SLUG` in `wp-config.php`.

The plugin resolves the configured slug to the real WordPress page ID and uses that page ID internally for frontend protection, search exclusion, sitemaps, REST API filtering, feeds, embeds, and diagnostics.

Direct access without a valid cookie returns a real HTTP 404 and lets the active theme render its normal 404 template. Access is granted only after visiting the configured bypass endpoint with the correct key. The plugin then sets a signed HttpOnly cookie and redirects to the protected page without keeping the secret key in the final browser URL.

== Prerequisites ==

* WordPress 6.0 or newer.
* PHP 8.1 or newer.
* Pretty permalinks enabled.
* A published WordPress Page with the configured slug.
* Ability to edit `wp-config.php` for the required secret key.
* A WordPress admin account with the `manage_options` capability to use the settings page.
* HTTPS is strongly recommended. The cookie uses `Secure` automatically when WordPress detects HTTPS via `is_ssl()`.
* Full-page cache, CDN cache, Varnish, Nginx FastCGI cache, LiteSpeed Cache, security/WAF cache, and hosting-level cache must exclude the protected URL and both plugin endpoints.

== Configuration ==

Add the required secret constant to `wp-config.php` before:

`/* That's all, stop editing! Happy publishing. */`

Required:

`define( 'NB_PRIVATE_ACCESS_KEY', 'replace-with-a-long-random-secret' );`

Recommended key strength: at least 64 random hexadecimal characters. Do not use placeholder values such as `replace-with`, `change-me`, `secret`, or `password`.

Set the protected page slug from WordPress Admin > Settings > NB Private Page.

Optional `wp-config.php` override:

`define( 'NB_PRIVATE_PAGE_SLUG', 'private-information' );`

If `NB_PRIVATE_PAGE_SLUG` is defined, it overrides and locks the admin setting.

Optional endpoint and cookie constants:

`define( 'NB_PRIVATE_ACCESS_ENDPOINT', 'private-access' );`
`define( 'NB_PRIVATE_LOGOUT_ENDPOINT', 'private-access-logout' );`
`define( 'NB_PRIVATE_ACCESS_COOKIE_NAME', 'nb_private_access' );`

Optional cookie lifetime:

`define( 'NB_PRIVATE_COOKIE_TTL', 2592000 );`

Use seconds in `wp-config.php`. `DAY_IN_SECONDS` is a WordPress runtime constant and may not be available yet when `wp-config.php` is parsed.

The default cookie lifetime is 30 days. The plugin accepts only positive TTL values between 5 minutes and 365 days. Invalid values fall back to 30 days. Developers can also use:

`apply_filters( 'nb_private_page_cookie_ttl', $ttl );`

== Bypass URLs ==

Example protected page:

`https://example.com/private-information/`

Example bypass URL:

`https://example.com/private-access/?key=your-secret`

Example logout/revoke URL:

`https://example.com/private-access-logout/`

The full bypass URL is a private credential. It may be recorded in browser history, web-server logs, CDN logs, proxy logs, WAF logs, analytics tools, and security plugin logs. Share it only with people who should have access.

== Cookie Format ==

The access cookie uses this format:

`v1.expiration.signature`

The HMAC payload is bound to:

* cookie version
* expiration timestamp
* resolved WordPress page ID
* cookie name
* site home URL
* `NB_PRIVATE_ACCESS_KEY`
* WordPress salts

Tampered, expired, old-format, wrong-site, wrong-page, or wrong-secret cookies are rejected.

The cookie is:

* HttpOnly
* SameSite=Lax
* Secure when HTTPS is detected
* scoped to the WordPress cookie path

The logout endpoint deletes the same cookie name with the same path/domain behavior used when creating it.

== Protected Surfaces ==

Without a valid cookie, the protected page returns 404 for normal WordPress frontend URLs including:

* `/configured-slug/`
* `/configured-slug`
* `/?page_id=PAGE_ID`
* `/index.php/configured-slug/`
* `/configured-slug/?anything=value`
* `/configured-slug/feed/`
* `/configured-slug/embed/`

The page is excluded from:

* native WordPress XML sitemaps
* WordPress frontend search
* `wp_list_pages`
* common frontend page lists and dropdowns where WordPress native filters allow it
* Yoast SEO XML sitemaps
* Rank Math XML sitemaps
* WordPress REST page collections
* WordPress REST search responses
* direct WordPress REST page lookup
* oEmbed responses for the protected page

The plugin removes shortlink, oEmbed discovery links, and common SEO canonical output for the protected page during valid access.

== REST API, Feeds, Embeds, and oEmbed ==

The plugin does not disable the REST API globally.

It blocks or filters:

* `/wp-json/wp/v2/pages/PAGE_ID`
* `/wp-json/wp/v2/pages`
* `/wp-json/wp/v2/search`
* `/wp-json/oembed/1.0/embed?url=...`
* page feeds
* WordPress embed views
* oEmbed response data

The goal is to avoid leaking title, excerpt, content, slug, or permalink through native WordPress endpoints.

== Preview Policy ==

Authorized logged-in users with `edit_post` capability for the protected page can use normal WordPress preview URLs.

Public preview URLs do not bypass protection unless WordPress itself authenticates and authorizes the preview request. The bypass cookie continues to work normally.

== Cache Requirements ==

The plugin sets `DONOTCACHEPAGE` where WordPress execution reaches the plugin and sends no-cache headers for protected/plugin-generated responses.

Exclude these paths from reverse proxy, CDN, Varnish, Nginx FastCGI cache, LiteSpeed Cache, security plugin cache, and hosting cache:

* `/configured-slug*`
* `/private-access*`
* `/private-access-logout*`

Use the actual configured slugs shown in Settings > NB Private Page > Diagnostics.

Important: a reverse proxy, CDN, Varnish, Nginx FastCGI cache, LiteSpeed Cache, or hosting-level cache may answer before WordPress runs. In that case this plugin cannot fix cached exposure. Purge cache after activation or configuration changes.

== Rate Limiting ==

Failed bypass attempts are rate limited per `REMOTE_ADDR` with transients. The default limit is 20 failed attempts per 10 minutes.

The submitted key is never stored.

Successful access clears the failure counter for that IP.

Disable rate limiting with:

`define( 'NB_PRIVATE_DISABLE_RATE_LIMIT', true );`

Developers can also use:

`apply_filters( 'nb_private_page_rate_limit_disabled', false );`
`apply_filters( 'nb_private_page_rate_limit_max_failures', 20 );`

`REMOTE_ADDR` is used intentionally. The plugin does not blindly trust `X-Forwarded-For` because that header is often spoofable unless the proxy chain is tightly controlled.

== Admin Diagnostics ==

Settings > NB Private Page includes a read-only diagnostics panel showing:

* configured page slug
* resolved page ID
* page title
* post status
* whether the page is published
* whether the secret exists
* secret length, but never the secret itself
* weak/placeholder key warning
* cookie name
* cookie TTL
* access endpoint
* logout endpoint
* HTTPS detected
* Secure cookie active
* Yoast active
* Rank Math active
* WPGraphQL active
* protected page URL without secret
* logout URL
* recommended cache exclusions

The admin HTML never prints the full bypass URL with the secret.

== Endpoint Conflicts ==

The plugin fails closed and shows an admin warning if:

* the access endpoint is empty
* the logout endpoint is empty
* both endpoints use the same slug
* an endpoint slug conflicts with an existing WordPress Page

Rewrite rules are added on init and flushed only on plugin activation/deactivation. Manual permalink save is only a troubleshooting fallback.

== Limitations ==

The plugin protects the WordPress Page route and common WordPress-native exposure paths. It cannot universally filter:

* custom `WP_Query` loops that ignore native filters
* page-builder custom loops
* custom SQL
* third-party REST APIs
* third-party GraphQL schemas
* external search indexes

WPGraphQL is detected in diagnostics, but this plugin does not add a hard dependency on WPGraphQL and does not claim full GraphQL protection. Use a WPGraphQL-specific integration if the protected page is exposed through GraphQL.

Media files are not automatically protected. Images, PDFs, videos, downloadable files, attachment URLs, and direct `/wp-content/uploads/` URLs remain publicly accessible if someone knows the URL. Use a separate media protection solution if the files themselves are sensitive.

The plugin is intended for single-site WordPress. It may work on multisite per-site activation, but full multisite, domain mapping, and cross-site network behavior are not claimed as supported. Single-site subdirectory installations are supported through WordPress URL and cookie path APIs.

== Uninstall ==

Deactivation does not delete settings.

Uninstall deletes only this plugin option:

* `nb_private_page_bypass_page_slug`

Uninstall does not delete the protected WordPress Page, does not edit `wp-config.php`, and does not delete unrelated transients or settings.

== Upgrade from 1.0.0 ==

Version 1.1.0-beta.1 intentionally invalidates old cookies because the cookie format changed to the stricter `v1.expiration.signature` format.

After upgrading:

1. Purge all page/CDN/hosting caches.
2. Confirm `NB_PRIVATE_ACCESS_KEY` is still defined.
3. Visit Settings > NB Private Page and confirm diagnostics.
4. Share a fresh bypass URL if needed.

== Test Plan ==

Run these tests after installation or upgrade:

1. Direct protected URL without cookie returns 404.
2. Direct `?page_id=PAGE_ID` access without cookie returns 404.
3. URL without trailing slash returns 404 without cookie.
4. URL with arbitrary query parameters returns 404 without cookie.
5. Wrong bypass key returns 404 and does not create a cookie.
6. Missing bypass key returns 404 and does not create a cookie.
7. Correct bypass key redirects to the protected page.
8. Final browser URL does not contain `key=`.
9. Refresh with valid cookie keeps access.
10. New incognito browser gets 404.
11. Logout endpoint deletes access and redirects home.
12. Expired cookie is rejected.
13. Tampered cookie expiration is rejected.
14. Tampered cookie signature is rejected.
15. Cookie from a different page ID is rejected.
16. Rotating `NB_PRIVATE_ACCESS_KEY` invalidates existing cookies.
17. REST direct page request returns 404.
18. REST page collection excludes the page.
19. REST search excludes the page.
20. RSS/feed URL returns 404 without cookie.
21. Embed URL returns 404 without cookie.
22. oEmbed endpoint for the page returns 404 or no data.
23. Native WordPress sitemap excludes the page.
24. Yoast sitemap excludes the page when Yoast is active.
25. Rank Math sitemap excludes the page when Rank Math is active.
26. WordPress frontend search excludes the page.
27. `wp_list_pages` excludes the page.
28. Authorized editor preview works.
29. Unauthorized/public preview does not bypass protection.
30. GET requests behave as expected.
31. HEAD requests do not create a bypass cookie.
32. Protected response sends noindex/no-cache headers.
33. Plugin-generated 404 sends no-cache and `X-Robots-Tag: noindex, nofollow, noarchive`.
34. Cache exclusions are configured at server/CDN/cache-plugin level.
35. HTTPS sets a Secure cookie.
36. HTTP development environment does not set Secure.
37. Subdirectory WordPress installation uses the correct cookie path and redirects.
38. Endpoint slug conflict shows admin warning and fails closed.
39. Missing protected Page shows admin warning.
40. Draft/private protected Page shows admin warning and is not treated as a valid protected published page.
41. Uninstall removes only the plugin option.
42. Media file URLs remain directly accessible as documented.
