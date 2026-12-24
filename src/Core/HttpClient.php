<?php

namespace IDclearly\Core;

final class HttpClient
{
    private const DEFAULT_BASE_URL = 'https://api.idclearly.com/api/v1';
    // Refresh ahead of the real expiry so an in-flight request never gets
    // built with a token that goes stale a moment later.
    private const TOKEN_REFRESH_SKEW_SECONDS = 60;

    private readonly string $baseUrl;
    private readonly string $basePath;
    private readonly Transport $transport;

    /** @var array{access_token: string, expires_at: int}|null */
    private ?array $token = null;

    public function __construct(
        private readonly string $clientKey,
        private readonly string $apiSecret,
        string $baseUrl = self::DEFAULT_BASE_URL,
        ?Transport $transport = null,
        private readonly int $timeoutSeconds = 30,
    ) {
        if ($clientKey === '' || $apiSecret === '') {
            throw new \InvalidArgumentException('IDclearlyClient requires both a client key and an api secret.');
        }

        $this->baseUrl = rtrim($baseUrl, '/');
        $this->basePath = rtrim((string) (parse_url($this->baseUrl, PHP_URL_PATH) ?? ''), '/');
        $this->transport = $transport ?? new CurlTransport($this->timeoutSeconds);
    }

    /** @param array<string, mixed>|null $json @param array<string, mixed> $query */
    public function request(string $method, string $path, ?array $json = null, array $query = []): mixed
    {
        $body = $json !== null ? (json_encode($json) ?: '{}') : '';

        return $this->send($method, $path, $body, ['Content-Type' => 'application/json'], $query);
    }

    public function requestMultipart(string $method, string $path, string $body, string $contentType): mixed
    {
        return $this->send($method, $path, $body, ['Content-Type' => $contentType]);
    }

    /** @param array<string, string> $extraHeaders @param array<string, mixed> $query */
    private function send(string $method, string $path, string $body, array $extraHeaders, array $query = []): mixed
    {
        $signingPath = $this->basePath . $path; // signing covers the path only, never the query string
        $url = $this->baseUrl . $path;

        $filteredQuery = array_filter($query, static fn ($v) => $v !== null);
        if ($filteredQuery !== []) {
            $url .= '?' . http_build_query($filteredQuery);
        }

        $needsAuth = $path !== '/auth/token';
        $bearer = $needsAuth ? $this->ensureToken() : null;

        $doSend = function () use ($method, $signingPath, $url, $body, $extraHeaders, &$bearer): TransportResponse {
            $headers = array_merge(
                Signing::signRequest($this->clientKey, $this->apiSecret, $method, $signingPath, $body),
                ['Accept' => 'application/json'],
                $body === '' ? [] : $extraHeaders,
            );
            if ($bearer !== null) {
                $headers['Authorization'] = "Bearer {$bearer}";
            }

            return $this->transport->send($method, $url, $headers, $body);
        };

        $response = $doSend();

        // The cached token looked valid to us but the server disagrees
        // (revoked, clock skew, etc.) — refresh once and retry, rather than
        // surfacing a confusing 401 for a cache staleness problem the
        // caller can't fix. `&$bearer` above matters here: reassigning
        // `$bearer` below must actually change what the retried $doSend()
        // sends, not silently resend the just-rejected token.
        if ($response->status === 401 && $needsAuth) {
            $this->token = null;
            $bearer = $this->ensureToken();
            $response = $doSend();
        }

        return $this->parse($response);
    }

    private function ensureToken(): string
    {
        if ($this->token !== null && $this->token['expires_at'] - self::TOKEN_REFRESH_SKEW_SECONDS > time()) {
            return $this->token['access_token'];
        }

        $signingPath = $this->basePath . '/auth/token';
        $headers = array_merge(
            Signing::signRequest($this->clientKey, $this->apiSecret, 'POST', $signingPath, ''),
            ['Accept' => 'application/json'],
        );

        $response = $this->transport->send('POST', $this->baseUrl . '/auth/token', $headers, '');
        /** @var array{access_token: string, expires_in: int} $data */
        $data = $this->parse($response);

        $this->token = [
            'access_token' => $data['access_token'],
            'expires_at' => time() + (int) $data['expires_in'],
        ];

        return $this->token['access_token'];
    }

    private function parse(TransportResponse $response): mixed
    {
        $json = [];
        if ($response->body !== '') {
            $decoded = json_decode($response->body, true);
            if (!is_array($decoded)) {
                throw new IDclearlyException("Non-JSON response (HTTP {$response->status})", 'INVALID_RESPONSE', $response->status, $response->body);
            }
            $json = $decoded;
        }

        $ok = $response->status >= 200 && $response->status < 300;
        if (!$ok || ($json['success'] ?? true) === false) {
            $error = $json['error'] ?? [];

            // Falls back to a top-level 'message' when there's no 'error'
            // object — the phone-verification endpoints (/phone/verify/*)
            // don't follow the {success, error: {code, message}} envelope
            // every other endpoint uses; they return
            // {status: "success"|"error", message, data} instead. Without
            // this fallback, a real "Invalid or expired OTP" from the API
            // would silently become a generic "Request failed (HTTP 422)"
            // here.
            throw new IDclearlyException(
                $error['message'] ?? $json['message'] ?? "Request failed (HTTP {$response->status})",
                $error['code'] ?? ('HTTP_' . $response->status),
                $response->status,
                $json,
            );
        }

        return $json['data'] ?? $json;
    }
}
