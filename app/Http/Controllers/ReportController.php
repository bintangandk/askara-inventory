<?php

namespace App\Http\Controllers;

use App\Services\StockReportService;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private readonly StockReportService $stockReportService,
    ) {}

    public function index(): View
    {
        return view('pages.report.index', [
            'summary' => $this->stockReportService->getSummaryCards(),
            'latestTransactions' => $this->stockReportService->getLatestTransactions(),
            'overview' => $this->stockReportService->getStockOverview(),
            'productPerformance' => $this->stockReportService->getProductPerformance(),
        ]);
    }
}
