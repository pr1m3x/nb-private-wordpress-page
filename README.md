# NB Private Page Bypass

Protect one WordPress page behind a shareable bypass URL and a signed browser cookie.

Unauthorized visitors receive a real HTTP 404 response. Authorized visitors enter through a secret bypass URL, receive a signed temporary cookie, and are redirected to the protected page without the key remaining in the final URL.

> [!WARNING]
> This is a beta release. Test it on a staging environment before using it in production.

![Requires PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
![Requires WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b)
![License GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)

> This plugin is designed to prevent casual discovery, direct unauthorised access, crawling, and indexing of one configured WordPress page. It is not a replacement for user authentication, membership permissions, encryption, or server-level access controls for highly sensitive information.

## What It Does

NB Private Page Bypass protects a single published WordPress Page selected by slug. Direct requests to that page fail closed with HTTP 404 unless the visitor has a valid signed access cookie.

The plugin also reduces common WordPress-native discovery paths by filtering search, page lists, sitemaps, REST API responses, feeds, embeds, and oEmbed responses for the protected page.

## Use Cases

- Share a private information page with a limited audience without creating WordPress user accounts.
- Hide a temporary client, event, campaign, or internal page from casual visitors and search engines.
- Keep a page out of WordPress search, XML sitemaps, REST page collections, feeds, and embeds.
- Provide revocable link-style access through a secret key and signed cookie.

Do not use this as the only protection layer for highly sensitive records, regulated data, paid membership content, or files that require strong access control.

## How It Works

1. Configure a protected WordPress Page slug.
2. Add a long random secret key to `wp-config.php`.
3. Share the bypass endpoint URL containing the key.
4. When the key is valid, the plugin creates a signed `HttpOnly` cookie.
5. The visitor is redirected to the protected page without the key in the final URL.
6. Later page requests are allowed only while the signed cookie remains valid.
7. The logout endpoint deletes the access cookie.

```mermaid
flowchart LR
    A[Visitor opens bypass URL] --> B{Key valid?}
    B -- No --> C[Return HTTP 404]
    B -- Yes --> D[Create signed access cookie]
    D --> E[Redirect without key]
    E --> F[Protected page]
    G[Direct page request] --> H{Valid cookie?}
    H -- No --> C
    H -- Yes --> F
```

If the Mermaid diagram is not rendered, read it as: bypass URL -> key check -> signed cookie -> redirect -> protected page. Direct page requests require a valid cookie.

## Security Model

The bypass key is the shared credential. Anyone who has the bypass URL can request access until the key is changed or the endpoint is blocked.

The cookie is signed with HMAC-SHA256 and is bound to:

- cookie version
- expiration timestamp
- resolved WordPress page ID
- cookie name
- site home URL
- `NB_PRIVATE_ACCESS_KEY`
- WordPress salts

Tampered, expired, old-format, wrong-site, wrong-page, or wrong-secret cookies are rejected.

The plugin uses timing-safe comparisons for key and signature checks, sets no-cache/no-store headers for protected and plugin-generated responses, and returns HTTP 404 for failed access.

## Requirements

- WordPress 6.0 or newer.
- PHP 8.1 or newer.
- Pretty permalinks enabled.
- One published WordPress Page to protect.
- Ability to edit `wp-config.php`.
- HTTPS strongly recommended.
- Cache/CDN control for excluding protected paths.

## Installation

1. Copy `nb-private-page-bypass` into `wp-content/plugins/`.
2. Activate **NB Private Page Bypass** from WordPress Admin > Plugins.
3. Add `NB_PRIVATE_ACCESS_KEY` to `wp-config.php`.
4. Go to WordPress Admin > Settings > NB Private Page.
5. Set the protected page slug, unless it is locked with `NB_PRIVATE_PAGE_SLUG`.
6. Save permalinks if the bypass endpoint does not resolve after activation.
7. Configure cache exclusions for the protected page and plugin endpoints.

## Configuration

Add the required secret before the "stop editing" line in `wp-config.php`:

```php
define(
	'NB_PRIVATE_ACCESS_KEY',
	'replace-with-a-long-random-secret'
);
```

Use at least 64 random hexadecimal characters. Do not use placeholder values such as `replace-with`, `change-me`, `secret`, or `password`.

Optional constants:

```php
define( 'NB_PRIVATE_PAGE_SLUG', 'private-information' );
define( 'NB_PRIVATE_ACCESS_ENDPOINT', 'private-access' );
define( 'NB_PRIVATE_LOGOUT_ENDPOINT', 'private-access-logout' );
define( 'NB_PRIVATE_ACCESS_COOKIE_NAME', 'nb_private_access' );
define( 'NB_PRIVATE_COOKIE_TTL', 2592000 );
```

`NB_PRIVATE_COOKIE_TTL` is expressed in seconds. The accepted range is 5 minutes to 365 days. Invalid values fall back to 30 days.

Developer filters:

```php
apply_filters( 'nb_private_page_cookie_ttl', $ttl );
apply_filters( 'nb_private_page_rate_limit_disabled', false );
apply_filters( 'nb_private_page_rate_limit_max_failures', 20 );
```

## Example Flow

Protected page:

```text
https://example.com/private-information/
```

Bypass URL:

```text
https://example.com/private-access/?key=YOUR_SECRET_KEY
```

Logout URL:

```text
https://example.com/private-access-logout/
```

After successful access, the browser lands on the protected page URL without `key=` in the address bar.

## Admin Settings

The settings screen is available at WordPress Admin > Settings > NB Private Page.

It includes:

- protected page slug field
- warning when `NB_PRIVATE_ACCESS_KEY` is missing
- warning when the configured page cannot be resolved
- warning for endpoint conflicts
- diagnostics for page ID, title, status, secret presence, cookie TTL, HTTPS, SEO plugins, endpoints, and cache exclusions

The admin screen intentionally does not print the full bypass URL because it contains the secret key.

## Cache Configuration

The plugin defines `DONOTCACHEPAGE` when WordPress reaches protected or endpoint requests and sends no-cache/no-store headers.

You must still exclude these paths from full-page cache, CDN cache, reverse proxy cache, Varnish, Nginx FastCGI cache, LiteSpeed Cache, Cloudflare cache rules, security plugin cache, and hosting-level cache:

```text
/private-information*
/private-access*
/private-access-logout*
```

Use your actual configured slugs. Purge caches after activation, configuration changes, and secret rotation.

A cache layer that serves a response before WordPress runs can expose stale content. This plugin cannot correct responses generated outside WordPress.

## REST, Sitemap, Feed, and Embed Protection

The plugin does not disable the REST API globally.

It blocks or filters common native WordPress exposure paths:

- direct REST page lookup for the protected page
- REST page collections
- REST search responses
- native WordPress XML sitemaps
- Yoast SEO XML sitemaps
- Rank Math XML sitemaps
- WordPress frontend search
- page lists and dropdowns where native filters allow it
- page feeds
- WordPress embed views
- oEmbed discovery and response data
- common SEO canonical output on protected page access

Custom APIs, GraphQL schemas, page-builder loops, custom SQL, and third-party search indexes may need separate integration.

## Preview Behavior

Logged-in users who can edit the protected page can use normal WordPress preview URLs.

Public preview URLs do not bypass protection unless WordPress itself authenticates and authorizes the preview request.

## Cookie Behavior

The access cookie uses this format:

```text
v1.expiration.signature
```

The cookie is:

- `HttpOnly`
- `SameSite=Lax`
- `Secure` when WordPress detects HTTPS
- scoped to the WordPress cookie path

HEAD requests to the bypass endpoint redirect but do not create a cookie.

## Secret Rotation

Changing `NB_PRIVATE_ACCESS_KEY` invalidates existing cookies and requires a fresh bypass URL.

Recommended rotation steps:

1. Replace the key in `wp-config.php`.
2. Purge page, CDN, hosting, and security-plugin caches.
3. Confirm diagnostics in Settings > NB Private Page.
4. Test unauthorized 404 behavior in a private browser window.
5. Share the new bypass URL only with intended recipients.

## Logout and Revoke Endpoint

The logout endpoint clears the access cookie and redirects to the site home page:

```text
https://example.com/private-access-logout/
```

This revokes the current browser session. To revoke all existing browser sessions, rotate `NB_PRIVATE_ACCESS_KEY`.

## Rate Limiting

Failed bypass attempts are rate limited per `REMOTE_ADDR` with WordPress transients. The default limit is 20 failed attempts per 10 minutes.

The submitted key is never stored. Successful access clears the failure counter for that IP.

Rate limiting can be disabled only when needed:

```php
define( 'NB_PRIVATE_DISABLE_RATE_LIMIT', true );
```

## Known Limitations

- Protects one configured WordPress Page, not multiple pages.
- Does not protect uploaded media files or direct `/wp-content/uploads/` URLs.
- Does not encrypt page content.
- Does not replace WordPress user authentication or membership permissions.
- Does not universally filter custom SQL, custom loops, page-builder queries, GraphQL, or third-party APIs.
- Does not prevent screenshots, copied content, browser extensions, or access by server administrators.
- Requires manual cache exclusions when caches sit in front of WordPress.
- Anyone with the bypass URL can access the protected page while the key is valid.

## Media-File Warning

Images, PDFs, videos, downloads, attachment pages, and direct uploaded file URLs remain publicly accessible if someone knows the file URL. Use a separate media protection solution if the files themselves are sensitive.

## Query-String Logging Warning

The bypass URL contains the secret in the `key` query parameter. It may appear in browser history, web server logs, CDN logs, proxy logs, WAF logs, analytics tools, security plugin logs, and support screenshots.

Use long random keys, share them carefully, rotate them when exposed, and avoid placing highly sensitive secrets in environments where query strings are broadly logged.

## Compatibility

Supported:

- WordPress single-site installations
- subdirectory WordPress installations through WordPress URL and cookie path APIs
- Yoast SEO sitemap exclusion
- Rank Math sitemap exclusion
- HTTPS-aware secure cookies

Not claimed as fully supported:

- full multisite/network behavior
- domain-mapped multisite behavior
- WPGraphQL protection
- non-native REST APIs
- server-level media protection

## Development Setup

This repository includes Composer scripts for local validation and release packaging.

For local development:

1. Run `composer install`.
2. Run `composer lint`.
3. Run `composer test`.
4. Run `composer build` to create a beta ZIP in `dist/`.
5. Install the ZIP on a clean WordPress 6.0+ and PHP 8.1+ staging site.
6. Define `NB_PRIVATE_ACCESS_KEY` in `wp-config.php`.
7. Create and publish a page matching the configured slug.
8. Activate the plugin and run the manual smoke test from `docs/release-readiness.md`.

## Testing

The automated test suite currently covers static release-readiness checks for metadata, sensitive strings, documentation consistency, and package exclusions.

Manual validation should include:

- direct protected URL returns 404 without cookie
- `?page_id=PAGE_ID` returns 404 without cookie
- missing or wrong bypass key returns 404
- valid bypass key redirects without leaving `key=` in the final URL
- valid cookie allows access
- logout endpoint clears access
- secret rotation invalidates old cookies
- REST direct page lookup returns 404
- REST page/search collections exclude the page
- native, Yoast, and Rank Math sitemaps exclude the page where applicable
- feeds, embeds, and oEmbed do not expose the page
- no-cache and noindex headers are present
- cache exclusions are active outside WordPress

## Contributing

Contributions should keep the security model narrow and explicit.

Before opening a pull request:

- remove client domains, secrets, private URLs, logs, and screenshots containing sensitive data
- test unauthorized 404 behavior
- test valid bypass access
- test secret rotation
- document any changed security behavior
- add focused tests when an automated test suite is introduced

Suggested branch prefixes:

```text
feature/
fix/
docs/
security/
```

## Security Reporting

Do not report security vulnerabilities in public issues.

Please use GitHub's private vulnerability reporting feature for this repository. Enable it before making the repository public.

Please include:

- affected version
- WordPress and PHP versions
- reproduction steps
- expected and actual behavior
- relevant headers or logs with secrets removed
- whether caching, CDN, WAF, or reverse proxy layers are involved

## License

GPL-2.0-or-later. See the plugin header and WordPress `readme.txt` license fields.

## Maintained By

NB Private Page Bypass is maintained as an open-source WordPress engineering project by Northbridge.

## Publish Checklist

Before making the repository public:

- confirm the final GitHub repository owner/name
- add CI badges only after workflows exist and pass
- confirm no client domains, real bypass keys, logs, or private URLs are present
- inspect Git history before push
- rotate any key used during development
- enable GitHub Private Vulnerability Reporting
- test on a clean WordPress installation
- verify release ZIP contents
- confirm license consistency across all project files
