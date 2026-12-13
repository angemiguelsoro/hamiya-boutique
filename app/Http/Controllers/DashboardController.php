<?php

namespace App\Http\Controllers;

use App\Models\Credit;
use App\Models\FixedExpense;
use App\Models\Product;
use App\Models\Purchase;
use App\Services\FinanceService;

class DashboardController extends Controller
{
    public function __invoke(FinanceService $finance)
    {
        $month = now()->startOfMonth();

        $days = $finance->dailySummary($month);
        $chart = [
            'labels' => array_map(fn ($d) => $d['date']->format('d'), array_values($days)),
            'in' => array_column(array_values($days), 'in'),
            'out' => array_column(array_values($days), 'out'),
        ];

        return view('dashboard', [
            'month' => $month,
            'today' => $finance->dayTotals(now()),
            'totals' => $finance->monthTotals($month),
            'lastMonth' => $finance->monthTotals($month->copy()->subMonth()),
            'outstanding' => $finance->outstandingCredits(),
            'cashBox' => $finance->cashBox(),
            'savingsMonth' => $finance->savingsBetween($month->copy()->startOfMonth(), $month->copy()->endOfMonth()),
            'openCreditsCount' => Credit::open()->count(),
            'chart' => $chart,
            'lowStock' => Product::lowStock()->orderBy('quantity')->limit(6)->get(),
            'overdueCredits' => Credit::open()->whereNotNull('due_date')->whereDate('due_date', '<', now()->toDateString())->orderBy('due_date')->limit(6)->get(),
            'fixedExpenses' => FixedExpense::forMonth($month)->orderBy('due_day')->get(),
            'recentPurchases' => Purchase::with('product')->latest('date')->latest('id')->limit(6)->get(),
            'stockValue' => (float) Product::selectRaw('COALESCE(SUM(price * quantity),0) as v')->value('v'),
            'productsCount' => Product::count(),
            'recentActivity' => auth()->user()->isSuperAdmin() ? \App\Models\ActivityLog::latest('created_at')->latest('id')->limit(6)->get() : collect(),
        ]);
    }
}
