@extends('layouts.app')
@section('title', $product->exists ? 'Modifier le produit' : 'Nouveau produit')
@section('content')
<div class="page-head">
    <div><h1>{{ $product->exists ? 'Modifier : '.$product->name : 'Nouveau produit' }}</h1></div>
    <div class="tools"><a href="{{ route('products.index') }}" class="btn"><x-icon name="back"/> Retour</a></div>
</div>
<form method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" class="card form">
    @csrf @if ($product->exists) @method('PUT') @endif
    <div class="form-grid">
        <div class="field"><label>Nom du produit *</label><input class="input" name="name" value="{{ old('name', $product->name) }}" required autofocus>@include('partials.field-error', ['name' => 'name'])</div>
        <div class="field"><label>Référence</label><input class="input" name="reference" value="{{ old('reference', $product->reference) }}" placeholder="Ex. ROB-001">@include('partials.field-error', ['name' => 'reference'])</div>
        <div class="field full"><label>Catégorie</label>
            <select class="input" name="category_id">
                <option value="">— Sans catégorie —</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>@endforeach
            </select>@include('partials.field-error', ['name' => 'category_id'])
        </div>
        <div class="field"><label>Prix d'achat ({{ config('app.currency') }})</label><input class="input" type="number" min="0" step="1" name="purchase_price" value="{{ old('purchase_price', $product->purchase_price ? (float) $product->purchase_price : '') }}"><span class="hint">Coût fournisseur (facultatif)</span>@include('partials.field-error', ['name' => 'purchase_price'])</div>
        <div class="field"><label>Prix de vente ({{ config('app.currency') }}) *</label><input class="input" type="number" min="0" step="1" name="price" value="{{ old('price', $product->exists ? (float) $product->price : '') }}" required>@include('partials.field-error', ['name' => 'price'])</div>
        @php $isService = (bool) old('is_service', $product->is_service); @endphp
        <div class="field full"><label class="check"><input type="checkbox" name="is_service" value="1" id="is-service" @checked($isService)> Service (pas de stock) — photocopie, impression, saisie…</label><span class="hint">Un service se vend sans limite de quantité et ne déclenche jamais d'alerte de stock.</span></div>
        <div class="field stock-only" @if ($isService) hidden @endif><label>Quantité en stock *</label><input class="input" type="number" min="0" name="quantity" value="{{ old('quantity', $product->quantity ?? 0) }}" required>@include('partials.field-error', ['name' => 'quantity'])</div>
        <div class="field stock-only" @if ($isService) hidden @endif><label>Seuil d'alerte *</label><input class="input" type="number" min="0" name="alert_quantity" value="{{ old('alert_quantity', $product->alert_quantity ?? 2) }}" required><span class="hint">Alerte quand le stock descend à ce niveau</span>@include('partials.field-error', ['name' => 'alert_quantity'])</div>
        <div class="field full"><label>Description</label><textarea class="input" name="description">{{ old('description', $product->description) }}</textarea></div>
        <div class="field full"><label>Photo</label><input class="input" type="file" name="image" accept="image/*">@include('partials.field-error', ['name' => 'image'])
            @if ($product->image)
                <div class="prod mt-1"><img class="thumb" src="{{ $product->imageUrl() }}" alt=""><label class="check"><input type="checkbox" name="remove_image" value="1"> Retirer la photo</label></div>
            @endif
        </div>
    </div>
    <div class="form-actions"><button class="btn btn-dark"><x-icon name="check"/> Enregistrer</button><a href="{{ route('products.index') }}" class="btn">Annuler</a></div>
</form>
@endsection
@push('scripts')
<script>
(() => {
    const box = document.getElementById('is-service');
    const toggle = () => document.querySelectorAll('.stock-only').forEach(el => {
        el.hidden = box.checked;
        el.querySelectorAll('input').forEach(i => i.disabled = box.checked);
    });
    box.addEventListener('change', toggle);
    toggle();
})();
</script>
@endpush
