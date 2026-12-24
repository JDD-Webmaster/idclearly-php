<?php

namespace IDclearly\Core;

/** The default, real-network Transport — ext-curl only, no Composer HTTP client dependency. */
final class CurlTransport implements Transport
{
    public function __construct(private readonly int $timeoutSeconds = 30) {}

    public function send(string $method, string $url, array $headers, string $body): TransportResponse
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new IDclearlyException('Could not initialize cURL.', 'CONNECTION_ERROR', 0);
        }

        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = "{$name}: {$value}";
        }

        $options = [
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_HTTPHEADER => $headerLines,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
        ];
        if ($body !== '') {
            $options[CURLOPT_POSTFIELDS] = $body;
        }
        curl_setopt_array($ch, $options);

        $responseBody = curl_exec($ch);

        if ($responseBody === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new IDclearlyException("Connection error: {$error}", 'CONNECTION_ERROR', 0);
        }

        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return new TransportResponse($status, (string) $responseBody);
    }
}
