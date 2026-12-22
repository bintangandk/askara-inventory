<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

abstract class TransactionRejectedException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $reasonCode,
        public readonly ?int $availableStock = null,
        public readonly ?int $productId = null,
    ) {
        parent::__construct($message);
    }
}
