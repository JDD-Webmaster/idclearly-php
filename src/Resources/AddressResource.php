<?php

namespace IDclearly\Resources;

use IDclearly\Core\HttpClient;

final class AddressResource
{
    public function __construct(private readonly HttpClient $http) {}

    /**
     * Unlike every other check, this sends a real person to a real address
     * — the result can take hours, not seconds. Billed on acceptance (the
     * agent is dispatched either way), not on the eventual result.
     *
     * $params: `mobile`, `street`, `lga`, `state` required. For an
     * individual: `first_name`, `last_name`. For a business, add
     * `is_business: true` plus `business_name`, `business_mobile`, `city`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function submit(string $sessionUlid, array $params): array
    {
        return $this->http->request('POST', "/verifications/{$sessionUlid}/address", $params);
    }

    /** `status` is "processing" until the agent visit completes — typically several hours. @return array<string, mixed> */
    public function status(string $sessionUlid): array
    {
        return $this->http->request('GET', "/verifications/{$sessionUlid}/address/status");
    }
}
