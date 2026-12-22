<?php

declare(strict_types=1);

namespace App\Exceptions;

class ProductNotFoundException extends TransactionRejectedException
{
    public function __construct(string $code)
    {
        parent::__construct(
            message: sprintf('Product code "%s" was not found.', $code),
            reasonCode: 'PRODUCT_NOT_FOUND',
            availableStock: null,
            productId: null,
        );
    }
}
