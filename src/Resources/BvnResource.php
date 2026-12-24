<?php

namespace IDclearly\Resources;

use IDclearly\Core\HttpClient;

final class BvnResource
{
    public function __construct(private readonly HttpClient $http) {}

    /** @return array<string, mixed> */
    public function submit(string $sessionUlid, string $bvn): array
    {
        return $this->http->request('POST', "/verifications/{$sessionUlid}/bvn", ['bvn' => $bvn]);
    }

    /** @return array<string, mixed> */
    public function status(string $sessionUlid): array
    {
        return $this->http->request('GET', "/verifications/{$sessionUlid}/bvn/status");
    }
}
