<?php

namespace IDclearly\Tests;

use IDclearly\Core\Transport;
use IDclearly\Core\TransportResponse;

/** A scripted stand-in for CurlTransport, so HttpClient tests never touch the network. */
final class FakeTransport implements Transport
{
    /** @var list<TransportResponse> */
    private array $queue = [];

    /** @var list<array{method: string, url: string, headers: array<string, string>, body: string}> */
    public array $calls = [];

    public function queue(TransportResponse $response): void
    {
        $this->queue[] = $response;
    }

    public function send(string $method, string $url, array $headers, string $body): TransportResponse
    {
        $this->calls[] = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => $body];

        if ($this->queue === []) {
            throw new \RuntimeException('FakeTransport: no more responses queued for call #' . count($this->calls));
        }

        return array_shift($this->queue);
    }
}
