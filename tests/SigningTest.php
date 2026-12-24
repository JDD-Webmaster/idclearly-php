<?php

namespace IDclearly\Tests;

use IDclearly\Core\Signing;
use PHPUnit\Framework\TestCase;

final class SigningTest extends TestCase
{
    /**
     * The reference algorithm from
     * https://idclearly.com/docs/authentication's PHP worked example,
     * reproduced independently here (not calling into Signing::) so this
     * test can catch Signing:: drifting from the documented algorithm, not
     * just from itself.
     *
     * @return array{timestamp: string, signature: string}
     */
    private function docsReferenceSignRequest(string $clientKey, string $apiSecret, string $method, string $path, string $body, int $timestamp): array
    {
        $bodyHash = hash('sha256', $body);
        $signing = implode('|', [$clientKey, (string) $timestamp, strtoupper($method), $path, $bodyHash]);
        $signature = hash_hmac('sha256', $signing, $apiSecret);

        return ['timestamp' => (string) $timestamp, 'signature' => $signature];
    }

    public function testMatchesDocsReferenceAlgorithmByteForByte(): void
    {
        $clientKey = 'ck_live_test123';
        $apiSecret = 'sk_test_super_secret';
        $method = 'POST';
        $path = '/api/v1/verifications/01J8X9ABCDEF/nin';
        $body = json_encode(['nin' => '12345678901']);
        $timestamp = 1735689600;

        $expected = $this->docsReferenceSignRequest($clientKey, $apiSecret, $method, $path, $body, $timestamp);
        $actual = Signing::signRequest($clientKey, $apiSecret, $method, $path, $body, $timestamp);

        $this->assertSame($expected['signature'], $actual['X-Signature']);
        $this->assertSame($expected['timestamp'], $actual['X-Timestamp']);
        $this->assertSame($clientKey, $actual['X-Client-Key']);
    }

    public function testHashesAnEmptyBodyAsTheWellKnownSha256EmptyStringHash(): void
    {
        $this->assertSame(
            'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855',
            Signing::sha256Hex(''),
        );
    }

    public function testUppercasesTheMethod(): void
    {
        $lower = Signing::signRequest('a', 'b', 'get', '/x', '', 1);
        $upper = Signing::signRequest('a', 'b', 'GET', '/x', '', 1);
        $this->assertSame($upper['X-Signature'], $lower['X-Signature']);
    }

    public function testDifferentBodiesProduceDifferentSignatures(): void
    {
        $a = Signing::signRequest('a', 'b', 'POST', '/x', '{"nin":"1"}', 1);
        $b = Signing::signRequest('a', 'b', 'POST', '/x', '{"nin":"2"}', 1);
        $this->assertNotSame($a['X-Signature'], $b['X-Signature']);
    }
}
