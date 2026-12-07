<?php

namespace App\Exceptions;

class DomainException extends \DomainException
{
    public function __construct(
        string $message,
        private readonly string $errorCode = 'BUSINESS_RULE_VIOLATION',
        private readonly int $status = 422,
        private readonly array $details = [],
    ) {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function details(): array
    {
        return $this->details;
    }
}
