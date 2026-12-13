<?php

namespace App\Http\Controllers;

use App\Models\FixedExpense;
use Illuminate\Http\Request;

class FixedExpenseController extends Controller
{
    public function index()
    {
        $items = FixedExpense::orderByRaw('end_date IS NOT NULL')->orderBy('due_day')->get();

        return view('fixed-expenses.index', [
            'items' => $items,
            'monthlyTotal' => FixedExpense::forMonth(now())->sum('amount'),
        ]);
    }

    public function create()
    {
        return view('fixed-expenses.form', [
            'item' => new FixedExpense(['start_date' => now()->startOfMonth()]),
            'categories' => FixedExpense::CATEGORIES,
        ]);
    }

    public function store(Request $request)
    {
        FixedExpense::create($this->validated($request));

        return redirect()->route('fixed-expenses.index')->with('success', 'Dépense fixe ajoutée.');
    }

    public function edit(FixedExpense $fixedExpense)
    {
        return view('fixed-expenses.form', ['item' => $fixedExpense, 'categories' => FixedExpense::CATEGORIES]);
    }

    public function update(Request $request, FixedExpense $fixedExpense)
    {
        $fixedExpense->update($this->validated($request));

        return redirect()->route('fixed-expenses.index')->with('success', 'Dépense fixe modifiée.');
    }

    public function destroy(FixedExpense $fixedExpense)
    {
        $fixedExpense->delete();

        return back()->with('success', 'Dépense fixe supprimée.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:0'],
            'due_day' => ['nullable', 'integer', 'between:1,31'],
            'start_date' => ['required', 'date_format:Y-m'],
            'end_date' => ['nullable', 'date_format:Y-m', 'after_or_equal:start_date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        // Les périodes sont saisies en mois (AAAA-MM)
        $data['start_date'] = $data['start_date'].'-01';
        $data['end_date'] = ! empty($data['end_date'])
            ? \Carbon\Carbon::createFromFormat('Y-m-d', $data['end_date'].'-01')->endOfMonth()->toDateString()
            : null;

        return $data;
    }
}
