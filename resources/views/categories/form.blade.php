@extends('layouts.app')
@section('title', $category->exists ? 'Modifier la catégorie' : 'Nouvelle catégorie')
@section('content')
<div class="page-head">
    <div><h1>{{ $category->exists ? 'Modifier la catégorie' : 'Nouvelle catégorie' }}</h1></div>
    <div class="tools"><a href="{{ route('categories.index') }}" class="btn"><x-icon name="back"/> Retour</a></div>
</div>
<form method="POST" action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}" class="card form">
    @csrf @if ($category->exists) @method('PUT') @endif
    <div class="form-grid">
        <div class="field full"><label>Nom *</label><input class="input" name="name" value="{{ old('name', $category->name) }}" placeholder="Ex. Robes, Sacs, Bijoux…" required autofocus>@include('partials.field-error', ['name' => 'name'])</div>
        <div class="field full"><label>Description</label><textarea class="input" name="description">{{ old('description', $category->description) }}</textarea>@include('partials.field-error', ['name' => 'description'])</div>
    </div>
    <div class="form-actions"><button class="btn btn-dark"><x-icon name="check"/> Enregistrer</button><a href="{{ route('categories.index') }}" class="btn">Annuler</a></div>
</form>
@endsection
