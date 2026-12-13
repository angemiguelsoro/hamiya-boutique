<?php

namespace App\Http\Controllers;

use App\Models\FixedExpense;
use App\Services\FinanceService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request, FinanceService $finance)
    {
        $month = $this->selectedMonth($request);

        return view('reports.index', [
            'month' => $month,
            'days' => $finance->dailySummary($month),
            'totals' => $finance->monthTotals($month),
            'fixedExpenses' => FixedExpense::forMonth($month)->orderBy('due_day')->get(),
            'year' => $finance->yearSummary($month->year),
        ]);
    }
}
