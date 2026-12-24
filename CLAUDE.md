# idclearly-php — project notes for AI agents and new contributors

This is `idclearly/sdk` — a server-side PHP client for the IDclearly API.
Read this before making changes.

## What this actually is, and why it exists

Same motivation as `../idclearly-node` (`@idclearly/node`) — see that
repo's `CLAUDE.md` for the fuller version. In short: IDclearly's docs
hand-write the HMAC-signing recipe in four languages; this package is that
recipe, written once in PHP. Given Nigeria's PHP ecosystem skews heavily
Laravel (same stack as `../api-idclearly` itself), this was the natural
second SDK to build after Node.

This is the **server-side** counterpart to `../face-sdk` and
`../face-sdk-flutter`. The two meet at exactly one method:
`verifications->facial->issueSdkToken()` here mints the scoped `sdk_token`
those browser/Flutter packages need, so a real `api_secret` never has to
leave a backend. Built following `../building-an-sdk-guide.pdf` — see
`../idclearly-node/CLAUDE.md` for how its principles carried over (Chapter
6's auth-design chapter in particular has an inverted application here:
the browser SDK must never hold the secret, this one *is* the thing that
holds it).

## Design choices specific to this (vs. the Node SDK)

- **Snake_case array keys, not camelCase properties.** The Node SDK
  translates camelCase TS properties to snake_case wire keys internally.
  This package skips that translation layer entirely — array keys passed
  in and returned are the exact wire format, matching every PHP code
  sample already on idclearly.com/docs. Simpler, and removes an entire
  class of "did I map this field correctly" bugs the Node SDK has to get
  right by hand for every resource.
- **Plain cURL, not Guzzle.** Same reasoning Stripe-php/Twilio-php use:
  zero Composer HTTP-client dependency means this package can never
  version-conflict with whatever HTTP client the consuming app already
  depends on.
- **`Transport` interface** (`src/Core/Transport.php`) — `HttpClient`
  depends on this, not directly on `curl_*`, specifically so tests can
  inject `tests/FakeTransport.php` instead of hitting the network. This is
  the PHP-side equivalent of stubbing global `fetch` in the Node SDK;
  PHP has no directly-stubbable global `fetch` equivalent, so the
  indirection has to be explicit here.

## Gotchas already hit — don't rediscover these

1. **`IDclearlyException`'s `code` property collides with PHP's own
   `Exception::$code`.** A promoted constructor property
   `public readonly string $code` looks fine until you remember every
   `Exception` subclass already has a non-readonly `$code` (conventionally
   an int) — redeclaring it as readonly is a **fatal error at class
   declaration time**, not a lint warning, and it will crash the very
   first time the exception class is loaded. Named the property
   `$errorCode` instead. If you're tempted to rename it back to `$code`
   for API-surface tidiness, don't — this is a real PHP engine
   constraint, not a style choice.
2. **The 401-retry closure-capture bug, PHP edition**: `send()`'s
   `$doSend` closure must capture `$bearer` by reference
   (`use (&$bearer)`), not by value — PHP closures default to by-value
   capture, and reassigning `$bearer` after a 401 refresh would otherwise
   never be visible inside the already-created closure on retry. This is
   the exact bug `../idclearly-node`'s `CLAUDE.md` documents for the Node
   SDK (there, the fix was `const` → `let`); written correctly here from
   the start specifically because that bug had just been found and fixed
   in the Node SDK minutes earlier. `tests/HttpClientTest.php`'s 401 test
   asserts the *retried* request's Authorization header, not just that a
   retry happened — that distinction is what would catch this
   regressing.
3. **`composer.json`'s `php` constraint was `^8.1` until CI actually ran
   on 8.1/8.2 and failed at `composer install`**: "phpunit/phpunit
   require php >=8.3 -> your php version (8.2.37) does not satisfy that
   requirement." Confirmed by the CI error itself, not guessed. The
   SDK's own source code needs nothing newer than 8.1 (promoted
   constructor properties, `readonly`, `match` — all 8.0/8.1), but
   PHPUnit 12 (the only thing actually exercising it) requires 8.3+. PHP
   8.1 reached end-of-life in November 2025 and 8.2 is right at its own
   boundary as of this writing, so — same reasoning as
   `../idclearly-node`'s equivalent fix — the floor was raised to `^8.3`
   to match what's actually installable and testable, rather than
   downgrading PHPUnit to chase an EOL floor. If you ever lower this
   again, actually run CI on whatever you lower it to first.
4. **Face-collections enroll/authenticate/search shipped with the wrong
   field names, and the error parser missed a whole response shape** —
   same two bugs, same root cause, found during a completeness pass
   across all three SDKs at once; see `../idclearly-node/CLAUDE.md`'s
   equivalent entries for the full story. Short version: enroll/
   authenticate/search used invented field names instead of the
   documented `subject_id`/`image_base64`(/`threshold`) — fixed, and
   `removeFace()` (the documented `DELETE .../faces/{enrollmentId}`,
   never implemented at all) was added. Separately, `HttpClient::parse()`
   only ever read `error['message']`, so `/phone/verify/*` (which returns
   `{status, message, data}`, not the standard `{success, error}` envelope)
   turned a real "Invalid or expired OTP" into a generic "Request failed
   (HTTP 422)" — fixed with a fallback to a top-level `message`.
   `confirmOtp`'s own field was also wrong: `code` → `otp` (confirmed
   against `VerifyOtpRequest::rules()` in `api-idclearly`).
   `tests/FaceCollectionsResourceTest.php` now exists specifically to
   assert request bodies match the docs — the original tests only ever
   exercised `HttpClient` itself, never a resource's actual field names.
5. **No real sandbox credentials were on hand while building this** — the
   whole test suite uses `FakeTransport`, not a live call against
   `api.idclearly.com`. Same caveat as the Node SDK; see its `CLAUDE.md`
   point 3 for the suggested next step if real credentials become
   available.

## Related repos

- `../idclearly-node` — the Node/TypeScript sibling; same design, same
  bugs already found and fixed once there.
- `../face-sdk`, `../face-sdk-flutter` — the browser/mobile counterparts.
- `../api-idclearly` — the backend this calls. Types here are hand-written
  against the docs and OpenAPI spec, not generated from the Laravel
  source — they can drift if the backend changes without a corresponding
  update here.
- `../idclearly` (Next.js) — owns `/docs/api-reference` and
  `/openapi.yaml`, the two sources this package's method shapes were
  written against.

## Publishing state (as of 2026-12-24)

Not yet published anywhere, and no Packagist vendor namespace has been
claimed yet for `idclearly/sdk` — unlike the npm `@idclearly` scope
(already established by `@idclearly/face-sdk`), Packagist has no
equivalent "claim the org first" step; the first `composer.json` pushed
under that name and submitted to packagist.org simply claims it. See
`PUBLISHING.md`.

## Testing

`composer test` (PHPUnit, `FakeTransport`, no real network).
`composer validate` for `composer.json` sanity. `php -l` on every file is
clean (no static analysis tool like PHPStan/Psalm configured yet — worth
adding before a real `1.0.0`, not required for this initial release).
