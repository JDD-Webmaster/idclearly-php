<?php

namespace IDclearly\Resources;

use IDclearly\Core\HttpClient;

final class QuickVerifyResource
{
    public function __construct(private readonly HttpClient $http) {}

    /**
     * One call, one answer — no record-keeping beyond this call. For a
     * persistent subject/session (document upload, facial liveness,
     * physical address verification), use the `verifications` resource
     * instead.
     *
     * $params keys mirror the wire format exactly — see
     * https://idclearly.com/docs/api-reference#quick-verify. Required:
     * `checks` (array). Depending on which checks you request:
     * `nin`, `bvn` (also used for credit_bureau/fico_score),
     * `bvn_selfie_image`, `license_number`, `voter_id`, `passport_image`
     * (base64 photo of the passport's photo page — Dojah Document
     * Analysis OCRs and authenticity-checks it directly, not a
     * number+DOB+surname lookup), `rc_number`, `company_type` (the
     * registered entity type — `BUSINESS_NAME`, `COMPANY`,
     * `INCORPORATED_TRUSTEES`, `LIMITED_PARTNERSHIP`,
     * `LIMITED_LIABILITY_PARTNERSHIP` — not a free-text company name),
     * `account_number`, `bank_code`, `phone`, `email`, `lat`, `long`,
     * `aml_names`, `aml_schema`, `aml_date_of_birth`, `aml_nationality`,
     * `aml_id_number`, `first_name`, `last_name`, `date_of_birth`
     * (optional for every check, passport included — improves match
     * confidence but never required), `gender`, `reference`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function verify(array $params): array
    {
        return $this->http->request('POST', '/verify', $params);
    }
}
