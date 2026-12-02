<?php

namespace App\Libraries;

/**
 * Per-request scratch pad for filters (request id, rate-limit headers).
 */
class ApiRequestContext
{
    public ?string $requestId = null;
    public ?int $rateLimitLimit = null;
    public ?int $rateLimitRemaining = null;

    public function reset(): void
    {
        $this->requestId           = null;
        $this->rateLimitLimit      = null;
        $this->rateLimitRemaining  = null;
    }
}
