<?php

namespace IDclearly\Core;

final class TransportResponse
{
    public function __construct(
        public readonly int $status,
        public readonly string $body,
    ) {}
}
