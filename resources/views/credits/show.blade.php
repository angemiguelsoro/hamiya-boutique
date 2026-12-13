@extends('layouts.app')
@section('title', 'Crédit — '.$credit->client_name)
@section('content')
<div class="page-head">
    <div><h1>{{ $credit->client_name }} @include('partials.credit-status', ['credit' => $credit])</h1><p>Crédit du {{ $credit->date->format('d/m/Y') }}@if ($credit->client_phone) · {{ $credit->client_phone }}@endif</p></div>
    <div class="tools">
        <a href="{{ route('credits.index') }}" class="btn"><x-icon name="back"/> Retour</a>
        @can('manage')
            <a href="{{ route('credits.edit', $credit) }}" class="btn"><x-icon name="edit"/> Modifier</a>
                <form method="POST" action="{{ route('credits.destroy', $credit) }}" class="inline" onsubmit="return confirm('Supprimer ce crédit, ses articles et ses remboursements ? Le stock sera restauré.')">@csrf @method('DELETE')<button class="btn btn-danger"><x-icon name="trash"/> Supprimer</button></form>
        @endcan
    </div>
</div>
<div class="grid g-3 mb-2">
    <div class="card stat"><div class="label">Montant du crédit</div><div class="value">{{ money($credit->amount) }}</div><div class="sub">{{ $credit->purchases->count() }} produit(s) · {{ $credit->purchases->sum('quantity') }} article(s)</div></div>
    <div class="card stat"><div class="label">Déjà payé</div><div class="value text-green">{{ money($credit->amount_paid) }}</div><div class="sub">{{ $credit->payments->count() }} remboursement(s)</div></div>
    <div class="card stat dark"><div class="label">Reste à payer</div><div class="value">{{ money($credit->remaining()) }}</div><div class="sub">Échéance : {{ $credit->due_date?->format('d/m/Y') ?? 'non définie' }}</div></div>
</div>
@php $pct = $credit->amount > 0 ? min(100, round($credit->amount_paid / $credit->amount * 100)) : 0; @endphp
<div class="card mb-2">
    <div class="bar-row"><div class="top"><span>Progression du remboursement</span><span>{{ $pct }} %</span></div><div class="bar"><i style="width:{{ $pct }}%;background-color:var(--green)"></i></div></div>
</div>
<div class="card mb-2">
    <div class="card-head"><h2><span class="ico-box"><x-icon name="box"/></span> Produits pris à crédit</h2></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Produit</th><th class="num">Quantité</th><th class="num">Prix unitaire</th><th class="num">Montant</th></tr></thead>
            <tbody>
            @forelse ($credit->purchases as $item)
                <tr>
                    <td>@if ($item->product)<a href="{{ route('products.show', $item->product) }}"><b>{{ $item->label }}</b></a>@else<b>{{ $item->label }}</b>@endif</td>
                    <td class="num">{{ $item->quantity }}</td>
                    <td class="num">{{ money($item->unit_price) }}</td>
                    <td class="num"><b>{{ money($item->total) }}</b></td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty">{{ $credit->description ?: 'Aucun article.' }}</td></tr>
            @endforelse
            </tbody>
            <tfoot><tr><td colspan="3">Montant du crédit</td><td class="num">{{ money($credit->amount) }}</td></tr></tfoot>
        </table>
    </div>
</div>
<div class="grid g-main">
    <div class="card">
        <div class="card-head"><h2><span class="ico-box"><x-icon name="cash"/></span> Remboursements</h2></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Date</th><th>Paiement</th><th>Note</th><th class="num">Montant</th><th></th></tr></thead>
                <tbody>
                @forelse ($credit->payments as $pay)
                    <tr><td>{{ $pay->date->format('d/m/Y') }}</td><td>@include('partials.payment-chip', ['mode' => $pay->payment_method])</td><td>{{ $pay->note ?: '—' }}</td><td class="num"><b class="text-green">{{ money($pay->amount) }}</b></td>
                        <td>@can('manage')<div class="actions">@include('partials.delete', ['action' => route('credits.payments.destroy', [$credit, $pay]), 'message' => 'Supprimer ce remboursement ?'])</div>@endcan</td></tr>
                @empty
                    <tr><td colspan="5" class="empty">Aucun remboursement pour l'instant.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @can('manage')
        @unless ($credit->isPaid())
            <form method="POST" action="{{ route('credits.payments.store', $credit) }}" class="card" style="align-self:start">
                @csrf
                <div class="card-head"><h2><span class="ico-box"><x-icon name="plus"/></span> Enregistrer un remboursement</h2></div>
                <div class="field"><label>Date</label><input class="input" type="date" name="date" value="{{ old('date', now()->format('Y-m-d')) }}" required>@include('partials.field-error', ['name' => 'date'])</div>
                <div class="field mt-2"><label>Montant ({{ config('app.currency') }})</label><input class="input" type="number" min="1" max="{{ $credit->remaining() }}" step="1" name="amount" value="{{ old('amount', (int) $credit->remaining()) }}" required>@include('partials.field-error', ['name' => 'amount'])</div>
                <div class="field mt-2"><label>Mode de paiement</label>
                    <select class="input" name="payment_method">@foreach (\App\Models\Purchase::METHODS as $k => $v)<option value="{{ $k }}" @selected(old('payment_method') === $k)>{{ $v }}</option>@endforeach</select>
                    @include('partials.field-error', ['name' => 'payment_method'])</div>
                <div class="field mt-2"><label>Note</label><input class="input" name="note" value="{{ old('note') }}"></div>
                <button class="btn btn-dark mt-2" style="width:100%;justify-content:center"><x-icon name="check"/> Valider</button>
            </form>
        @endunless
    @endcan
</div>
@endsection
