<?php

namespace IDclearly\Core;

/**
 * The exact algorithm documented at https://idclearly.com/docs/authentication
 * — static pure functions so it's independently unit-testable against the
 * docs' own worked example, with no network involved.
 */
final class Signing
{
    public static function sha256Hex(string $input): string
    {
        return hash('sha256', $input);
    }

    public static function buildSigningString(string $clientKey, string $timestamp, string $method, string $path, string $bodyHash): string
    {
        return implode('|', [$clientKey, $timestamp, strtoupper($method), $path, $bodyHash]);
    }

    public static function hmacSha256Hex(string $signingString, string $secret): string
    {
        return hash_hmac('sha256', $signingString, $secret);
    }

    /** @return array{"X-Client-Key": string, "X-Timestamp": string, "X-Signature": string} */
    public static function signRequest(string $clientKey, string $apiSecret, string $method, string $path, string $body, ?int $timestamp = null): array
    {
        $ts = (string) ($timestamp ?? time());
        $bodyHash = self::sha256Hex($body);
        $signingString = self::buildSigningString($clientKey, $ts, $method, $path, $bodyHash);

        return [
            'X-Client-Key' => $clientKey,
            'X-Timestamp' => $ts,
            'X-Signature' => self::hmacSha256Hex($signingString, $apiSecret),
        ];
    }

    /**
     * Verifies a `verification.completed` webhook's X-Signature header
     * (`sha256=` + HMAC-SHA256 of the raw body, keyed with webhook_secret —
     * a different secret from api_secret, no timestamp/path folded in,
     * unlike request signing). See https://idclearly.com/docs/webhooks.
     */
    public static function verifyWebhookSignature(string $rawBody, string $signatureHeader, string $webhookSecret): bool
    {
        $expected = 'sha256=' . self::hmacSha256Hex($rawBody, $webhookSecret);

        return hash_equals($expected, $signatureHeader);
    }

    /**
     * Verifies a hosted-verification redirect callback's `sig` query
     * parameter (HMAC-SHA256 of
     * `client_key|session_id|reference|outcome|verified_at`, keyed with
     * api_secret). See https://idclearly.com/docs/hosted-verification.
     */
    public static function verifyHostedCallbackSignature(
        string $clientKey,
        string $sessionId,
        string $reference,
        string $outcome,
        string $verifiedAt,
        string $sig,
        string $apiSecret,
    ): bool {
        $signingString = implode('|', [$clientKey, $sessionId, $reference, $outcome, $verifiedAt]);
        $expected = self::hmacSha256Hex($signingString, $apiSecret);

        return hash_equals($expected, $sig);
    }
}
