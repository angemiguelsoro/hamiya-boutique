@extends('layouts.app')
@section('title', $item->exists ? 'Modifier la dépense fixe' : 'Nouvelle dépense fixe')
@section('content')
<div class="page-head">
    <div><h1>{{ $item->exists ? 'Modifier la dépense fixe' : 'Nouvelle dépense fixe' }}</h1><p>Comptée dans les sorties de chaque mois de la période</p></div>
    <div class="tools"><a href="{{ route('fixed-expenses.index') }}" class="btn"><x-icon name="back"/> Retour</a></div>
</div>
<form method="POST" action="{{ $item->exists ? route('fixed-expenses.update', $item) : route('fixed-expenses.store') }}" class="card form">
    @csrf @if ($item->exists) @method('PUT') @endif
    <div class="form-grid">
        <div class="field"><label>Libellé *</label><input class="input" name="label" value="{{ old('label', $item->label) }}" placeholder="Ex. Loyer boutique" required autofocus>@include('partials.field-error', ['name' => 'label'])</div>
        <div class="field"><label>Montant mensuel ({{ config('app.currency') }}) *</label><input class="input" type="number" min="0" step="1" name="amount" value="{{ old('amount', $item->exists ? (float) $item->amount : '') }}" required>@include('partials.field-error', ['name' => 'amount'])</div>
        <div class="field"><label>Catégorie</label>
            <input class="input" name="category" list="cats" value="{{ old('category', $item->category) }}">
            <datalist id="cats">@foreach ($categories as $c)<option value="{{ $c }}">@endforeach</datalist>
        </div>
        <div class="field"><label>Jour d'échéance</label><input class="input" type="number" min="1" max="31" name="due_day" value="{{ old('due_day', $item->due_day) }}" placeholder="Ex. 5">@include('partials.field-error', ['name' => 'due_day'])</div>
        <div class="field"><label>À partir du mois *</label><input class="input" type="month" name="start_date" value="{{ old('start_date', $item->start_date?->format('Y-m')) }}" required>@include('partials.field-error', ['name' => 'start_date'])</div>
        <div class="field"><label>Jusqu'au mois</label><input class="input" type="month" name="end_date" value="{{ old('end_date', $item->end_date?->format('Y-m')) }}"><span class="hint">Laisser vide si toujours en cours</span>@include('partials.field-error', ['name' => 'end_date'])</div>
        <div class="field full"><label>Note</label><input class="input" name="note" value="{{ old('note', $item->note) }}"></div>
    </div>
    <div class="form-actions"><button class="btn btn-dark"><x-icon name="check"/> Enregistrer</button><a href="{{ route('fixed-expenses.index') }}" class="btn">Annuler</a></div>
</form>
@endsection
