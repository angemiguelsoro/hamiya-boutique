@extends('layouts.app')
@section('title', $product->name)
@section('content')
<div class="page-head">
    <div><h1>{{ $product->name }}</h1><p>{{ $product->category?->name ?? 'Sans catégorie' }} @if ($product->reference)· Réf. {{ $product->reference }}@endif</p></div>
    <div class="tools">
        <a href="{{ route('products.index') }}" class="btn"><x-icon name="back"/> Retour</a>
        @can('manage')
            <a href="{{ route('purchases.create', ['product' => $product->id]) }}" class="btn btn-gold"><x-icon name="cart"/> Enregistrer un achat</a>
            <a href="{{ route('products.edit', $product) }}" class="btn btn-dark"><x-icon name="edit"/> Modifier</a>
        @endcan
    </div>
</div>
<div class="grid g-side">
    <div class="card">
        @if ($product->imageUrl())<img class="product-cover" src="{{ $product->imageUrl() }}" alt="">@else<div class="product-cover">{{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}</div>@endif
        <dl class="kv mt-2">
            <dt>Prix de vente</dt><dd>{{ money($product->price) }}</dd>
            <dt>Prix d'achat</dt><dd>{{ money($product->purchase_price) }}</dd>
            <dt>Marge unitaire</dt><dd class="text-green">{{ money($product->price - $product->purchase_price) }}</dd>
            @if ($product->is_service)
            <dt>Type</dt><dd><span class="chip chip-blue">Service (pas de stock)</span></dd>
            @else
            <dt>En stock</dt><dd>@if ($product->isLowStock())<span class="chip chip-orange">{{ $product->quantity }}</span>@else{{ $product->quantity }}@endif</dd>
            <dt>Seuil d'alerte</dt><dd>{{ $product->alert_quantity }}</dd>
            <dt>Valeur du stock</dt><dd>{{ money($product->stockValue()) }}</dd>
            @endif
        </dl>
        @if ($product->description)<p class="muted mt-2">{{ $product->description }}</p>@endif
    </div>
    <div class="card">
        <div class="card-head"><h2><span class="ico-box"><x-icon name="cart"/></span> Derniers achats</h2>
            <div class="tools"><span class="chip chip-gold">{{ $soldQty }} vendu(s) · {{ money($soldTotal) }}</span></div></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Date</th><th>Client</th><th class="num">Qté</th><th class="num">Prix unit.</th><th class="num">Total</th><th>Paiement</th></tr></thead>
                <tbody>
                @forelse ($purchases as $p)
                    <tr><td>{{ $p->date->format('d/m/Y') }}</td><td>{{ $p->client_name ?: '—' }}</td><td class="num">{{ $p->quantity }}</td><td class="num">{{ money($p->unit_price) }}</td><td class="num"><b>{{ money($p->total) }}</b></td>
                        <td>@include('partials.payment-chip', ['mode' => $p->payment_mode])</td></tr>
                @empty
                    <tr><td colspan="6" class="empty">Aucun achat pour ce produit.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
