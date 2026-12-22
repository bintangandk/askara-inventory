<?php

namespace App\Http\Controllers;

use App\Services\StockCalculator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(
        private readonly StockCalculator $stockCalculator,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $search = $request->query('search');

        $statusFilter = is_string($status) ? $status : null;
        $searchFilter = is_string($search) ? $search : null;

        return view('pages.inventory.index', [
            'products' => $this->stockCalculator->getInventoryProducts($statusFilter, $searchFilter),
            'activeStatus' => $statusFilter ?? '',
            'search' => $searchFilter ?? '',
            'threshold' => (int) config('inventory.low_stock_threshold', 10),
        ]);
    }
}
