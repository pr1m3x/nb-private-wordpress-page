# NB Private Page Bypass 1.1.0-beta.1

> This is a beta release intended for staging and controlled production testing. Back up the site before installation and verify cache exclusions.

## Summary

NB Private Page Bypass protects one configured WordPress Page behind a shareable bypass URL and a signed browser cookie. Unauthorized visitors receive a real HTTP 404 response, while authorized visitors enter through the bypass endpoint and are redirected without the key remaining in the final URL.

## Major Changes

- Versioned signed access cookie format.
- Logout/revoke endpoint.
- REST API filtering for direct page lookup, page collections, and search.
- Native WordPress sitemap exclusion.
- Yoast SEO and Rank Math sitemap exclusions.
- Feed, embed, and oEmbed protection.
- Admin diagnostics.
- Endpoint conflict detection.
- Failed bypass attempt rate limiting.
- Public repository documentation and release tooling.

## Security Hardening

- Cookie signatures are bound to page ID, cookie name, site URL, WordPress salts, configured key, and expiration.
- Invalid access returns HTTP 404 and no-cache headers.
- Protected responses send noindex and no-cache headers.
- Admin diagnostics do not print the full bypass URL.

## Installation

1. Download `nb-private-page-bypass-1.1.0-beta.1.zip`.
2. Install it from WordPress Admin > Plugins > Add New > Upload Plugin.
3. Add `NB_PRIVATE_ACCESS_KEY` to `wp-config.php`.
4. Configure the protected page slug.
5. Exclude the protected page and plugin endpoints from cache/CDN layers.
6. Test in a private browser window.

## Upgrade Notes

- Back up the site first.
- Existing settings are retained.
- Existing cookies from older versions may be invalidated by the stricter cookie format.
- Share a fresh bypass URL after the upgrade if needed.
- Purge all cache/CDN/hosting caches after installation.

## Known Limitations

- Protects one WordPress Page.
- Does not protect uploaded media files.
- Does not encrypt content.
- Does not replace authentication or membership permissions.
- Custom APIs, GraphQL, custom SQL, and page-builder loops may need separate integration.
- Anyone with the bypass URL can access the page while the key is valid.
- Query-string keys can appear in logs.

## Artifact

- ZIP: `nb-private-page-bypass-1.1.0-beta.1.zip`
- Checksum: `nb-private-page-bypass-1.1.0-beta.1.zip.sha256`
- SHA-256: `016f9d61e78b4564c7012a763173f20a40a28b9a523c722ea873346b45854364`
