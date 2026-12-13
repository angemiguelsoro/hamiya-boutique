@extends('layouts.app')
@section('title', $user->exists ? 'Modifier l\'utilisateur' : 'Nouvel utilisateur')
@section('content')
@php $self = $user->exists && $user->is(auth()->user()); @endphp
<div class="page-head">
    <div><h1>{{ $user->exists ? 'Modifier : '.$user->name : 'Nouvel utilisateur' }}</h1></div>
    <div class="tools"><a href="{{ route('users.index') }}" class="btn"><x-icon name="back"/> Retour</a></div>
</div>
<form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card form">
    @csrf @if ($user->exists) @method('PUT') @endif
    <div class="form-grid">
        <div class="field"><label>Nom complet *</label><input class="input" name="name" value="{{ old('name', $user->name) }}" required autofocus>@include('partials.field-error', ['name' => 'name'])</div>
        <div class="field"><label>E-mail *</label><input class="input" type="email" name="email" value="{{ old('email', $user->email) }}" required>@include('partials.field-error', ['name' => 'email'])</div>
        <div class="field"><label>Rôle *</label>
            <select class="input" name="role" @disabled($self)>
                @foreach (\App\Models\User::ROLES as $k => $v)<option value="{{ $k }}" @selected(old('role', $user->role) === $k)>{{ $v }}</option>@endforeach
            </select>
            @if ($self)<input type="hidden" name="role" value="{{ $user->role }}"><span class="hint">Vous ne pouvez pas modifier votre propre rôle.</span>@endif
            @include('partials.field-error', ['name' => 'role'])
        </div>
        <div class="field"><label>Statut</label>
            <label class="check" style="padding:10px 0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) @disabled($self)> Compte actif</label>
            @if ($self)<input type="hidden" name="is_active" value="1">@endif
        </div>
        <div class="field"><label>Mot de passe {{ $user->exists ? '' : '*' }}</label><input class="input" type="password" name="password" autocomplete="new-password" @required(! $user->exists)>
            <span class="hint">{{ $user->exists ? 'Laisser vide pour ne pas changer.' : '8 caractères minimum.' }}</span>@include('partials.field-error', ['name' => 'password'])</div>
        <div class="field"><label>Confirmation</label><input class="input" type="password" name="password_confirmation" autocomplete="new-password"></div>
    </div>
    <div class="form-actions"><button class="btn btn-dark"><x-icon name="check"/> Enregistrer</button><a href="{{ route('users.index') }}" class="btn">Annuler</a></div>
</form>
@endsection
