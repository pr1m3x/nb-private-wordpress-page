# NB Private Page Bypass

Protect one WordPress page behind a shareable bypass URL and a signed browser cookie.

Unauthorized visitors receive a real HTTP 404. Authorized visitors enter through a secret bypass URL, receive a signed temporary cookie, and are redirected to the protected page without the key staying in the final URL.

> [!WARNING]
> This is a beta release. Test it on staging before production use.

![Requires PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
![Requires WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b)
![License GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)

This plugin reduces casual discovery, direct unauthorised access, crawling, and indexing for one configured WordPress page. It is not a replacement for authentication, membership permissions, encryption, or server-level access control for sensitive data.

## Features

- Protects one published WordPress Page by slug.
- Grants access through a secret bypass URL.
- Stores access in a signed `HttpOnly` cookie.
- Returns real HTTP 404 for unauthorised page requests.
- Removes the secret from the final browser URL after successful access.
- Sends no-cache and noindex headers for protected/plugin-generated responses.
- Filters common WordPress exposure paths: search, page lists, REST, sitemaps, feeds, embeds, and oEmbed.
- Includes admin diagnostics, endpoint conflict detection, logout/revoke endpoint, and failed-attempt rate limiting.

## Requirements

- WordPress 6.0+
- PHP 8.1+
- Pretty permalinks
- One published WordPress Page
- Access to edit `wp-config.php`
- Manual cache/CDN exclusions for the protected URL and plugin endpoints

## Installation

Upload the release ZIP from `dist/` through WordPress Admin > Plugins > Add New > Upload Plugin, or copy the plugin directory into `wp-content/plugins/`.

Then:

1. Activate **NB Private Page Bypass**.
2. Add `NB_PRIVATE_ACCESS_KEY` to `wp-config.php`.
3. Set the protected page slug in Settings > NB Private Page.
4. Exclude the protected page and plugin endpoints from cache/CDN layers.

## Configuration

Required:

```php
define( 'NB_PRIVATE_ACCESS_KEY', 'replace-with-a-long-random-secret' );
```

Use a long random key, preferably at least 64 hex characters.

Optional:

```php
define( 'NB_PRIVATE_PAGE_SLUG', 'private-information' );
define( 'NB_PRIVATE_ACCESS_ENDPOINT', 'private-access' );
define( 'NB_PRIVATE_LOGOUT_ENDPOINT', 'private-access-logout' );
define( 'NB_PRIVATE_ACCESS_COOKIE_NAME', 'nb_private_access' );
define( 'NB_PRIVATE_COOKIE_TTL', 2592000 );
```

`NB_PRIVATE_COOKIE_TTL` is in seconds. Accepted range: 5 minutes to 365 days. Default: 30 days.

Developer filters:

```php
apply_filters( 'nb_private_page_cookie_ttl', $ttl );
apply_filters( 'nb_private_page_rate_limit_disabled', false );
apply_filters( 'nb_private_page_rate_limit_max_failures', 20 );
```

## URLs

```text
Protected page: https://example.com/private-information/
Bypass URL:    https://example.com/private-access/?key=YOUR_SECRET_KEY
Logout URL:    https://example.com/private-access-logout/
```

## Flow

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

## Access Notes

The bypass URL is a bearer credential. Anyone with the URL can obtain access while the key is valid.

Access is stored in a signed browser cookie and expires according to the configured TTL. Rotate `NB_PRIVATE_ACCESS_KEY` to revoke all existing browser sessions. Use the logout endpoint to revoke the current browser session.

## Protected Surfaces

The plugin blocks or filters common native WordPress exposure paths:

- direct page URL and `?page_id=`
- page feeds and embed views
- WordPress REST page lookup, page collections, and search responses
- native WordPress XML sitemaps
- Yoast SEO and Rank Math sitemaps
- WordPress frontend search
- native page lists/dropdowns where filters apply
- oEmbed responses and discovery links
- common SEO canonical output on protected page access

Authorized logged-in users with `edit_post` capability can use normal WordPress previews.

## Cache Rules

Exclude the real configured paths from full-page cache, CDN cache, reverse proxy cache, Varnish, Nginx FastCGI cache, LiteSpeed Cache, Cloudflare rules, WAF cache, and hosting cache:

```text
/private-information*
/private-access*
/private-access-logout*
```

A cache layer that responds before WordPress runs can expose stale content. Purge caches after activation, configuration changes, and key rotation.

## Limitations

- Protects one WordPress Page.
- Does not protect uploaded media or direct `/wp-content/uploads/` URLs.
- Does not encrypt content.
- Does not replace authentication or membership permissions.
- Custom SQL, custom loops, page-builder queries, GraphQL, third-party APIs, and external search indexes may need separate integration.
- Query-string keys can appear in browser history, server logs, CDN logs, proxy logs, WAF logs, analytics, and screenshots.
- Screenshots, copied content, browser extensions, and server administrator access cannot be prevented.

## Development

```bash
composer validate --strict
composer install
composer lint
composer phpcs
composer test
composer scan-secrets
composer build
composer validate-release
```

Release artifacts are written to `dist/`.

Current beta artifact:

```text
dist/nb-private-page-bypass-1.1.0-beta.1.zip
dist/nb-private-page-bypass-1.1.0-beta.1.zip.sha256
```

## Manual Smoke Test

Before a release, install the generated ZIP on a clean/staging WordPress site and verify:

- activation succeeds
- missing secret warning appears
- protected URL returns 404 without cookie
- `?page_id=` returns 404 without cookie
- wrong key returns 404
- correct key redirects and creates cookie
- final URL has no `key=`
- valid cookie returns 200
- logout clears access
- REST/search/sitemap/feed/embed/oEmbed do not expose the page
- no-cache and noindex headers are present

## Security Reporting

Do not report vulnerabilities in public issues. Use GitHub Private Vulnerability Reporting for this repository.

## License

GPL-2.0-or-later.
