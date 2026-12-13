@extends('layouts.app')
@section('title', 'Crédits')
@section('content')
<div class="page-head">
    <div><h1>Crédits clients</h1><p>Sommes dues à la boutique et remboursements</p></div>
    <div class="tools">@can('manage')<a href="{{ route('credits.create') }}" class="btn btn-dark"><x-icon name="plus"/> Nouveau crédit</a>@endcan</div>
</div>
<div class="grid g-4 mb-2">
    <div class="card stat dark"><div class="label"><x-icon name="credit"/> Reste à encaisser</div><div class="value">{{ money($stats['total'] - $stats['paid']) }}</div></div>
    <div class="card stat"><div class="label"><x-icon name="arrow-up"/> Total accordé</div><div class="value">{{ money($stats['total']) }}</div></div>
    <div class="card stat"><div class="label"><x-icon name="check"/> Déjà remboursé</div><div class="value text-green">{{ money($stats['paid']) }}</div></div>
    <div class="card stat"><div class="label"><x-icon name="alert"/> En retard</div><div class="value {{ $stats['overdue'] ? 'text-red' : '' }}">{{ $stats['overdue'] }}</div><div class="sub">{{ $stats['open'] }} crédit(s) en cours</div></div>
</div>
<div class="card">
    <div class="filters mb-2">
        <div class="segmented">
            @foreach (['en-cours' => 'En cours', 'retard' => 'En retard', 'soldes' => 'Soldés', 'tous' => 'Tous'] as $k => $v)
                <a href="{{ route('credits.index', ['statut' => $k, 'q' => request('q')]) }}" class="{{ $status === $k ? 'on' : '' }}">{{ $v }}</a>
            @endforeach
        </div>
        <form method="GET" class="filters" style="margin-left:auto">
            <input type="hidden" name="statut" value="{{ $status }}">
            <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Nom du client…">
        </form>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Date</th><th>Client</th><th>Description</th><th>Échéance</th><th class="num">Montant</th><th class="num">Payé</th><th class="num">Reste</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            @forelse ($credits as $c)
                <tr>
                    <td class="nowrap muted">{{ $c->date->format('d/m/Y') }}</td>
                    <td><a href="{{ route('credits.show', $c) }}"><b>{{ $c->client_name }}</b></a>@if ($c->client_phone)<div class="muted small">{{ $c->client_phone }}</div>@endif</td>
                    <td>{{ $c->description ?: '—' }}</td>
                    <td class="nowrap">{{ $c->due_date?->format('d/m/Y') ?? '—' }}</td>
                    <td class="num">{{ money($c->amount) }}</td>
                    <td class="num text-green">{{ money($c->amount_paid) }}</td>
                    <td class="num"><b>{{ money($c->remaining()) }}</b></td>
                    <td>@include('partials.credit-status', ['credit' => $c])</td>
                    <td><div class="actions"><a href="{{ route('credits.show', $c) }}" class="btn btn-sm">Ouvrir</a></div></td>
                </tr>
            @empty
                <tr><td colspan="9" class="empty">Aucun crédit.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $credits->links() }}
</div>
@endsection
