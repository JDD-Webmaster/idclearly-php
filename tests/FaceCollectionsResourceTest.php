<?php

namespace IDclearly\Tests;

use IDclearly\IDclearlyClient;
use PHPUnit\Framework\TestCase;

/**
 * Resource-level tests: confirm each method sends the *exact* field names
 * the public docs promise (idclearly.com/docs/api-reference), not just that
 * the core HttpClient signs/retries correctly. This is the class of bug the
 * core-only test suite originally missed entirely: face-collections'
 * enroll/authenticate/search shipped with subject_id/image_base64 renamed
 * to user_id/selfie_image, silently wrong, until a manual cross-check
 * against the docs caught it after the fact.
 */
final class FaceCollectionsResourceTest extends TestCase
{
    private function clientWithToken(FakeTransport $transport): IDclearlyClient
    {
        $transport->queue(new \IDclearly\Core\TransportResponse(200, json_encode([
            'success' => true,
            'data' => ['access_token' => 'tok', 'expires_in' => 3600],
        ])));

        return new IDclearlyClient('ck', 'sk', transport: $transport);
    }

    public function testEnrollSendsSubjectIdAndImageBase64NotUserIdSelfieImage(): void
    {
        $transport = new FakeTransport();
        $client = $this->clientWithToken($transport);
        $transport->queue(new \IDclearly\Core\TransportResponse(200, json_encode(['success' => true, 'data' => ['enrolled' => true]])));

        $client->faceCollections->enroll('col_1', 'sub_1', 'BASE64');

        $body = json_decode($transport->calls[1]['body'], true);
        $this->assertSame(['subject_id' => 'sub_1', 'image_base64' => 'BASE64'], $body);
    }

    public function testAuthenticateSendsSubjectIdAndImageBase64(): void
    {
        $transport = new FakeTransport();
        $client = $this->clientWithToken($transport);
        $transport->queue(new \IDclearly\Core\TransportResponse(200, json_encode(['success' => true, 'data' => ['match' => true]])));

        $client->faceCollections->authenticate('col_1', 'sub_1', 'BASE64');

        $body = json_decode($transport->calls[1]['body'], true);
        $this->assertSame(['subject_id' => 'sub_1', 'image_base64' => 'BASE64'], $body);
    }

    public function testSearchSendsImageBase64AndOptionalThreshold(): void
    {
        $transport = new FakeTransport();
        $client = $this->clientWithToken($transport);
        $transport->queue(new \IDclearly\Core\TransportResponse(200, json_encode(['success' => true, 'data' => ['match' => true]])));

        $client->faceCollections->search('col_1', 'BASE64', 0.8);

        $body = json_decode($transport->calls[1]['body'], true);
        $this->assertSame(['image_base64' => 'BASE64', 'threshold' => 0.8], $body);
    }

    public function testRemoveFaceCallsDeleteOnTheDocumentedFacesPath(): void
    {
        $transport = new FakeTransport();
        $client = $this->clientWithToken($transport);
        $transport->queue(new \IDclearly\Core\TransportResponse(200, json_encode(['success' => true, 'data' => ['removed' => true]])));

        $client->faceCollections->removeFace('col_1', 'enr_1');

        $this->assertSame('https://api.idclearly.com/api/v1/face-collections/col_1/faces/enr_1', $transport->calls[1]['url']);
        $this->assertSame('DELETE', $transport->calls[1]['method']);
    }
}
