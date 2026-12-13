@extends('layouts.app')
@section('title', $saving->exists ? 'Modifier l\'épargne' : 'Nouveau versement')
@section('content')
<div class="page-head">
    <div><h1>{{ $saving->exists ? 'Modifier l\'opération' : 'Nouvelle opération d\'épargne' }}</h1><p>Un versement est retiré de la caisse ; un retrait y est remis.</p></div>
    <div class="tools"><a href="{{ route('savings.index') }}" class="btn"><x-icon name="back"/> Retour</a></div>
</div>
<form method="POST" action="{{ $saving->exists ? route('savings.update', $saving) : route('savings.store') }}" class="card form">
    @csrf @if ($saving->exists) @method('PUT') @endif
    <div class="form-grid">
        <div class="field"><label>Type *</label>
            <select class="input" name="type">
                @foreach (\App\Models\Saving::TYPES as $k => $v)<option value="{{ $k }}" @selected(old('type', $saving->type) === $k)>{{ $v }}</option>@endforeach
            </select>@include('partials.field-error', ['name' => 'type'])
        </div>
        <div class="field"><label>Date *</label><input class="input" type="date" name="date" value="{{ old('date', $saving->date?->format('Y-m-d')) }}" required>@include('partials.field-error', ['name' => 'date'])</div>
        <div class="field"><label>Montant ({{ config('app.currency') }}) *</label><input class="input" type="number" min="1" step="1" name="amount" value="{{ old('amount', $saving->exists ? (float) $saving->amount : '') }}" required autofocus>@include('partials.field-error', ['name' => 'amount'])</div>
        <div class="field"><label>Note</label><input class="input" name="note" value="{{ old('note', $saving->note) }}" placeholder="Ex. Épargne de décembre"></div>
    </div>
    <div class="form-actions"><button class="btn btn-dark"><x-icon name="check"/> Enregistrer</button><a href="{{ route('savings.index') }}" class="btn">Annuler</a></div>
</form>
@endsection
