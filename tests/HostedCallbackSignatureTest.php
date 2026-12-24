<?php

namespace IDclearly\Tests;

use IDclearly\Core\Signing;
use PHPUnit\Framework\TestCase;

final class HostedCallbackSignatureTest extends TestCase
{
    public function testAcceptsACorrectlySignedCallback(): void
    {
        $clientKey = 'ck_live_test';
        $sessionId = '01J...';
        $reference = 'order-42';
        $outcome = 'approved';
        $verifiedAt = '2026-01-01T12:00:00Z';
        $apiSecret = 'sk_test';

        $signingString = implode('|', [$clientKey, $sessionId, $reference, $outcome, $verifiedAt]);
        $sig = Signing::hmacSha256Hex($signingString, $apiSecret);

        $this->assertTrue(Signing::verifyHostedCallbackSignature($clientKey, $sessionId, $reference, $outcome, $verifiedAt, $sig, $apiSecret));
    }

    public function testRejectsAForgedOutcome(): void
    {
        $clientKey = 'ck_live_test';
        $sessionId = '01J...';
        $reference = 'order-42';
        $verifiedAt = '2026-01-01T12:00:00Z';
        $apiSecret = 'sk_test';

        // sig computed for outcome=rejected; verifying against approved must fail.
        $signingString = implode('|', [$clientKey, $sessionId, $reference, 'rejected', $verifiedAt]);
        $sig = Signing::hmacSha256Hex($signingString, $apiSecret);

        $this->assertFalse(Signing::verifyHostedCallbackSignature($clientKey, $sessionId, $reference, 'approved', $verifiedAt, $sig, $apiSecret));
    }
}
