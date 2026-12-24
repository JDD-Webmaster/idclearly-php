# Publishing checklist

Not yet published. Will be `idclearly/sdk` on Packagist
(https://packagist.org). Unlike npm scopes, Packagist has no "claim the
organization first" step — the first `composer.json` with this name
submitted to packagist.org simply claims it.

## One-time setup

1. Create a Packagist account at https://packagist.org if you don't
   already have one (can log in with GitHub).
2. Push this repo to GitHub (e.g. `JDD-Webmaster/idclearly-php`).
3. On packagist.org: "Submit" → paste the GitHub repo URL. Packagist reads
   `composer.json`'s `name` field (`idclearly/sdk`) directly — no
   separate name registration step.
4. Set up the GitHub webhook Packagist's submit flow offers, so future
   pushed tags auto-update the Packagist listing without a manual
   "update" click each time.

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
   git tag v0.1.0
   git push --tags
   ```
3. If the GitHub webhook from setup step 4 is configured, Packagist
   updates automatically within a minute or two. Otherwise, click
   "Update" on the package's Packagist page by hand.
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
