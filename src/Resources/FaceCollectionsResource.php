<?php

namespace IDclearly\Resources;

use IDclearly\Core\HttpClient;

final class FaceCollectionsResource
{
    public function __construct(private readonly HttpClient $http) {}

    /** @return array<string, mixed> */
    public function create(string $name): array
    {
        return $this->http->request('POST', '/face-collections', ['name' => $name]);
    }

    /** @return array<int, mixed> */
    public function list(): array
    {
        return $this->http->request('GET', '/face-collections');
    }

    /** @return array<string, mixed> */
    public function get(string $collectionId): array
    {
        return $this->http->request('GET', "/face-collections/{$collectionId}");
    }

    /** @return array<string, mixed> */
    public function delete(string $collectionId): array
    {
        return $this->http->request('DELETE', "/face-collections/{$collectionId}");
    }

    /** @return array<int, mixed> */
    public function faces(string $collectionId): array
    {
        return $this->http->request('GET', "/face-collections/{$collectionId}/faces");
    }

    /** Enrolls a new face into the collection. @return array<string, mixed> */
    public function enroll(string $collectionId, string $userId, string $selfieImage): array
    {
        return $this->http->request('POST', "/face-collections/{$collectionId}/enroll", [
            'user_id' => $userId,
            'selfie_image' => $selfieImage,
        ]);
    }

    /** 1:1 — does this selfie match the named enrolled user? @return array<string, mixed> */
    public function authenticate(string $collectionId, string $userId, string $selfieImage): array
    {
        return $this->http->request('POST', "/face-collections/{$collectionId}/authenticate", [
            'user_id' => $userId,
            'selfie_image' => $selfieImage,
        ]);
    }

    /** 1:N — which enrolled user (if any) does this selfie match? @return array<string, mixed> */
    public function search(string $collectionId, string $selfieImage): array
    {
        return $this->http->request('POST', "/face-collections/{$collectionId}/search", [
            'selfie_image' => $selfieImage,
        ]);
    }
}
