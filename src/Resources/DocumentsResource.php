<?php

namespace IDclearly\Resources;

use IDclearly\Core\HttpClient;

final class DocumentsResource
{
    public function __construct(private readonly HttpClient $http) {}

    /** @return array<string, mixed> */
    public function getUploadUrl(string $sessionUlid): array
    {
        return $this->http->request('POST', "/verifications/{$sessionUlid}/documents/upload-url");
    }

    /** @param array<string, mixed> $params keys: media_upload_id, document_type, file_size_bytes, content_hash. @return array<string, mixed> */
    public function confirm(string $sessionUlid, array $params): array
    {
        return $this->http->request('POST', "/verifications/{$sessionUlid}/documents", $params);
    }

    /** @return array<string, mixed> */
    public function status(string $sessionUlid, string $docUlid): array
    {
        return $this->http->request('GET', "/verifications/{$sessionUlid}/documents/{$docUlid}/status");
    }
}
