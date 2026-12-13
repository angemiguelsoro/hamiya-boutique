<?php

namespace App\Http\Controllers;

use App\Models\Credit;
use App\Models\CreditPayment;
use App\Models\Product;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Crédits clients et leurs remboursements. */
class CreditController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('statut', 'en-cours');

        $credits = Credit::query()
            ->when($status === 'en-cours', fn ($q) => $q->open())
            ->when($status === 'soldes', fn ($q) => $q->whereColumn('amount_paid', '>=', 'amount'))
            ->when($status === 'retard', fn ($q) => $q->open()->whereNotNull('due_date')->whereDate('due_date', '<', now()->toDateString()))
            ->when($request->filled('q'), fn ($q) => $q->where('client_name', 'like', '%'.$request->q.'%'))
            ->orderByDesc('date')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('credits.index', [
            'credits' => $credits,
            'status' => $status,
            'stats' => [
                'total' => (float) Credit::sum('amount'),
                'paid' => (float) Credit::sum('amount_paid'),
                'open' => Credit::open()->count(),
                'overdue' => Credit::open()->whereNotNull('due_date')->whereDate('due_date', '<', now()->toDateString())->count(),
            ],
        ]);
    }

    public function show(Credit $credit)
    {
        $credit->load('payments', 'purchases.product');

        return view('credits.show', compact('credit'));
    }

    public function create()
    {
        return view('credits.form', [
            'credit' => new Credit(['date' => now()]),
            'lines' => [],
            'products' => Product::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $credit = DB::transaction(function () use ($data, $request) {
            $credit = Credit::create($this->creditFields($data) + ['amount' => 0, 'user_id' => $request->user()->id]);
            $this->saveLines($credit, $data['lines'], $request->user()->id);
            $credit->syncFromPurchases();

            return $credit;
        });

        return redirect()->route('credits.show', $credit)->with('success', 'Crédit enregistré : '.money($credit->amount).'.');
    }

    public function edit(Credit $credit)
    {
        $credit->load('purchases');

        return view('credits.form', [
            'credit' => $credit,
            'lines' => $credit->purchases->map(fn ($p) => [
                'product_id' => $p->product_id, 'label' => $p->label,
                'quantity' => $p->quantity, 'unit_price' => (float) $p->unit_price,
            ])->all(),
            'products' => Product::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Credit $credit)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($credit, $data, $request) {
            // On remet le stock des anciens articles puis on enregistre les nouveaux
            foreach ($credit->purchases as $old) {
                if ($old->product_id) {
                    Product::whereKey($old->product_id)->increment('quantity', $old->quantity);
                }
                $old->delete();
            }
            $credit->update($this->creditFields($data));
            $this->saveLines($credit, $data['lines'], $request->user()->id);
            $credit->syncFromPurchases();
        });

        return redirect()->route('credits.show', $credit)->with('success', 'Crédit modifié : '.money($credit->fresh()->amount).'.');
    }

    public function destroy(Credit $credit)
    {
        DB::transaction(function () use ($credit) {
            foreach ($credit->purchases as $p) {
                if ($p->product_id) {
                    Product::whereKey($p->product_id)->increment('quantity', $p->quantity);
                }
                $p->delete();
            }
            $credit->delete(); // les remboursements sont supprimés en cascade
        });

        return redirect()->route('credits.index')->with('success', 'Crédit supprimé, stock restauré.');
    }

    /** Chaque ligne devient un achat « à crédit » : prix × quantité, stock diminué. */
    private function saveLines(Credit $credit, array $lines, int $userId): void
    {
        foreach (array_values($lines) as $i => $line) {
            $productId = $line['product_id'] ?? null;
            if ($productId) {
                Product::takeStock((int) $productId, (int) $line['quantity'], "lines.$i.quantity");
            }
            $credit->purchases()->create([
                'date' => $credit->date,
                'product_id' => $productId,
                'label' => ($line['label'] ?? null) ?: Product::find($productId)?->name,
                'client_name' => $credit->client_name,
                'quantity' => (int) $line['quantity'],
                'unit_price' => $line['unit_price'],
                'total' => (int) $line['quantity'] * (float) $line['unit_price'],
                'payment_mode' => Purchase::CREDIT,
                'user_id' => $userId,
            ]);
        }
    }

    private function creditFields(array $data): array
    {
        return array_intersect_key($data, array_flip(['date', 'client_name', 'client_phone', 'due_date']));
    }

    public function addPayment(Request $request, Credit $credit)
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:1', 'max:'.$credit->remaining()],
            'payment_method' => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Models\Purchase::METHODS))],
            'note' => ['nullable', 'string', 'max:255'],
        ], ['amount.max' => 'Le remboursement dépasse le reste à payer ('.money($credit->remaining()).').']);

        DB::transaction(function () use ($credit, $data, $request) {
            $credit->payments()->create($data + ['user_id' => $request->user()->id]);
            $credit->recalculatePaid();
        });

        return back()->with('success', 'Remboursement enregistré.');
    }

    public function deletePayment(Credit $credit, CreditPayment $payment)
    {
        abort_unless($payment->credit_id === $credit->id, 404);

        DB::transaction(function () use ($credit, $payment) {
            $payment->delete();
            $credit->recalculatePaid();
        });

        return back()->with('success', 'Remboursement supprimé.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'date' => ['required', 'date'],
            'client_name' => ['required', 'string', 'max:255'],
            'client_phone' => ['nullable', 'string', 'max:50'],
            'due_date' => ['nullable', 'date'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['nullable', 'exists:products,id'],
            'lines.*.label' => ['nullable', 'required_without:lines.*.product_id', 'string', 'max:255'],
            'lines.*.quantity' => ['required', 'integer', 'min:1'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
        ], [
            'lines.required' => 'Ajoutez au moins un produit.',
            'lines.*.label.required_without' => 'Choisissez un produit ou saisissez son nom.',
            'lines.*.quantity.*' => 'Quantité invalide.',
            'lines.*.unit_price.*' => 'Prix invalide.',
        ]);
    }
}
