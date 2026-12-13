@extends('layouts.app')
@section('title', 'Catalogue')
@section('content')
<div class="page-head">
    <div><h1>Catalogue</h1><p>Les catégories de produits de la boutique</p></div>
    <div class="tools">@can('manage')<a href="{{ route('categories.create') }}" class="btn btn-dark"><x-icon name="plus"/> Nouvelle catégorie</a>@endcan</div>
</div>

<div class="grid g-3">
    @forelse ($categories as $c)
        <div class="card">
            <div class="card-head">
                <span class="thumb">{{ mb_strtoupper(mb_substr($c->name, 0, 1)) }}</span>
                <div><h2>{{ $c->name }}</h2><div class="muted small">{{ $c->products_count }} produit(s) · {{ (int) $c->stock_qty }} en stock</div></div>
            </div>
            <p class="muted small" style="min-height:36px;margin:0 0 14px">{{ $c->description ?: 'Aucune description.' }}</p>
            <div class="actions" style="justify-content:space-between">
                <a href="{{ route('products.index', ['categorie' => $c->id]) }}" class="btn btn-sm"><x-icon name="eye"/> Voir les produits</a>
                @can('manage')
                    <div class="actions">
                        <a href="{{ route('products.create', ['categorie' => $c->id]) }}" class="btn btn-sm btn-icon" title="Ajouter un produit"><x-icon name="plus"/></a>
                        <a href="{{ route('categories.edit', $c) }}" class="btn btn-sm btn-icon" title="Modifier"><x-icon name="edit"/></a>
                        @include('partials.delete', ['action' => route('categories.destroy', $c), 'message' => 'Supprimer la catégorie « '.$c->name.' » ? Les produits seront conservés sans catégorie.'])
                    </div>
                @endcan
            </div>
        </div>
    @empty
        <div class="card empty" style="grid-column:1/-1">Aucune catégorie. @can('manage')<a class="text-gold" href="{{ route('categories.create') }}">Créer la première</a>@endcan</div>
    @endforelse
</div>
@endsection
