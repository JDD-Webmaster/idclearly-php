<?php

namespace IDclearly\Tests;

use IDclearly\Core\Signing;
use PHPUnit\Framework\TestCase;

final class WebhookSignatureTest extends TestCase
{
    public function testAcceptsACorrectlySignedBody(): void
    {
        $body = json_encode(['event' => 'verification.completed', 'session_id' => '01J...']);
        $secret = 'whsec_test';
        $sig = 'sha256=' . Signing::hmacSha256Hex($body, $secret);
        $this->assertTrue(Signing::verifyWebhookSignature($body, $sig, $secret));
    }

    public function testRejectsATamperedBody(): void
    {
        $body = json_encode(['event' => 'verification.completed']);
        $secret = 'whsec_test';
        $sig = 'sha256=' . Signing::hmacSha256Hex($body, $secret);
        $this->assertFalse(Signing::verifyWebhookSignature($body . 'tampered', $sig, $secret));
    }

    public function testRejectsTheWrongSecret(): void
    {
        $body = json_encode(['event' => 'verification.completed']);
        $sig = 'sha256=' . Signing::hmacSha256Hex($body, 'whsec_wrong');
        $this->assertFalse(Signing::verifyWebhookSignature($body, $sig, 'whsec_real'));
    }
}
