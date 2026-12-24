<?php

namespace IDclearly;

use IDclearly\Core\HttpClient;
use IDclearly\Core\Transport;
use IDclearly\Resources\BankStatementsResource;
use IDclearly\Resources\BanksResource;
use IDclearly\Resources\FaceCollectionsResource;
use IDclearly\Resources\FaceDocumentCompareResource;
use IDclearly\Resources\HostedResource;
use IDclearly\Resources\PhoneResource;
use IDclearly\Resources\QuickVerifyResource;
use IDclearly\Resources\SubjectsResource;
use IDclearly\Resources\VerificationsResource;
use IDclearly\Resources\WalletResource;

/**
 * Server-side client for the IDclearly API. Holds your real api_secret —
 * never construct this in a browser-reachable context (e.g. a client-side
 * rendered page); for browser/mobile face capture use `@idclearly/face-sdk`
 * / `idclearly_face_capture` instead, minting a scoped sdk_token from this
 * client's `verifications->facial->issueSdkToken()`.
 *
 * ```php
 * $idclearly = new IDclearlyClient(
 *     clientKey: getenv('IDCLEARLY_CLIENT_KEY'),
 *     apiSecret: getenv('IDCLEARLY_API_SECRET'),
 * );
 *
 * $result = $idclearly->quickVerify->verify(['checks' => ['nin'], 'nin' => '12345678901']);
 * ```
 */
final class IDclearlyClient
{
    public readonly QuickVerifyResource $quickVerify;
    public readonly SubjectsResource $subjects;
    public readonly VerificationsResource $verifications;
    public readonly FaceCollectionsResource $faceCollections;
    public readonly FaceDocumentCompareResource $faceDocumentCompare;
    public readonly BankStatementsResource $bankStatements;
    public readonly PhoneResource $phone;
    public readonly BanksResource $banks;
    public readonly WalletResource $wallet;
    public readonly HostedResource $hosted;

    public function __construct(
        string $clientKey,
        string $apiSecret,
        string $baseUrl = 'https://api.idclearly.com/api/v1',
        ?Transport $transport = null,
    ) {
        $http = new HttpClient($clientKey, $apiSecret, $baseUrl, $transport);

        $this->quickVerify = new QuickVerifyResource($http);
        $this->subjects = new SubjectsResource($http);
        $this->verifications = new VerificationsResource($http);
        $this->faceCollections = new FaceCollectionsResource($http);
        $this->faceDocumentCompare = new FaceDocumentCompareResource($http);
        $this->bankStatements = new BankStatementsResource($http);
        $this->phone = new PhoneResource($http);
        $this->banks = new BanksResource($http);
        $this->wallet = new WalletResource($http);
        $this->hosted = new HostedResource($http, $clientKey, $apiSecret);
    }
}
