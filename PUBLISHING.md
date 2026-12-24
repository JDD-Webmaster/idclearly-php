# Publishing checklist

Published: `idclearly/sdk` is live on Packagist
(https://packagist.org/packages/idclearly/sdk), with `v0.1.0` tagged and
picked up. The GitHub webhook from the original submit flow
(`https://packagist.org/api/github` on the `push` event, confirmed active
via `gh api repos/JDD-Webmaster/idclearly-php/hooks`) auto-syncs future
tags — no manual "Update" click needed per release.

## One-time setup (already done, documented for reference)

1. Packagist account at https://packagist.org (logged in via GitHub).
2. Repo pushed to GitHub as `JDD-Webmaster/idclearly-php`.
3. Submitted on packagist.org via the GitHub repo URL. Packagist reads
   `composer.json`'s `name` field (`idclearly/sdk`) directly — no
   separate name registration step.
4. The GitHub webhook Packagist's submit flow offers was set up at the
   same time — see confirmation above.

## Every release

1. From `idclearly-php/`:
   ```bash
   composer install
   composer validate
   composer test
   ```
2. Tag the release (Composer/Packagist read versions from git tags, not
   from a `version` field in `composer.json` — intentionally not set
   there):
   ```bash
   git tag vX.Y.Z
   git push --tags
   ```
3. The webhook updates Packagist automatically within a minute or two —
   no manual step. If it ever doesn't (e.g. the webhook gets disabled),
   click "Update" on the package's Packagist page by hand as a fallback.
4. Verify:
   ```bash
   composer show idclearly/sdk --all
   ```
   or check https://packagist.org/packages/idclearly/sdk directly.

## Automated releases

Not yet set up. Packagist's own GitHub webhook (step 4 above) already
covers "publish on tag push" — there's no separate `npm publish`-style
command to automate here, unlike the Node/npm packages in this
workspace. The only thing worth automating later is CI running
`composer test` on every push/PR, which doesn't exist yet either (no
`.github/workflows/` in this repo).
