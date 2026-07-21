# Publication Runbook

Do not run these steps until publication is explicitly approved.

## GitHub Repository

```bash
git init
git branch -M main
git add .
git commit -m "Prepare public beta release"
git remote add origin https://github.com/YOUR-GITHUB-USER/nb-private-page-bypass.git
git push -u origin main
```

After repository creation:

1. Enable GitHub Private Vulnerability Reporting.
2. Enable Issues.
3. Enable Dependabot alerts.
4. Enable secret scanning, if available.
5. Confirm CI passes.
6. Configure branch protection for `main`.

## Beta Tag and Release

Only after CI and staging smoke tests pass:

```bash
git tag v1.1.0-beta.1
git push origin v1.1.0-beta.1
composer build
composer validate-release
```

Create a GitHub prerelease titled:

```text
NB Private Page Bypass 1.1.0-beta.1
```

Upload:

```text
dist/nb-private-page-bypass-1.1.0-beta.1.zip
dist/nb-private-page-bypass-1.1.0-beta.1.zip.sha256
```

Use the notes from `docs/beta-release-notes.md`.

## Production Safety

1. Rotate any real production bypass key used during development.
2. Purge all site, CDN, hosting, and security-plugin caches.
3. Install the published ZIP on staging.
4. Run the smoke test from `docs/release-readiness.md`.
5. File beta issues for any failures.
