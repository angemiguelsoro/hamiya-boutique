@extends('layouts.app')
@section('title', 'Produits')
@section('content')
<div class="page-head">
    <div><h1>Produits</h1><p>Stock, prix et quantités</p></div>
    <div class="tools">@can('manage')<a href="{{ route('products.create') }}" class="btn btn-dark"><x-icon name="plus"/> Nouveau produit</a>@endcan</div>
</div>

<div class="grid g-4 mb-2">
    <div class="card stat"><div class="label"><x-icon name="box"/> Produits</div><div class="value">{{ $stats['count'] }}</div></div>
    <div class="card stat"><div class="label"><x-icon name="grid"/> Unités en stock</div><div class="value">{{ number_format($stats['units'], 0, ',', ' ') }}</div></div>
    <div class="card stat"><div class="label"><x-icon name="cash"/> Valeur du stock</div><div class="value">{{ money($stats['value']) }}</div><div class="sub">au prix de vente</div></div>
    <a href="{{ route('products.index', ['stock' => 'faible']) }}" class="card stat"><div class="label"><x-icon name="alert"/> Stock faible</div><div class="value {{ $stats['low'] ? 'text-red' : '' }}">{{ $stats['low'] }}</div></a>
</div>

<div class="card">
    <form class="filters mb-2" method="GET">
        <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Nom ou référence…">
        <select class="input" name="categorie" onchange="this.form.submit()">
            <option value="">Toutes les catégories</option>
            @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('categorie') == $c->id)>{{ $c->name }}</option>@endforeach
        </select>
        <select class="input" name="stock" onchange="this.form.submit()">
            <option value="">Tout le stock</option>
            <option value="faible" @selected(request('stock') === 'faible')>Stock faible</option>
            <option value="articles" @selected(request('stock') === 'articles')>Articles en stock</option>
            <option value="services" @selected(request('stock') === 'services')>Services</option>
        </select>
        <button class="btn"><x-icon name="search"/> Filtrer</button>
        @if (request()->hasAny(['q', 'categorie', 'stock']))<a href="{{ route('products.index') }}" class="btn">Réinitialiser</a>@endif
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Produit</th><th>Catégorie</th><th class="num">Prix d'achat</th><th class="num">Prix de vente</th><th class="num">Quantité</th><th class="num">Valeur</th><th></th></tr></thead>
            <tbody>
            @forelse ($products as $p)
                <tr>
                    <td>
                        <a href="{{ route('products.show', $p) }}" class="prod">
                            @if ($p->imageUrl())<img class="thumb" src="{{ $p->imageUrl() }}" alt="">@else<span class="thumb">{{ mb_strtoupper(mb_substr($p->name, 0, 1)) }}</span>@endif
                            <div><b>{{ $p->name }}</b><span class="muted small">{{ $p->reference ?: '—' }}</span></div>
                        </a>
                    </td>
                    <td>{{ $p->category?->name ?? '—' }}</td>
                    <td class="num muted">{{ money($p->purchase_price) }}</td>
                    <td class="num"><b>{{ money($p->price) }}</b></td>
                    <td class="num">
                        @if ($p->is_service)<span class="chip chip-blue">Service</span>
                        @elseif ($p->quantity <= 0)<span class="chip chip-red">Rupture</span>
                        @elseif ($p->isLowStock())<span class="chip chip-orange">{{ $p->quantity }}</span>
                        @else<span class="chip chip-green">{{ $p->quantity }}</span>@endif
                    </td>
                    <td class="num">{{ $p->is_service ? '—' : money($p->stockValue()) }}</td>
                    <td>
                        <div class="actions">
                            <a href="{{ route('products.show', $p) }}" class="btn btn-sm btn-icon" title="Voir"><x-icon name="eye"/></a>
                            @can('manage')
                                <a href="{{ route('products.edit', $p) }}" class="btn btn-sm btn-icon" title="Modifier"><x-icon name="edit"/></a>
                                @include('partials.delete', ['action' => route('products.destroy', $p), 'message' => 'Supprimer « '.$p->name.' » ?'])
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">Aucun produit trouvé.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $products->links() }}
</div>
@endsection
