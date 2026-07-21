# Release Artifact Report

Date: 2026-07-21

## Artifact

ZIP:

```text
dist/nb-private-page-bypass-1.1.0-beta.1.zip
```

Checksum:

```text
dist/nb-private-page-bypass-1.1.0-beta.1.zip.sha256
```

SHA-256:

```text
016f9d61e78b4564c7012a763173f20a40a28b9a523c722ea873346b45854364  nb-private-page-bypass-1.1.0-beta.1.zip
```

## ZIP Contents

```text
nb-private-page-bypass/CHANGELOG.md
nb-private-page-bypass/LICENSE
nb-private-page-bypass/nb-private-page-bypass.php
nb-private-page-bypass/README.md
nb-private-page-bypass/readme.txt
nb-private-page-bypass/uninstall.php
```

## Excluded From ZIP

- `.git`
- `.github`
- `bin`
- `docs`
- `tests`
- `vendor`
- `dist`
- Composer files
- PHPCS configuration
- contributor/security policy files not needed at runtime
- local caches and logs

## Validation

`php bin/validate-release.php`: PASS

Extracted artifact PHP lint:

- `nb-private-page-bypass.php`: PASS
- `uninstall.php`: PASS

Clean WordPress activation smoke test: NOT AUTOMATED in this workspace.
