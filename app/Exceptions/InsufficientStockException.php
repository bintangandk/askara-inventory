<?php

declare(strict_types=1);

namespace App\Exceptions;

class InsufficientStockException extends TransactionRejectedException
{
    public function __construct(int $availableStock, int $requestedQuantity, int $productId)
    {
        parent::__construct(
            message: sprintf('Insufficient stock: available %d, requested %d.', $availableStock, $requestedQuantity),
            reasonCode: 'INSUFFICIENT_STOCK',
            availableStock: $availableStock,
            productId: $productId,
        );
    }
}
