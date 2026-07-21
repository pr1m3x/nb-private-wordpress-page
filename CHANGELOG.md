# Changelog

All notable changes to this project will be documented in this file.

The format is based on Keep a Changelog, and this project adheres to Semantic Versioning.

## [Unreleased]

### Added

- Public repository preparation files and release tooling.

## [1.1.0-beta.1] - 2026-07-21

### Added

- GitHub beta release documentation.
- Signed versioned access cookie format.
- Logout/revoke endpoint.
- REST API protection for direct page lookup, page collections, and search responses.
- Feed, embed, and oEmbed protection.
- Native WordPress sitemap exclusion.
- Yoast SEO and Rank Math sitemap exclusions.
- WordPress search and page-list exclusions.
- Admin diagnostics panel.
- Endpoint conflict detection.
- Failed bypass attempt rate limiting.
- Release ZIP build tooling.

### Changed

- Protected page handling resolves the configured slug to a WordPress page ID.
- Unauthorized requests return real HTTP 404 responses.
- Protected and plugin-generated responses send no-cache and noindex headers.
- Default documentation examples use neutral `example.com` and `private-information` values.

### Security

- Bound cookie signatures to cookie version, expiration, page ID, cookie name, site URL, configured key, and WordPress salts.
- Rejected tampered, expired, wrong-site, wrong-page, and wrong-secret cookies.
- Avoided printing the full bypass URL in admin diagnostics.

## [1.0.0] - Date unknown

### Added

- Initial private-page bypass implementation.
