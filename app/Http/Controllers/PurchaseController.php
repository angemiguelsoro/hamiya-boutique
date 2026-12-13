<?php

namespace App\Http\Controllers;

use App\Models\Credit;
use App\Models\Product;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Achats des clients (ventes) : diminuent le stock, entrées d'argent. */
class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        // Consultation d'une date précise (?jour=2026-12-13) ou d'un mois (?mois=2026-12)
        $day = null;
        if (is_string($request->query('jour')) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->query('jour'))) {
            $day = \Carbon\Carbon::createFromFormat('Y-m-d', $request->query('jour'))->startOfDay();
        }
        $month = $day ? $day->copy()->startOfMonth() : $this->selectedMonth($request);
        $range = $day
            ? [$day->toDateString(), $day->toDateString()]
            : [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()];

        $all = Purchase::with('product', 'credit')
            ->whereBetween('date', $range)
            ->orderByDesc('date')->orderByDesc('id')
            ->get();
        $purchases = $request->filled('mode') ? $all->where('payment_mode', $request->mode) : $all;

        // Somme des achats par jour (et par mode de paiement)
        $daily = $all->groupBy(fn ($p) => $p->date->toDateString())->map(fn ($items, $d) => [
            'date' => \Carbon\Carbon::parse($d),
            'count' => $items->count(),
            'especes' => $items->where('payment_mode', Purchase::ESPECES)->sum('total'),
            'mobile' => $items->where('payment_mode', Purchase::MOBILE)->sum('total'),
            'credit' => $items->where('payment_mode', Purchase::CREDIT)->sum('total'),
            'total' => $items->sum('total'),
        ]);

        return view('purchases.index', [
            'day' => $day,
            'month' => $month,
            'daily' => $daily,
            'byDay' => $purchases->groupBy(fn ($p) => $p->date->toDateString()),
            'total' => $all->sum('total'),
            'especes' => $all->where('payment_mode', Purchase::ESPECES)->sum('total'),
            'mobile' => $all->where('payment_mode', Purchase::MOBILE)->sum('total'),
            'credit' => $all->where('payment_mode', Purchase::CREDIT)->sum('total'),
            'count' => $all->count(),
        ]);
    }

    public function create(Request $request)
    {
        return view('purchases.form', [
            'purchase' => new Purchase(['date' => now(), 'quantity' => 1, 'payment_mode' => Purchase::ESPECES, 'product_id' => $request->integer('product') ?: null]),
            'products' => Product::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data, $request) {
            $purchase = new Purchase($this->fill($data));
            $purchase->user_id = $request->user()->id;

            if ($purchase->product_id) {
                Product::takeStock($purchase->product_id, $purchase->quantity);
            }
            if ($purchase->payment_mode === Purchase::CREDIT) {
                $purchase->credit_id = Credit::create($this->creditData($data, $purchase) + ['amount' => 0, 'user_id' => $request->user()->id])->id;
            }
            $purchase->save();
            $purchase->credit?->syncFromPurchases();
        });

        return redirect()->route('purchases.index')->with('success', 'Achat enregistré.');
    }

    public function edit(Purchase $purchase)
    {
        $purchase->load('credit');

        return view('purchases.form', [
            'purchase' => $purchase,
            'products' => Product::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Purchase $purchase)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data, $purchase, $request) {
            // 1. Annuler l'effet sur le stock de l'ancien achat
            if ($purchase->product_id) {
                Product::whereKey($purchase->product_id)->increment('quantity', $purchase->quantity);
            }

            $oldCredit = $purchase->credit_id ? Credit::find($purchase->credit_id) : null;
            $purchase->fill($this->fill($data));

            // 2. Appliquer le nouvel effet sur le stock
            if ($purchase->product_id) {
                Product::takeStock($purchase->product_id, $purchase->quantity);
            }

            // 3. Crédit lié
            if ($purchase->payment_mode === Purchase::CREDIT) {
                if ($oldCredit) {
                    $oldCredit->update(array_diff_key($this->creditData($data, $purchase), ['date' => 1]));
                } else {
                    $purchase->credit_id = Credit::create($this->creditData($data, $purchase) + ['amount' => 0, 'user_id' => $request->user()->id])->id;
                }
            } else {
                $purchase->credit_id = null;
            }
            $purchase->save();

            $oldCredit?->syncFromPurchases();
            if ($purchase->credit_id && $purchase->credit_id !== $oldCredit?->id) {
                Credit::find($purchase->credit_id)->syncFromPurchases();
            }
        });

        return redirect()->route('purchases.index', ['mois' => $purchase->date->format('Y-m')])->with('success', 'Achat modifié.');
    }

    public function destroy(Purchase $purchase)
    {
        DB::transaction(function () use ($purchase) {
            if ($purchase->product_id) {
                Product::whereKey($purchase->product_id)->increment('quantity', $purchase->quantity);
            }
            $credit = $purchase->credit;
            $purchase->delete();
            $credit?->syncFromPurchases();
        });

        return back()->with('success', 'Achat supprimé, stock restauré.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'date' => ['required', 'date'],
            'product_id' => ['nullable', 'exists:products,id'],
            'label' => ['required_without:product_id', 'nullable', 'string', 'max:255'],
            'client_name' => ['nullable', 'required_if:payment_mode,credit', 'string', 'max:255'],
            'client_phone' => ['nullable', 'string', 'max:50'],
            'quantity' => ['required', 'integer', 'min:1'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'payment_mode' => ['required', Rule::in(array_keys(Purchase::MODES))],
            'due_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'label.required_without' => 'Choisissez un produit ou saisissez un libellé.',
            'client_name.required_if' => 'Le nom du client est obligatoire pour un achat à crédit.',
        ]);
    }

    private function fill(array $data): array
    {
        $label = $data['label'] ?? null;
        if (! $label && ! empty($data['product_id'])) {
            $label = Product::find($data['product_id'])->name;
        }

        return [
            'date' => $data['date'],
            'product_id' => $data['product_id'] ?? null,
            'label' => $label,
            'client_name' => $data['client_name'] ?? null,
            'quantity' => $data['quantity'],
            'unit_price' => $data['unit_price'],
            'total' => $data['quantity'] * $data['unit_price'],
            'payment_mode' => $data['payment_mode'],
            'note' => $data['note'] ?? null,
        ];
    }

    private function creditData(array $data, Purchase $purchase): array
    {
        return [
            'date' => $purchase->date,
            'client_name' => $purchase->client_name,
            'client_phone' => $data['client_phone'] ?? null,
            'due_date' => $data['due_date'] ?? null,
        ];
    }
}
