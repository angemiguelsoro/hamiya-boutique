<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\FixedExpense;
use Illuminate\Http\Request;

/** Dépenses quotidiennes + vue mensuelle incluant les dépenses fixes. */
class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $month = $this->selectedMonth($request);

        $expenses = Expense::whereBetween('date', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->when($request->filled('categorie'), fn ($q) => $q->where('category', $request->categorie))
            ->orderByDesc('date')->orderByDesc('id')
            ->get();

        $fixed = FixedExpense::forMonth($month)->orderBy('due_day')->get();
        $daily = $expenses->sum('amount');
        $fixedTotal = $fixed->sum('amount');

        return view('expenses.index', [
            'month' => $month,
            'byDay' => $expenses->groupBy(fn ($e) => $e->date->toDateString()),
            'byCategory' => $expenses->groupBy(fn ($e) => $e->category ?: 'Non classé')->map->sum('amount')->sortDesc(),
            'fixed' => $fixed,
            'daily' => $daily,
            'fixedTotal' => $fixedTotal,
            'total' => $daily + $fixedTotal,
            'categories' => Expense::CATEGORIES,
        ]);
    }

    public function create()
    {
        return view('expenses.form', ['expense' => new Expense(['date' => now()]), 'categories' => Expense::CATEGORIES]);
    }

    public function store(Request $request)
    {
        Expense::create($this->validated($request) + ['user_id' => $request->user()->id]);

        return redirect()->route('expenses.index')->with('success', 'Dépense enregistrée.');
    }

    public function edit(Expense $expense)
    {
        return view('expenses.form', ['expense' => $expense, 'categories' => Expense::CATEGORIES]);
    }

    public function update(Request $request, Expense $expense)
    {
        $expense->update($this->validated($request));

        return redirect()->route('expenses.index', ['mois' => $expense->date->format('Y-m')])->with('success', 'Dépense modifiée.');
    }

    public function destroy(Expense $expense)
    {
        $expense->delete();

        return back()->with('success', 'Dépense supprimée.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'date' => ['required', 'date'],
            'label' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
