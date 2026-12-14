@extends('layouts.app')
@section('title', $credit->exists ? 'Modifier le crédit' : 'Nouveau crédit')
@section('content')
@php
    $rows = old('lines', $lines ?: [['product_id' => '', 'label' => '', 'quantity' => 1, 'unit_price' => '']]);
    $cur = config('app.currency');
@endphp
<div class="page-head">
    <div><h1>{{ $credit->exists ? 'Modifier le crédit' : 'Nouveau crédit' }}</h1><p>Montant du crédit = prix × quantité de chaque produit. Le stock est mis à jour automatiquement.</p></div>
    <div class="tools"><a href="{{ $credit->exists ? route('credits.show', $credit) : route('credits.index') }}" class="btn"><x-icon name="back"/> Retour</a></div>
</div>

<form method="POST" action="{{ $credit->exists ? route('credits.update', $credit) : route('credits.store') }}" id="credit-form">
    @csrf @if ($credit->exists) @method('PUT') @endif

    <div class="card mb-2">
        <div class="card-head"><h2><span class="ico-box"><x-icon name="user"/></span> Client</h2></div>
        <div class="form-grid cols-4">
            <div class="field"><label>Nom du client *</label><input class="input" name="client_name" value="{{ old('client_name', $credit->client_name) }}" required autofocus>@include('partials.field-error', ['name' => 'client_name'])</div>
            <div class="field"><label>Téléphone</label><input class="input" name="client_phone" value="{{ old('client_phone', $credit->client_phone) }}"></div>
            <div class="field"><label>Date *</label><input class="input" type="date" name="date" value="{{ old('date', $credit->date?->format('Y-m-d')) }}" required>@include('partials.field-error', ['name' => 'date'])</div>
            <div class="field"><label>Date limite de paiement</label><input class="input" type="date" name="due_date" value="{{ old('due_date', $credit->due_date?->format('Y-m-d')) }}">@include('partials.field-error', ['name' => 'due_date'])</div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2><span class="ico-box"><x-icon name="box"/></span> Produits pris à crédit</h2>
            <div class="tools"><button type="button" class="btn btn-sm" id="add-line"><x-icon name="plus"/> Ajouter un produit</button></div>
        </div>
        @include('partials.field-error', ['name' => 'lines'])

        <div class="table-wrap">
            <table class="table" id="lines">
                <thead><tr><th style="min-width:220px">Produit</th><th style="min-width:180px">Nom (si hors catalogue)</th><th class="num" style="width:110px">Quantité</th><th class="num" style="width:150px">Prix unitaire</th><th class="num" style="width:160px">Montant</th><th style="width:50px"></th></tr></thead>
                <tbody>
                @foreach ($rows as $i => $row)
                    <tr class="line">
                        <td>
                            <select class="input l-product" name="lines[{{ $i }}][product_id]">
                                <option value="">— Hors catalogue —</option>
                                @foreach ($products as $p)
                                    <option value="{{ $p->id }}" data-price="{{ (float) $p->price }}" data-stock="{{ $p->is_service ? '' : $p->quantity }}" @selected(($row['product_id'] ?? '') == $p->id)>{{ $p->name }} ({{ $p->is_service ? 'service' : $p->quantity.' en stock' }})</option>
                                @endforeach
                            </select>
                        </td>
                        <td><input class="input l-label" name="lines[{{ $i }}][label]" value="{{ $row['label'] ?? '' }}" placeholder="Nom du produit">
                            @include('partials.field-error', ['name' => "lines.$i.label"])</td>
                        <td><input class="input l-qty right" type="number" min="1" name="lines[{{ $i }}][quantity]" value="{{ $row['quantity'] ?? 1 }}" required>
                            @include('partials.field-error', ['name' => "lines.$i.quantity"])</td>
                        <td><input class="input l-price right" type="number" min="0" step="1" name="lines[{{ $i }}][unit_price]" value="{{ $row['unit_price'] ?? '' }}" required>
                            @include('partials.field-error', ['name' => "lines.$i.unit_price"])</td>
                        <td class="num"><b class="l-total">0</b></td>
                        <td><button type="button" class="btn btn-sm btn-icon btn-danger l-remove" title="Retirer"><x-icon name="trash"/></button></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="total-box mt-2" style="font-size:18px;padding:16px 20px">
            <span>Montant total du crédit <span class="muted small" id="count"></span></span>
            <span id="grand-total">0 {{ $cur }}</span>
        </div>
        @if ($credit->exists && (float) $credit->amount_paid > 0)
            <p class="muted small">Déjà remboursé : {{ money($credit->amount_paid) }} — le nouveau montant ne peut pas être inférieur.</p>
        @endif

        <div class="form-actions">
            <button class="btn btn-dark"><x-icon name="check"/> Enregistrer le crédit</button>
            <a href="{{ $credit->exists ? route('credits.show', $credit) : route('credits.index') }}" class="btn">Annuler</a>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(() => {
    const tbody = document.querySelector('#lines tbody');
    const fmt = n => new Intl.NumberFormat('fr-FR').format(n) + ' {{ $cur }}';
    let index = {{ count($rows) }};

    const recalc = () => {
        let sum = 0, n = 0;
        tbody.querySelectorAll('tr.line').forEach(tr => {
            const q = +tr.querySelector('.l-qty').value || 0, p = +tr.querySelector('.l-price').value || 0;
            tr.querySelector('.l-total').textContent = fmt(q * p);
            sum += q * p; n += q;
            const opt = tr.querySelector('.l-product').selectedOptions[0];
            tr.querySelector('.l-qty').classList.toggle('is-invalid', !!(opt && opt.value && opt.dataset.stock !== '' && q > +opt.dataset.stock));
            tr.querySelector('.l-label').placeholder = opt && opt.value ? opt.textContent.replace(/\s\(.*\)$/, '') : 'Nom du produit';
        });
        document.getElementById('grand-total').textContent = fmt(sum);
        document.getElementById('count').textContent = '(' + n + ' article' + (n > 1 ? 's' : '') + ')';
        tbody.querySelectorAll('.l-remove').forEach(b => b.disabled = tbody.querySelectorAll('tr.line').length === 1);
    };

    tbody.addEventListener('input', recalc);
    tbody.addEventListener('change', e => {
        if (e.target.classList.contains('l-product')) {
            const opt = e.target.selectedOptions[0];
            if (opt && opt.value) e.target.closest('tr').querySelector('.l-price').value = opt.dataset.price;
        }
        recalc();
    });
    tbody.addEventListener('click', e => {
        const btn = e.target.closest('.l-remove');
        if (btn && tbody.querySelectorAll('tr.line').length > 1) { btn.closest('tr').remove(); recalc(); }
    });
    document.getElementById('add-line').addEventListener('click', () => {
        const tr = tbody.querySelector('tr.line').cloneNode(true);
        tr.querySelectorAll('[name]').forEach(el => {
            el.name = el.name.replace(/lines\[\d+\]/, 'lines[' + index + ']');
            if (el.tagName === 'SELECT') el.selectedIndex = 0; else el.value = el.classList.contains('l-qty') ? 1 : '';
            el.classList.remove('is-invalid');
        });
        tr.querySelectorAll('.error').forEach(el => el.remove());
        index++;
        tbody.appendChild(tr);
        recalc();
        tr.querySelector('.l-product').focus();
    });
    recalc();
})();
</script>
@endpush
