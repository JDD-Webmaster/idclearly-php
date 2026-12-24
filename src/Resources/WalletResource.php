<?php

namespace IDclearly\Resources;

use IDclearly\Core\HttpClient;

final class WalletResource
{
    public function __construct(private readonly HttpClient $http) {}

    /** @return array<string, mixed> */
    public function get(): array
    {
        return $this->http->request('GET', '/wallet');
    }

    /** @return array<string, mixed> */
    public function transactions(): array
    {
        return $this->http->request('GET', '/wallet/transactions');
    }
}
