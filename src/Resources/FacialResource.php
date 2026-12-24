<?php

namespace IDclearly\Resources;

use IDclearly\Core\HttpClient;

final class FacialResource
{
    public function __construct(private readonly HttpClient $http) {}

    /**
     * Mints a scoped sdk_token for the browser/Flutter face verification SDK
     * (@idclearly/face-sdk / idclearly_face_capture) — hand it to your
     * frontend, never your real api_secret. See
     * https://idclearly.com/docs/face-sdk.
     *
     * @param array<string>|null $livenessActions
     * @return array<string, mixed>
     */
    public function issueSdkToken(string $sessionUlid, ?array $livenessActions = null): array
    {
        return $this->http->request('POST', "/verifications/{$sessionUlid}/facial/sdk-token", array_filter([
            'liveness_actions' => $livenessActions,
        ], static fn ($v) => $v !== null));
    }

    /** @return array<string, mixed> */
    public function getUploadUrl(string $sessionUlid): array
    {
        return $this->http->request('POST', "/verifications/{$sessionUlid}/facial/upload-url", [
            'media_type' => 'selfie',
            'mime_type' => 'image/jpeg',
        ]);
    }

    /** @param array<string, mixed> $params keys: selfie_upload_id, liveness_actions, file_size_bytes, content_hash. @return array<string, mixed> */
    public function confirm(string $sessionUlid, array $params): array
    {
        return $this->http->request('POST', "/verifications/{$sessionUlid}/facial", $params);
    }

    /** @return array<string, mixed> */
    public function status(string $sessionUlid): array
    {
        return $this->http->request('GET', "/verifications/{$sessionUlid}/facial/status");
    }
}
