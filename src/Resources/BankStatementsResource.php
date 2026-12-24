<?php

namespace IDclearly\Resources;

use IDclearly\Core\HttpClient;
use IDclearly\Core\Multipart;

final class BankStatementsResource
{
    public function __construct(private readonly HttpClient $http) {}

    /**
     * Standalone utility, not tied to a session/subject. May return with
     * status "processing" if Dojah's analysis isn't ready immediately —
     * poll get() for the eventual result either way. Billed on upload, not
     * on the eventual analysis.
     *
     * @return array<string, mixed>
     */
    public function analyze(string $bankCode, string $fileContents, string $filename = 'statement.pdf', ?string $reference = null): array
    {
        $fields = ['bank_code' => $bankCode];
        if ($reference !== null) {
            $fields['reference'] = $reference;
        }

        $built = Multipart::build($fields, 'statement', $filename, 'application/pdf', $fileContents);

        return $this->http->requestMultipart('POST', '/financial/bank-statement-analysis', $built['body'], $built['contentType']);
    }

    /** @return array<string, mixed> */
    public function get(string $ulid): array
    {
        return $this->http->request('GET', "/financial/bank-statement-analysis/{$ulid}");
    }
}
