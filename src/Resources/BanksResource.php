<?php

namespace IDclearly\Resources;

use IDclearly\Core\HttpClient;

final class BanksResource
{
    public function __construct(private readonly HttpClient $http) {}

    /** Not a billed check — populates the bank_code field used by bank_account/nuban_status checks. @return array<int, mixed> */
    public function list(): array
    {
        return $this->http->request('GET', '/banks');
    }
}
