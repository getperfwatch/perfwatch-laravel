<?php

namespace PerfWatch\Laravel;

use RuntimeException;

/**
 * Anything that stops figures being read. It never carries the token, the request or the original
 * exception, so it's safe to log or send to an error tracker.
 */
class PerfWatchException extends RuntimeException
{
    /**
     * @param  string  $errorCode  PerfWatch's own code (see its API guide), or not_configured, connection_failed, redirected or unexpected_response
     * @param  array<string, mixed>  $fields  What's wrong with each parameter, when the code is invalid_parameters
     */
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status = 0,
        public readonly array $fields = [],
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message, $status);
    }

    /** PerfWatch is there but out of action for a moment, or can't be reached: older figures can stand in. */
    public function isTemporary(): bool
    {
        return in_array($this->errorCode, ['connection_failed', 'rate_limited', 'unavailable', 'server_error'], true);
    }
}
