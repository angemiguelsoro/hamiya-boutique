@extends('layouts.app')
@section('title', 'Utilisateurs')
@section('content')
<div class="page-head">
    <div><h1>Utilisateurs</h1><p>Super Admin : tout · Admin : saisie et modification · Voyeur : consultation seule</p></div>
    <div class="tools"><a href="{{ route('users.create') }}" class="btn btn-dark"><x-icon name="plus"/> Nouvel utilisateur</a></div>
</div>
<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Utilisateur</th><th>E-mail</th><th>Rôle</th><th>Statut</th><th>Créé le</th><th></th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                <tr>
                    <td><div class="prod"><span class="avatar sm">{{ $u->initials() }}</span><b>{{ $u->name }}</b> @if ($u->is(auth()->user()))<span class="chip chip-gray">Vous</span>@endif</div></td>
                    <td>{{ $u->email }}</td>
                    <td><span class="chip {{ ['super_admin' => 'chip-gold', 'admin' => 'chip-blue', 'viewer' => 'chip-gray'][$u->role] ?? 'chip-gray' }}">{{ $u->roleLabel() }}</span></td>
                    <td>@if ($u->is_active)<span class="chip chip-green">Actif</span>@else<span class="chip chip-red">Désactivé</span>@endif</td>
                    <td class="muted">{{ $u->created_at->format('d/m/Y') }}</td>
                    <td><div class="actions">
                        <a href="{{ route('users.edit', $u) }}" class="btn btn-sm btn-icon" title="Modifier"><x-icon name="edit"/></a>
                        @unless ($u->is(auth()->user()))@include('partials.delete', ['action' => route('users.destroy', $u), 'message' => 'Supprimer l\'utilisateur '.$u->name.' ?'])@endunless
                    </div></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
