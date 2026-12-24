<?php

namespace IDclearly\Tests;

use IDclearly\Core\HttpClient;
use IDclearly\Core\IDclearlyException;
use IDclearly\Core\TransportResponse;
use PHPUnit\Framework\TestCase;

final class HttpClientTest extends TestCase
{
    private function json(array $body, int $status = 200): TransportResponse
    {
        return new TransportResponse($status, json_encode($body));
    }

    public function testFetchesATokenOnceAndReusesItAcrossRequests(): void
    {
        $transport = new FakeTransport();
        $transport->queue($this->json(['success' => true, 'data' => ['access_token' => 'tok_1', 'expires_in' => 3600]]));
        $transport->queue($this->json(['success' => true, 'data' => ['ok' => true]]));
        $transport->queue($this->json(['success' => true, 'data' => ['ok' => true]]));

        $client = new HttpClient('ck_test', 'sk_test', transport: $transport);
        $client->request('GET', '/wallet');
        $client->request('GET', '/wallet');

        $this->assertCount(3, $transport->calls); // 1 token fetch + 2 real requests, not 4
        $this->assertStringContainsString('/auth/token', $transport->calls[0]['url']);
        $this->assertSame('Bearer tok_1', $transport->calls[2]['headers']['Authorization']);
    }

    public function testSignsTheAuthTokenCallItselfWithNoAuthorizationHeader(): void
    {
        $transport = new FakeTransport();
        $transport->queue($this->json(['success' => true, 'data' => ['access_token' => 'tok_1', 'expires_in' => 3600]]));
        $transport->queue($this->json(['success' => true, 'data' => ['ok' => true]]));

        $client = new HttpClient('ck_test', 'sk_test', transport: $transport);
        $client->request('GET', '/wallet'); // triggers the token fetch as a side effect

        $tokenCall = $transport->calls[0];
        $this->assertSame('https://api.idclearly.com/api/v1/auth/token', $tokenCall['url']);
        $this->assertSame('ck_test', $tokenCall['headers']['X-Client-Key']);
        $this->assertNotEmpty($tokenCall['headers']['X-Signature']);
        $this->assertArrayNotHasKey('Authorization', $tokenCall['headers']);
    }

    public function testSignsTheRealPathIncludingApiV1NotTheFullUrlAndNotTheQueryString(): void
    {
        $transport = new FakeTransport();
        $transport->queue($this->json(['success' => true, 'data' => ['access_token' => 'tok_1', 'expires_in' => 3600]]));
        $transport->queue($this->json(['success' => true, 'data' => []]));

        $client = new HttpClient('ck_test', 'sk_test', transport: $transport);
        $client->request('GET', '/subjects', query: ['q' => 'ada']);

        $this->assertSame('https://api.idclearly.com/api/v1/subjects?q=ada', $transport->calls[1]['url']);
        $this->assertSame('ck_test', $transport->calls[1]['headers']['X-Client-Key']);
        $this->assertNotEmpty($transport->calls[1]['headers']['X-Timestamp']);
        $this->assertNotEmpty($transport->calls[1]['headers']['X-Signature']);
    }

    public function testRefreshesTheTokenOnceAndRetriesOnA401(): void
    {
        $transport = new FakeTransport();
        $transport->queue($this->json(['success' => true, 'data' => ['access_token' => 'tok_stale', 'expires_in' => 3600]]));
        $transport->queue($this->json(['success' => false, 'error' => ['code' => 'TOKEN_INVALID', 'message' => 'bad token']], 401));
        $transport->queue($this->json(['success' => true, 'data' => ['access_token' => 'tok_fresh', 'expires_in' => 3600]]));
        $transport->queue($this->json(['success' => true, 'data' => ['ok' => true]]));

        $client = new HttpClient('ck_test', 'sk_test', transport: $transport);
        $result = $client->request('GET', '/wallet');

        $this->assertSame(['ok' => true], $result);
        $this->assertCount(4, $transport->calls);
        $this->assertSame('Bearer tok_fresh', $transport->calls[3]['headers']['Authorization']);
    }

    public function testThrowsIDclearlyExceptionWithTheServersCodeAndMessageOnANon2xxResponse(): void
    {
        $transport = new FakeTransport();
        $transport->queue($this->json(['success' => true, 'data' => ['access_token' => 'tok_1', 'expires_in' => 3600]]));
        $transport->queue($this->json(['success' => false, 'error' => ['code' => 'INSUFFICIENT_BALANCE', 'message' => 'top up']], 402));

        $client = new HttpClient('ck_test', 'sk_test', transport: $transport);

        try {
            $client->request('POST', '/verify', ['checks' => ['nin']]);
            $this->fail('Expected an IDclearlyException to be thrown.');
        } catch (IDclearlyException $e) {
            $this->assertSame('INSUFFICIENT_BALANCE', $e->errorCode);
            $this->assertSame('top up', $e->getMessage());
            $this->assertSame(402, $e->status);
        }
    }

    public function testFallsBackToATopLevelMessageWhenTheresNoErrorObject(): void
    {
        // The phone-verification endpoints' response shape:
        // {status: "error", message, data} — no `success`/`error` keys.
        $transport = new FakeTransport();
        $transport->queue($this->json(['success' => true, 'data' => ['access_token' => 'tok_1', 'expires_in' => 3600]]));
        $transport->queue($this->json(['status' => 'error', 'message' => 'Invalid or expired OTP.'], 422));

        $client = new HttpClient('ck_test', 'sk_test', transport: $transport);

        try {
            $client->request('POST', '/phone/verify/confirm', ['reference' => 'r', 'otp' => '0']);
            $this->fail('Expected an IDclearlyException to be thrown.');
        } catch (IDclearlyException $e) {
            $this->assertSame('Invalid or expired OTP.', $e->getMessage());
            $this->assertSame(422, $e->status);
        }
    }

    public function testRejectsConstructionWithoutBothClientKeyAndApiSecret(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new HttpClient('', 'sk');
    }
}
