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
     * `bvn_selfie_image`, `license_number`, `voter_id`, `passport_number`,
     * `rc_number`, `company_name`, `account_number`, `bank_code`, `phone`,
     * `email`, `lat`, `long`, `aml_names`, `aml_schema`,
     * `aml_date_of_birth`, `aml_nationality`, `aml_id_number`,
     * `first_name`, `last_name`, `date_of_birth`, `gender`, `reference`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function verify(array $params): array
    {
        return $this->http->request('POST', '/verify', $params);
    }
}
