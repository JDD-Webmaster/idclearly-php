<?php

namespace IDclearly\Core;

/**
 * A hand-rolled multipart/form-data encoder. Request signing needs sha256
 * of the *exact* bytes about to be sent, computed before the request goes
 * out — curl's own CURLFile-based multipart handling generates its boundary
 * internally with no way to read those exact bytes back out first. Building
 * the body ourselves means we control the boundary and can hash-then-send
 * the identical string, which is the only way to make HMAC signing work
 * correctly for a multipart endpoint.
 */
final class Multipart
{
    /**
     * @param array<string, string> $fields
     * @return array{body: string, contentType: string}
     */
    public static function build(array $fields, string $fileFieldName, string $filename, string $fileContentType, string $fileData): array
    {
        $boundary = 'idclearly-' . bin2hex(random_bytes(16));
        $crlf = "\r\n";
        $parts = [];

        foreach ($fields as $name => $value) {
            $parts[] = "--{$boundary}{$crlf}Content-Disposition: form-data; name=\"" . self::escape($name) . "\"{$crlf}{$crlf}{$value}{$crlf}";
        }

        $parts[] = "--{$boundary}{$crlf}Content-Disposition: form-data; name=\"" . self::escape($fileFieldName)
            . "\"; filename=\"" . self::escape($filename) . "\"{$crlf}Content-Type: {$fileContentType}{$crlf}{$crlf}";
        $parts[] = $fileData;
        $parts[] = "{$crlf}--{$boundary}--{$crlf}";

        return [
            'body' => implode('', $parts),
            'contentType' => "multipart/form-data; boundary={$boundary}",
        ];
    }

    private static function escape(string $value): string
    {
        return str_replace('"', '\\"', $value);
    }
}
