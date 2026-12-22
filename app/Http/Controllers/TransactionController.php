<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Exceptions\TransactionRejectedException;
use App\Http\Requests\StoreTransactionRequest;
use App\Services\StockCalculator;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(
        private readonly TransactionService $transactionService,
        private readonly StockCalculator $stockCalculator,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $statusFilter = is_string($status) ? $status : null;

        return view('pages.transactions.index', [
            'transactions' => $this->stockCalculator->getTransactionHistory($statusFilter),
            'activeStatus' => $statusFilter ?? '',
        ]);
    }

    public function create(Request $request): View
    {
        $code = $request->query('code');
        $type = $request->query('type');

        $prefillType = is_string($type) && in_array(strtoupper($type), ['IN', 'OUT'], true)
            ? strtoupper($type)
            : TransactionType::IN->value;

        return view('pages.transactions.create', [
            'prefillCode' => is_string($code) ? strtoupper(trim($code)) : '',
            'prefillType' => $prefillType,
        ]);
    }

    public function store(StoreTransactionRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $type = TransactionType::from((string) $validated['type']);
        $quantity = (int) $validated['quantity'];

        try {
            $transaction = $this->transactionService->record(
                (string) $validated['product_code'],
                $type,
                $quantity,
            );
        } catch (TransactionRejectedException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('inventory.index')
            ->with('success', sprintf(
                '%s transaction of %d unit(s) for product "%s" has been recorded.',
                $type->value,
                $quantity,
                strtoupper(trim((string) $validated['product_code'])),
            ));
    }
}
