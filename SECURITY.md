# Security Policy

## Supported Versions

Security fixes are provided for the latest tagged beta or stable release.

| Version | Supported |
| --- | --- |
| 1.1.0-beta.1 | Yes |
| Older versions | No |

## Reporting a Vulnerability

Please use GitHub's private vulnerability reporting feature for this repository.

Do not disclose suspected vulnerabilities in public issues, discussions, pull requests, screenshots, or release comments.

Include:

- affected plugin version
- WordPress version
- PHP version
- reproduction steps
- expected and actual behavior
- impact assessment
- proof of concept, with secrets removed
- suggested fix, if available
- cache, CDN, WAF, reverse proxy, or hosting layers involved

Do not include real bypass keys, cookies, client domains, personal data, database credentials, hosting credentials, or private server logs.

## Scope

In scope:

- bypass key validation
- signed cookie behavior
- unauthorised 404 behavior
- no-cache and noindex handling
- REST, sitemap, feed, embed, and oEmbed exposure paths documented by this project
- admin settings and diagnostics security

Out of scope:

- uploaded media files and direct `/wp-content/uploads/` URLs
- custom APIs, custom SQL, GraphQL schemas, and page-builder loops not integrated with WordPress-native filters
- server, CDN, WAF, or hosting cache misconfiguration outside WordPress
- attacks requiring administrator access to WordPress or the hosting environment

## Responsible Disclosure

Please allow maintainers time to investigate before public disclosure. The project does not promise a fixed resolution timeline for every report, but valid security reports will be reviewed before public discussion.
