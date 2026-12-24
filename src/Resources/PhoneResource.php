<?php

namespace IDclearly\Resources;

use IDclearly\Core\HttpClient;

final class PhoneResource
{
    public function __construct(private readonly HttpClient $http) {}

    /** Proves someone controls a phone number — distinct from QuickVerify's phone_lookup/phone_fraud checks, which look up identity/risk without sending anything. @return array<string, mixed> */
    public function sendOtp(string $phone): array
    {
        return $this->http->request('POST', '/phone/verify', ['phone' => $phone]);
    }

    /** @return array<string, mixed> */
    public function confirmOtp(string $reference, string $code): array
    {
        return $this->http->request('POST', '/phone/verify/confirm', ['reference' => $reference, 'code' => $code]);
    }

    /** @return array<string, mixed> */
    public function status(string $reference): array
    {
        return $this->http->request('GET', "/phone/verify/status/{$reference}");
    }
}
