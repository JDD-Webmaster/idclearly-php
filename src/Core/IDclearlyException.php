<?php

namespace IDclearly\Core;

/**
 * Mirrors the `{ success: false, error: { code, message } }` shape every
 * IDclearly endpoint returns on failure.
 *
 * Named `errorCode`, not `code` — PHP's built-in Exception already declares
 * a non-readonly `$code` (conventionally an int), so a promoted readonly
 * `$code` property here collides with it at the engine level (a fatal
 * error, not a lint warning) rather than just shadowing it.
 */
class IDclearlyException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode,
        public readonly int $status,
        public readonly mixed $data = null,
    ) {
        parent::__construct($message);
    }
}
