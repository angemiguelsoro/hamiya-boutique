<?php

namespace App\Http\Controllers;

use App\Models\Saving;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Épargne : versements mensuels et retraits. */
class SavingController extends Controller
{
    public function index(Request $request)
    {
        $year = (int) $request->query('annee', now()->year);
        $items = Saving::whereYear('date', $year)->orderByDesc('date')->orderByDesc('id')->get();

        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $inMonth = $items->filter(fn ($s) => $s->date->month === $m);
            $months[$m] = [
                'month' => now()->setDate($year, $m, 1),
                'depots' => $inMonth->where('type', Saving::DEPOT)->sum('amount'),
                'retraits' => $inMonth->where('type', Saving::RETRAIT)->sum('amount'),
            ];
        }

        return view('savings.index', [
            'year' => $year,
            'items' => $items,
            'months' => $months,
            'balance' => Saving::balance(),
            'yearDeposits' => $items->where('type', Saving::DEPOT)->sum('amount'),
            'yearWithdrawals' => $items->where('type', Saving::RETRAIT)->sum('amount'),
            'thisMonth' => Saving::whereBetween('date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->get()->sum(fn ($s) => $s->signedAmount()),
        ]);
    }

    public function create()
    {
        return view('savings.form', ['saving' => new Saving(['date' => now(), 'type' => Saving::DEPOT])]);
    }

    public function store(Request $request)
    {
        Saving::create($this->validated($request) + ['user_id' => $request->user()->id]);

        return redirect()->route('savings.index')->with('success', 'Épargne enregistrée.');
    }

    public function edit(Saving $saving)
    {
        return view('savings.form', compact('saving'));
    }

    public function update(Request $request, Saving $saving)
    {
        $saving->update($this->validated($request, $saving));

        return redirect()->route('savings.index', ['annee' => $saving->date->year])->with('success', 'Épargne modifiée.');
    }

    public function destroy(Saving $saving)
    {
        if ($saving->type === Saving::DEPOT && Saving::balance(null, $saving->id) < 0) {
            return back()->with('error', 'Impossible : l\'épargne deviendrait négative (des retraits dépendent de ce versement).');
        }
        $saving->delete();

        return back()->with('success', 'Opération supprimée.');
    }

    private function validated(Request $request, ?Saving $saving = null): array
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'type' => ['required', Rule::in(array_keys(Saving::TYPES))],
            'amount' => ['required', 'numeric', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        // Un retrait ne peut pas dépasser l'épargne disponible
        if ($data['type'] === Saving::RETRAIT) {
            $available = Saving::balance(null, $saving?->id);
            if ($data['amount'] > $available) {
                throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'Retrait supérieur à l\'épargne disponible ('.money($available).').']);
            }
        }

        return $data;
    }
}
