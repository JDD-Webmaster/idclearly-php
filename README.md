# idclearly/sdk

Server-side PHP client for the [IDclearly API](https://idclearly.com/docs) — identity verification for Nigeria (NIN, BVN, driver's licence, voter's card, passport, CAC, facial liveness, phone/email intelligence, AML screening, and more).

This package signs every request for you (HMAC-SHA256 + JWT) and holds your real `api_secret`. **It is a server-only package.** If you need to embed live face/liveness capture in a browser or mobile app, use [`@idclearly/face-sdk`](https://www.npmjs.com/package/@idclearly/face-sdk) (web) or `idclearly_face_capture` (Flutter) instead; this package is what mints the short-lived `sdk_token` those packages need (`$idclearly->verifications->facial->issueSdkToken()`), so your real secret never has to leave your backend.

## Install

```bash
composer require idclearly/sdk
```

Requires PHP 8.3+, `ext-curl`, `ext-json` — no Composer HTTP client dependency (plain cURL, the same convention Stripe's and Twilio's PHP SDKs use, specifically so this package never conflicts with whatever HTTP client version your own app already depends on). The SDK's own code needs nothing newer than PHP 8.1, but PHPUnit 12 (the test suite) requires 8.3+ — see [CLAUDE.md](./CLAUDE.md) for why the floor is set to match that rather than downgrading PHPUnit.

## Quick start

```php
<?php

use IDclearly\IDclearlyClient;

$idclearly = new IDclearlyClient(
    clientKey: getenv('IDCLEARLY_CLIENT_KEY'),
    apiSecret: getenv('IDCLEARLY_API_SECRET'),
);

$result = $idclearly->quickVerify->verify([
    'checks' => ['nin'],
    'nin' => '12345678901',
]);

echo $result['outcome']; // "approved" | "rejected" | "manual_review" | "inconclusive"
```

Array keys mirror the API's wire format exactly (snake_case, same as every sample on [idclearly.com/docs](https://idclearly.com/docs)) — what you see in the docs is what you pass here, no translation layer to keep in your head.

Every method throws `IDclearly\Core\IDclearlyException` (with `->errorCode`, `->status`, `->data`, and the usual `->getMessage()`) on failure:

```php
use IDclearly\Core\IDclearlyException;

try {
    $idclearly->quickVerify->verify(['checks' => ['bvn'], 'bvn' => '12345678901']);
} catch (IDclearlyException $e) {
    if ($e->errorCode === 'INSUFFICIENT_BALANCE') {
        // top up and retry
    }
    throw $e;
}
```

## Why this package holds your secret, and `@idclearly/face-sdk` never does

Anything shipped into a browser can be read by whoever is using that browser — view-source, a breakpoint, or the Network tab reveals any string your JavaScript ever held. A long-lived secret able to perform privileged actions must never be one of those strings. This package runs on your server, where that constraint doesn't apply, and signs every request with your `api_secret` directly. The one flow that needs to reach into a browser — face/liveness capture — never gets your secret at all: your backend calls `$idclearly->verifications->facial->issueSdkToken($sessionUlid)` here, and hands the resulting `sdk_token` (not your secret) to the frontend SDK. That token is session-bound, scoped to exactly three routes, expires in 10 minutes, and is revoked the moment the check completes — so a leaked token is worth very little, where a leaked `api_secret` would not be.

## What's covered

- `quickVerify->verify()` — one call, one answer: NIN, BVN, driver's licence, voter's card, passport, CAC, credit bureau, FICO score, bank account resolution, NUBAN status, phone lookup, phone fraud/risk, email verification, reverse geocode, AML/watchlist screening.
- `subjects` — create/list/get/update, list a subject's sessions.
- `verifications` — start a session; `->nin`, `->bvn`, `->documents`, `->facial`, `->address` sub-resources for each step; `->results()` for the combined outcome.
- `faceCollections` — 1:N biometric login: create a collection, enroll, authenticate, search.
- `faceDocumentCompare` — stateless one-shot face-to-ID-photo compare.
- `bankStatements` — upload a PDF statement, get inflow/expense/fund-management analysis back.
- `phone` — OTP-based phone verification (distinct from `quickVerify`'s `phone_lookup`/`phone_fraud`, which answer "who/how risky" without sending anything).
- `banks` — the reference bank name/code list `bank_code` params need.
- `wallet` — balance and transaction history.
- `hosted->fetchResult()` — call from your redirect callback handler to fetch the full record behind a [Hosted Verification](https://idclearly.com/docs/hosted-verification) result.
- `IDclearly\Core\Signing::verifyWebhookSignature()` / `::verifyHostedCallbackSignature()` — static helpers (no client instance needed) to verify a `verification.completed` webhook or a hosted-verification redirect's `sig` before trusting either.

```php
use IDclearly\Core\Signing;

$rawBody = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_SIGNATURE'] ?? '';

if (!Signing::verifyWebhookSignature($rawBody, $signature, getenv('IDCLEARLY_WEBHOOK_SECRET'))) {
    http_response_code(401);
    exit;
}
// handle the event
```

Full endpoint-by-endpoint reference: [idclearly.com/docs/api-reference](https://idclearly.com/docs/api-reference). Machine-readable spec: [idclearly.com/openapi.yaml](https://idclearly.com/openapi.yaml).

## Versioning

This package is `0.x` — semver is relaxed before `1.0.0`: a minor release may still adjust a method's shape as real integrations exercise it. Each release is recorded in [CHANGELOG.md](./CHANGELOG.md).

## Testing

The signing algorithm and the HTTP client's auth/retry logic are both fully unit-tested (PHPUnit) with a fake `Transport` implementation standing in for cURL — no real network call is made in this package's own test suite, and no live integration test against the real API was run while building it (no sandbox credentials were on hand). If you hit a discrepancy between what this package sends and what [idclearly.com/docs/authentication](https://idclearly.com/docs/authentication) documents, please open an issue — that's a bug in this SDK, not a judgment call.
