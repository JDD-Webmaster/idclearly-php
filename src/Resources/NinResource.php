<?php

namespace IDclearly\Resources;

use IDclearly\Core\HttpClient;

final class NinResource
{
    public function __construct(private readonly HttpClient $http) {}

    /** @return array<string, mixed> */
    public function submit(string $sessionUlid, string $nin): array
    {
        return $this->http->request('POST', "/verifications/{$sessionUlid}/nin", ['nin' => $nin]);
    }

    /** @return array<string, mixed> */
    public function status(string $sessionUlid): array
    {
        return $this->http->request('GET', "/verifications/{$sessionUlid}/nin/status");
    }
}
