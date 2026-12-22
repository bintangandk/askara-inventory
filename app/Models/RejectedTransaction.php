<?php

namespace App\Models;

use App\Enums\TransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RejectedTransaction extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_code',
        'product_id',
        'type',
        'quantity',
        'reason_code',
        'reason_message',
        'available_stock',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'quantity' => 'integer',
            'available_stock' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
