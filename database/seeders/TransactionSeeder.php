<?php

namespace Database\Seeders;

use App\Enums\TransactionType;
use App\Exceptions\TransactionRejectedException;
use App\Services\TransactionService;
use Illuminate\Database\Seeder;

class TransactionSeeder extends Seeder
{
    /**
     * Seed initial stock transactions through TransactionService.
     */
    public function run(TransactionService $transactionService): void
    {
        $transactions = [
            ['code' => 'BRG001', 'type' => TransactionType::IN, 'quantity' => 10],
            ['code' => 'BRG001', 'type' => TransactionType::OUT, 'quantity' => 5],
            ['code' => 'BRG002', 'type' => TransactionType::OUT, 'quantity' => 8],
            ['code' => 'BRG002', 'type' => TransactionType::IN, 'quantity' => 15],
            ['code' => 'BRG003', 'type' => TransactionType::OUT, 'quantity' => 12],
        ];

        foreach ($transactions as $transaction) {
            try {
                $transactionService->record(
                    $transaction['code'],
                    $transaction['type'],
                    $transaction['quantity'],
                );
            } catch (TransactionRejectedException) {
                // Expected for BRG003 OUT 12; already logged to rejected_transactions.
            }
        }
    }
}
