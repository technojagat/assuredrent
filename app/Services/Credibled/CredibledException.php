<?php

namespace App\Services\Credibled;

use RuntimeException;
use Throwable;

/**
 * add/update by tanmay das 11-12-26: any failed Credibled API call. $status is the HTTP status (0 = no response,
 * e.g. timeout / DNS / not configured), $errorCode the API's error code when it sent one (e.g. PAYMENT_METHOD_REQUIRED).
 */
class CredibledException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status = 0,
        public readonly ?string $errorCode = null,
        public readonly ?array $body = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $previous);
    }
}
