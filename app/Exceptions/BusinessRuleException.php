<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A request that is well-formed but breaks a business rule (CLAUDE.md §4).
 * Rendered as { message, code, errors } with the code's status (422 by default,
 * 409 for conflicts or confirmations).
 *
 * `errors` carries structured details for the frontend, e.g. the short items
 * for NEGATIVE_STOCK_CONFIRMATION_REQUIRED.
 */
class BusinessRuleException extends RuntimeException
{
    /**
     * @param  array<array-key, mixed>  $errors
     */
    public function __construct(
        public readonly ErrorCode $errorCode,
        ?string $message = null,
        public readonly array $errors = [],
        public readonly ?int $status = null,
    ) {
        parent::__construct($message ?? $errorCode->message());
    }

    public function httpStatus(): int
    {
        return $this->status ?? $this->errorCode->status();
    }
}
