<?php

namespace App\Services\Stores;

use RuntimeException;

class StoreException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $httpStatus = 422,
        public readonly ?string $reason = null,
    ) {
        parent::__construct($message);
    }
}