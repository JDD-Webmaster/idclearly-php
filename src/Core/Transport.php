<?php

namespace IDclearly\Core;

/**
 * The actual wire transport — pulled out behind an interface (rather than
 * calling curl_* directly from HttpClient) specifically so tests can inject
 * a fake transport instead of hitting the network, the same role stubbing
 * global fetch plays in the Node SDK.
 */
interface Transport
{
    /** @param array<string, string> $headers */
    public function send(string $method, string $url, array $headers, string $body): TransportResponse;
}
