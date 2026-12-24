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

    /** Removes one enrolled face from the collection — the enrollmentUlid comes from faces(). @return array<string, mixed> */
    public function removeFace(string $collectionId, string $enrollmentUlid): array
    {
        return $this->http->request('DELETE', "/face-collections/{$collectionId}/faces/{$enrollmentUlid}");
    }

    /**
     * Enrolls a new face into the collection — one clear, front-facing
     * photo, no liveness challenge here, since this is a deliberate setup
     * action (often done once, sometimes by your own staff), not the
     * "prove a live person is here right now" moment.
     *
     * @return array<string, mixed>
     */
    public function enroll(string $collectionId, string $subjectId, string $imageBase64): array
    {
        return $this->http->request('POST', "/face-collections/{$collectionId}/enroll", [
            'subject_id' => $subjectId,
            'image_base64' => $imageBase64,
        ]);
    }

    /**
     * 1:1 — confirms the selfie matches one specific, claimed subject. Runs
     * a passive liveness/anti-spoofing pass first server-side; a non-live
     * selfie never reaches the match step, so it isn't billed as a match
     * attempt.
     *
     * @return array<string, mixed>
     */
    public function authenticate(string $collectionId, string $subjectId, string $imageBase64): array
    {
        return $this->http->request('POST', "/face-collections/{$collectionId}/authenticate", [
            'subject_id' => $subjectId,
            'image_base64' => $imageBase64,
        ]);
    }

    /** 1:N — finds whoever the selfie matches across everyone in the collection. $threshold is optional (e.g. 0.8). @return array<string, mixed> */
    public function search(string $collectionId, string $imageBase64, ?float $threshold = null): array
    {
        return $this->http->request('POST', "/face-collections/{$collectionId}/search", array_filter([
            'image_base64' => $imageBase64,
            'threshold' => $threshold,
        ], static fn ($v) => $v !== null));
    }
}
