<?php

declare(strict_types=1);

namespace App\Enums;

enum TransactionType: string
{
    case IN = 'IN';
    case OUT = 'OUT';

    public function label(): string
    {
        return match ($this) {
            self::IN => 'Stock In (IN)',
            self::OUT => 'Stock Out (OUT)',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::IN => 'badge bg-primary-subtle text-primary',
            self::OUT => 'badge bg-warning-subtle text-warning-emphasis',
        };
    }
}
