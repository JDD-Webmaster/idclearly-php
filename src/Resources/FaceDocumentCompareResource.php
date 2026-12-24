<?php

namespace IDclearly\Resources;

use IDclearly\Core\HttpClient;

final class FaceDocumentCompareResource
{
    public function __construct(private readonly HttpClient $http) {}

    /**
     * Stateless one-shot face-to-ID-photo compare — no enrolled/persisted
     * face on Dojah's side (unlike FaceCollections).
     *
     * @return array<string, mixed>
     */
    public function compare(string $photoidImage, string $selfieImage, ?string $firstName = null, ?string $lastName = null): array
    {
        return $this->http->request('POST', '/face-document-compare', array_filter([
            'photoid_image' => $photoidImage,
            'selfie_image' => $selfieImage,
            'first_name' => $firstName,
            'last_name' => $lastName,
        ], static fn ($v) => $v !== null));
    }
}
