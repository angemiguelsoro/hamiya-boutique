@extends('layouts.app')
@section('title', $purchase->exists ? 'Modifier l\'achat' : 'Nouvel achat')
@section('content')
@php $isCredit = old('payment_mode', $purchase->payment_mode) === 'credit'; @endphp
<div class="page-head">
    <div><h1>{{ $purchase->exists ? 'Modifier l\'achat' : 'Nouvel achat' }}</h1><p>Le stock du produit est mis à jour automatiquement.</p></div>
    <div class="tools"><a href="{{ route('purchases.index') }}" class="btn"><x-icon name="back"/> Retour</a></div>
</div>
<form method="POST" action="{{ $purchase->exists ? route('purchases.update', $purchase) : route('purchases.store') }}" class="card form" id="purchase-form">
    @csrf @if ($purchase->exists) @method('PUT') @endif
    <div class="form-grid">
        <div class="field"><label>Date *</label><input class="input" type="date" name="date" value="{{ old('date', $purchase->date?->format('Y-m-d')) }}" required>@include('partials.field-error', ['name' => 'date'])</div>
        <div class="field"><label>Produit</label>
            <select class="input" name="product_id" id="product">
                <option value="">— Article hors catalogue —</option>
                @foreach ($products as $p)
                    <option value="{{ $p->id }}" data-price="{{ (float) $p->price }}" data-stock="{{ $p->is_service ? '' : $p->quantity + ($purchase->product_id == $p->id ? $purchase->quantity : 0) }}" @selected(old('product_id', $purchase->product_id) == $p->id)>{{ $p->name }} ({{ $p->is_service ? 'service' : $p->quantity.' en stock' }})</option>
                @endforeach
            </select>
            <span class="hint" id="stock-hint"></span>@include('partials.field-error', ['name' => 'product_id'])
        </div>
        <div class="field full"><label>Libellé</label><input class="input" name="label" value="{{ old('label', $purchase->label) }}" placeholder="Rempli automatiquement avec le nom du produit">@include('partials.field-error', ['name' => 'label'])</div>
        <div class="field"><label>Quantité *</label><input class="input" type="number" min="1" name="quantity" id="qty" value="{{ old('quantity', $purchase->quantity) }}" required>@include('partials.field-error', ['name' => 'quantity'])</div>
        <div class="field"><label>Prix unitaire ({{ config('app.currency') }}) *</label><input class="input" type="number" min="0" step="1" name="unit_price" id="price" value="{{ old('unit_price', $purchase->exists ? (float) $purchase->unit_price : '') }}" required>@include('partials.field-error', ['name' => 'unit_price'])</div>
        <div class="field full"><div class="total-box"><span>Total</span><span id="total">0</span></div></div>
        <div class="field"><label>Mode de paiement *</label>
            <select class="input" name="payment_mode" id="mode">
                @foreach (\App\Models\Purchase::MODES as $k => $v)<option value="{{ $k }}" @selected(old('payment_mode', $purchase->payment_mode) === $k)>{{ $v }}</option>@endforeach
            </select>@include('partials.field-error', ['name' => 'payment_mode'])
        </div>
        <div class="field"><label>Client <span id="client-req" class="text-red" @if (! $isCredit) hidden @endif>*</span></label><input class="input" name="client_name" value="{{ old('client_name', $purchase->client_name) }}" placeholder="Nom du client">@include('partials.field-error', ['name' => 'client_name'])</div>
        <div class="field credit-only" @if (! $isCredit) hidden @endif><label>Téléphone du client</label><input class="input" name="client_phone" value="{{ old('client_phone', $purchase->credit?->client_phone) }}"></div>
        <div class="field credit-only" @if (! $isCredit) hidden @endif><label>Date limite de paiement</label><input class="input" type="date" name="due_date" value="{{ old('due_date', $purchase->credit?->due_date?->format('Y-m-d')) }}"></div>
        <div class="field full"><label>Note</label><input class="input" name="note" value="{{ old('note', $purchase->note) }}"></div>
    </div>
    <div class="form-actions"><button class="btn btn-dark"><x-icon name="check"/> Enregistrer</button><a href="{{ route('purchases.index') }}" class="btn">Annuler</a></div>
</form>
@endsection
@push('scripts')
<script>
(() => {
    const product = document.getElementById('product'), qty = document.getElementById('qty'), price = document.getElementById('price'),
          total = document.getElementById('total'), mode = document.getElementById('mode'), hint = document.getElementById('stock-hint');
    const fmt = n => new Intl.NumberFormat('fr-FR').format(n) + ' {{ config('app.currency') }}';
    const refresh = () => {
        total.textContent = fmt((+qty.value || 0) * (+price.value || 0));
        const opt = product.selectedOptions[0];
        const tracked = opt && opt.value && opt.dataset.stock !== '';
        hint.textContent = !opt || !opt.value ? '' : (tracked ? 'Disponible : ' + opt.dataset.stock : 'Service : pas de stock');
        hint.className = 'hint' + (tracked && +qty.value > +opt.dataset.stock ? ' error' : '');
    };
    product.addEventListener('change', () => {
        const opt = product.selectedOptions[0];
        if (opt && opt.value) price.value = opt.dataset.price;
        refresh();
    });
    mode.addEventListener('change', () => {
        const c = mode.value === 'credit';
        document.querySelectorAll('.credit-only').forEach(el => el.hidden = !c);
        document.getElementById('client-req').hidden = !c;
    });
    [qty, price].forEach(el => el.addEventListener('input', refresh));
    if (product.value && !price.value) price.value = product.selectedOptions[0].dataset.price;
    refresh();
})();
</script>
@endpush
