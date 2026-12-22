<?php

namespace PerfWatch\Laravel\Http;

/** What came back over the wire, before it's checked. */
final class Response
{
    public function __construct(
        public readonly int $status,
        public readonly mixed $json,
        public readonly ?string $retryAfter = null,
    ) {}
}
