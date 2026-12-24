<?php

namespace IDclearly\Resources;

use IDclearly\Core\HttpClient;
use IDclearly\Core\Signing;

final class HostedResource
{
    public function __construct(
        private readonly HttpClient $http,
        private readonly string $clientKey,
        private readonly string $apiSecret,
    ) {}

    /**
     * Called server-to-server from your redirect_url callback handler. This
     * endpoint carries its own body-level signature (HMAC over
     * client_key|session_id) separate from — and simpler than — the
     * per-request HMAC headers used everywhere else, specifically so a
     * callback handler can verify a result without needing a bearer token
     * on hand. This method still sends it through the same client, so both
     * the documented sig field and the standard headers are present
     * either way.
     *
     * @return array<string, mixed>
     */
    public function fetchResult(string $sessionId): array
    {
        $sig = Signing::hmacSha256Hex("{$this->clientKey}|{$sessionId}", $this->apiSecret);

        return $this->http->request('POST', '/hosted/result', [
            'client_key' => $this->clientKey,
            'session_id' => $sessionId,
            'sig' => $sig,
        ]);
    }
}
