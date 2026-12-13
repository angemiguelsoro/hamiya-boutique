@extends('layouts.app')
@section('title', $expense->exists ? 'Modifier la dépense' : 'Nouvelle dépense')
@section('content')
<div class="page-head">
    <div><h1>{{ $expense->exists ? 'Modifier la dépense' : 'Nouvelle dépense' }}</h1><p>Dépense quotidienne (sortie d'argent)</p></div>
    <div class="tools"><a href="{{ route('expenses.index') }}" class="btn"><x-icon name="back"/> Retour</a></div>
</div>
<form method="POST" action="{{ $expense->exists ? route('expenses.update', $expense) : route('expenses.store') }}" class="card form">
    @csrf @if ($expense->exists) @method('PUT') @endif
    <div class="form-grid">
        <div class="field"><label>Date *</label><input class="input" type="date" name="date" value="{{ old('date', $expense->date?->format('Y-m-d')) }}" required>@include('partials.field-error', ['name' => 'date'])</div>
        <div class="field"><label>Montant ({{ config('app.currency') }}) *</label><input class="input" type="number" min="0" step="1" name="amount" value="{{ old('amount', $expense->exists ? (float) $expense->amount : '') }}" required>@include('partials.field-error', ['name' => 'amount'])</div>
        <div class="field full"><label>Libellé *</label><input class="input" name="label" value="{{ old('label', $expense->label) }}" placeholder="Ex. Transport marchandises" required autofocus>@include('partials.field-error', ['name' => 'label'])</div>
        <div class="field"><label>Catégorie</label>
            <input class="input" name="category" list="cats" value="{{ old('category', $expense->category) }}" placeholder="Choisir ou saisir">
            <datalist id="cats">@foreach ($categories as $c)<option value="{{ $c }}">@endforeach</datalist>
        </div>
        <div class="field"><label>Note</label><input class="input" name="note" value="{{ old('note', $expense->note) }}"></div>
    </div>
    <div class="form-actions"><button class="btn btn-dark"><x-icon name="check"/> Enregistrer</button><a href="{{ route('expenses.index') }}" class="btn">Annuler</a></div>
</form>
@endsection
