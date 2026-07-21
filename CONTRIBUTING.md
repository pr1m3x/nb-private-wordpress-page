# Contributing

Thanks for contributing to NB Private Page Bypass.

## Prerequisites

- PHP 8.1 or newer
- Composer
- WordPress 6.0 or newer for manual smoke tests

## Workflow

1. Fork the repository.
2. Create a branch using `feature/`, `fix/`, `docs/`, or `security/`.
3. Make focused changes.
4. Run the local validation commands.
5. Open a pull request with the template completed.

Conventional Commits are welcome but not required.

## Local Validation

```bash
composer validate --strict
composer install
composer lint
composer phpcs
composer test
composer build
composer validate-release
```

## Pull Requests

Pull requests should include:

- summary of behavior changes
- tests performed
- WordPress and PHP versions used for manual testing
- cache/CDN notes when relevant
- screenshots only when they contain no secrets, private URLs, or client data

Behavior changes should include focused tests. Security-sensitive changes should document the threat model impact.

## Sensitive Data

Do not commit:

- real client domains
- bypass keys
- cookies
- API keys
- passwords
- hosting credentials
- database dumps
- debug logs
- screenshots containing private data
- local IDE or deployment configuration

## Security Issues

Do not open public issues for vulnerabilities. Use GitHub private vulnerability reporting as described in `SECURITY.md`.
