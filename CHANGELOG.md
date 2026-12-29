# Changelog

All notable changes to this project are documented here. Format follows
[Keep a Changelog](https://keepachangelog.com/en/1.0.0/); this project
follows [Semantic Versioning](https://semver.org/).

## [0.1.1] - 2026-12-29

### Fixed
- `QuickVerifyResource::verify()`'s docblock listed dead wire fields
  `passport_number` and `company_name` — `verify()` just forwards
  `$params` as-is, so no runtime behavior was wrong, but the docblock
  (the primary reference surfaced via IDE tooltips) was. Corrected to
  `passport_image` (base64 photo of the passport's photo page — Dojah
  Document Analysis OCRs and authenticity-checks it directly) and
  `company_type` (the registered entity type enum, not a free-text
  company name). `date_of_birth` is now documented as optional for
  every check, not required for passport specifically.

## [0.1.0] - 2026-12-24

Initial release.

### Added
- `IDclearlyClient` — HMAC-SHA256 request signing and JWT token
  fetch/cache/refresh, matching https://idclearly.com/docs/authentication
  exactly (verified against the docs' own reference algorithm in tests,
  not just against itself).
- Resources: `quickVerify`, `subjects`, `verifications` (with `->nin`,
  `->bvn`, `->documents`, `->facial`, `->address` sub-resources),
  `faceCollections`, `faceDocumentCompare`, `bankStatements`, `phone`,
  `banks`, `wallet`, `hosted`.
- `IDclearly\Core\Signing::verifyWebhookSignature()` and
  `::verifyHostedCallbackSignature()` — standalone static verification
  helpers, no client instance required.
- Zero Composer runtime dependencies — `ext-curl` + `ext-json` only,
  same convention Stripe-php/Twilio-php use.

Requires PHP 8.3+. (Corrected before this version ever shipped: CI
caught that PHPUnit 12 cannot actually install on PHP 8.1/8.2, despite
an earlier `php` constraint of `^8.1` — see CLAUDE.md.)
