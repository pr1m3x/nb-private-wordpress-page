# Release Readiness Report

Date: 2026-07-21

## Repository Structure

The repository root is prepared as the plugin root. Production files are:

- `nb-private-page-bypass.php`
- `readme.txt`
- `README.md`
- `LICENSE`
- `uninstall.php`

Development files include Composer configuration, PHPCS configuration, static tests, GitHub templates, CI workflows, release tooling, and documentation.

## Sensitive-Data Scan

Status: PASS for the prepared root tree after replacing the client-specific slug with `private-information`.

Patterns checked:

- client domain
- client slug
- unresolved security email placeholder
- direct email addresses
- IP addresses
- local Windows user paths
- database password constants

Allowed documentation placeholders:

- `example.com`
- `YOUR_SECRET_KEY`
- `replace-with-a-long-random-secret`

## Git-History Scan

Status: PASS for current refs.

The current `main` branch has no normal commit history. An internal Codex reference that contained an older non-public snapshot was removed locally. `git show-ref` now returns no refs.

Before the first push, create a clean initial commit from the prepared root tree. Do not push with `--all` from a repository that contains unrelated or restored private refs.

If any older private repository history is later imported, rerun secret scanning across all revisions before publication.

## Automated Validation

Actual results in this workspace:

| Check | Result |
| --- | --- |
| PHP lint: `nb-private-page-bypass.php` | PASS |
| PHP lint: `uninstall.php` | PASS |
| PHP lint: release scripts | PASS |
| Static tests: `php tests/run.php` | PASS |
| Sensitive-data scan: `php bin/scan-secrets.php` | PASS |
| Release build: `php bin/build-release.php` | PASS |
| Release validation: `php bin/validate-release.php` | PASS |
| `composer.json` JSON parse | PASS |
| `composer validate --strict` | BLOCKED: Composer is not installed in PATH |
| PHPCS | BLOCKED: Composer dependencies are not installed |

Expected commands:

```bash
composer validate --strict
composer lint
composer test
composer phpcs
composer scan-secrets
composer build
composer validate-release
```

## Clean WordPress Smoke Test

Status: NOT AUTOMATED in this workspace.

Required before declaring WordPress.org readiness:

| Test | Status |
| --- | --- |
| Plugin activation | NOT AUTOMATED |
| Settings page | NOT AUTOMATED |
| Missing secret warning | NOT AUTOMATED |
| Valid secret configuration | NOT AUTOMATED |
| Protected page selection | NOT AUTOMATED |
| Direct page request without cookie returns 404 | NOT AUTOMATED |
| `?page_id=` returns 404 | NOT AUTOMATED |
| Wrong bypass key returns 404 | NOT AUTOMATED |
| Correct key creates cookie and redirects | NOT AUTOMATED |
| Final URL excludes `key=` | NOT AUTOMATED |
| Refresh with cookie returns 200 | NOT AUTOMATED |
| Logout removes cookie | NOT AUTOMATED |
| Private browser returns 404 | NOT AUTOMATED |
| REST direct page returns 404 or filtered response | NOT AUTOMATED |
| REST collection excludes page | NOT AUTOMATED |
| REST search excludes page | NOT AUTOMATED |
| Native sitemap excludes page | NOT AUTOMATED |
| Frontend search excludes page | NOT AUTOMATED |
| Feed/embed/oEmbed absent or 404 | NOT AUTOMATED |
| Response headers verified | NOT AUTOMATED |
| Uninstall removes plugin option only | NOT AUTOMATED |

## Plugin Check

Status: NOT RUN in this workspace.

Run the official WordPress Plugin Check before WordPress.org submission and before promoting beta to stable.

## Security Review

Critical: none found in static review.

High: none found in static review.

Medium:

- Uploaded media files remain outside the protection model. Documented limitation.
- Custom APIs, custom SQL, page-builder loops, and GraphQL can bypass native filters. Documented limitation.
- CDN/reverse-proxy cache can serve content before WordPress runs. Documented limitation and cache exclusion requirement.

Low:

- Rate limiting uses `REMOTE_ADDR` and may be coarse behind proxies. This avoids trusting spoofable forwarding headers by default.
- `Secure` cookie depends on WordPress `is_ssl()` detection. Sites behind TLS-terminating proxies must configure HTTPS detection correctly.

Informational:

- Anyone with the bypass URL can obtain access while the key is valid.
- Query-string keys may appear in infrastructure logs.

## Public GitHub Setup Recommendations

Repository name: `nb-private-page-bypass`

Description: `Protect one WordPress page behind a shareable bypass URL and signed browser cookie while returning 404 to unauthorised visitors and preventing indexing.`

Topics:

```text
wordpress
wordpress-plugin
private-page
bypass-url
signed-cookie
access-control
noindex
php
security
```

Enable:

- Issues
- Private Vulnerability Reporting
- Dependabot alerts
- secret scanning, if available
- branch protection after the first CI run

## Branch Protection

Minimum for a small personal repository:

- require pull request before merge
- require CI to pass
- block force pushes
- block branch deletion

Stricter option:

- require one approval
- require conversation resolution
- require signed commits
- limit administrator bypass

## Final Readiness

Ready for private GitHub repository: Yes

Ready for public GitHub repository: Yes, after GitHub Private Vulnerability Reporting is enabled on the public repository.

Ready for GitHub beta release: Yes for artifact preparation. Final release publication should still install the generated ZIP on staging and run the smoke test before announcing wider use.

Ready for WordPress.org submission: No. WordPress.org submission still needs official Plugin Check, screenshots/assets, readme validation, current WordPress smoke test, support process, and WordPress.org packaging review.
