@extends('layouts.app')
@section('title', 'Mon profil')
@section('content')
<div class="page-head"><div><h1>Mon profil</h1><p>Rôle : {{ $user->roleLabel() }}</p></div></div>
<form method="POST" action="{{ route('profile.update') }}" class="card form">
    @csrf @method('PUT')
    <div class="form-grid">
        <div class="field"><label>Nom complet</label><input class="input" name="name" value="{{ old('name', $user->name) }}" required>@include('partials.field-error', ['name' => 'name'])</div>
        <div class="field"><label>E-mail</label><input class="input" type="email" name="email" value="{{ old('email', $user->email) }}" required>@include('partials.field-error', ['name' => 'email'])</div>
        <div class="field full"><h3 class="mt-1" style="font-size:15px">Changer le mot de passe</h3><span class="hint">Laissez vide pour conserver le mot de passe actuel.</span></div>
        <div class="field full"><label>Mot de passe actuel</label><input class="input" type="password" name="current_password" autocomplete="current-password">@include('partials.field-error', ['name' => 'current_password'])</div>
        <div class="field"><label>Nouveau mot de passe</label><input class="input" type="password" name="password" autocomplete="new-password">@include('partials.field-error', ['name' => 'password'])</div>
        <div class="field"><label>Confirmation</label><input class="input" type="password" name="password_confirmation" autocomplete="new-password"></div>
    </div>
    <div class="form-actions"><button class="btn btn-dark"><x-icon name="check"/> Enregistrer</button></div>
</form>
@endsection
