<?php

namespace IDclearly\Resources;

use IDclearly\Core\HttpClient;

final class VerificationsResource
{
    public readonly NinResource $nin;
    public readonly BvnResource $bvn;
    public readonly DocumentsResource $documents;
    public readonly FacialResource $facial;
    public readonly AddressResource $address;

    public function __construct(private readonly HttpClient $http)
    {
        $this->nin = new NinResource($http);
        $this->bvn = new BvnResource($http);
        $this->documents = new DocumentsResource($http);
        $this->facial = new FacialResource($http);
        $this->address = new AddressResource($http);
    }

    /**
     * Use this for document upload, facial liveness, physical address
     * verification, or any persistent record spanning several checks.
     *
     * $params: `required_checks` (array of "nin"|"document"|"facial"|"bvn"|"address")
     * required. One of `subject_id` or `subject` (array: first_name,
     * last_name required; external_ref, date_of_birth, phone, email
     * optional) required. `document_type` required if required_checks
     * includes "document". Optional: `metadata`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->http->request('POST', '/verifications', $params);
    }

    /** @return array<string, mixed> */
    public function list(): array
    {
        return $this->http->request('GET', '/verifications');
    }

    /** @return array<string, mixed> */
    public function get(string $ulid): array
    {
        return $this->http->request('GET', "/verifications/{$ulid}");
    }

    /** Cancel a session that hasn't completed yet. @return array<string, mixed> */
    public function cancel(string $ulid): array
    {
        return $this->http->request('DELETE', "/verifications/{$ulid}");
    }

    /** The combined outcome once every requested check has finished. @return array<string, mixed> */
    public function results(string $ulid): array
    {
        return $this->http->request('GET', "/verifications/{$ulid}/results");
    }
}
