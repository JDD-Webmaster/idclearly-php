<?php

namespace IDclearly\Resources;

use IDclearly\Core\HttpClient;

final class SubjectsResource
{
    public function __construct(private readonly HttpClient $http) {}

    /**
     * $params: `first_name`, `last_name` required; optional `external_ref`,
     * `middle_name`, `email`, `phone`, `date_of_birth`, `gender`,
     * `state_of_origin` (one of the 37 Nigerian states + FCT), `lga_of_origin`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->http->request('POST', '/subjects', $params);
    }

    /** @param array<string, mixed> $query @return array<string, mixed> */
    public function list(array $query = []): array
    {
        return $this->http->request('GET', '/subjects', null, $query);
    }

    /** @return array<string, mixed> */
    public function get(string $ulid): array
    {
        return $this->http->request('GET', "/subjects/{$ulid}");
    }

    /**
     * $params: any of `first_name`, `last_name`, `middle_name`, `email`,
     * `phone`, `date_of_birth`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $ulid, array $params): array
    {
        return $this->http->request('PATCH', "/subjects/{$ulid}", $params);
    }

    /** @return array<string, mixed> */
    public function sessions(string $ulid): array
    {
        return $this->http->request('GET', "/subjects/{$ulid}/sessions");
    }
}
