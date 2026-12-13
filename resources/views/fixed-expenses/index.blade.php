@extends('layouts.app')
@section('title', 'Dépenses fixes')
@section('content')
<div class="page-head">
    <div><h1>Dépenses fixes</h1><p>Charges mensuelles comptées automatiquement chaque mois</p></div>
    <div class="tools">@can('manage')<a href="{{ route('fixed-expenses.create') }}" class="btn btn-dark"><x-icon name="plus"/> Nouvelle dépense fixe</a>@endcan</div>
</div>
<div class="grid g-3 mb-2">
    <div class="card stat dark"><div class="label"><x-icon name="pin"/> Total ce mois</div><div class="value">{{ money($monthlyTotal) }}</div><div class="sub">{{ ucfirst(now()->translatedFormat('F Y')) }}</div></div>
</div>
<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Libellé</th><th>Catégorie</th><th>Jour</th><th>Période</th><th>Statut</th><th class="num">Montant / mois</th><th></th></tr></thead>
            <tbody>
            @forelse ($items as $f)
                <tr>
                    <td><b>{{ $f->label }}</b>@if ($f->note)<div class="muted small">{{ $f->note }}</div>@endif</td>
                    <td>{{ $f->category ?: '—' }}</td>
                    <td>{{ $f->due_day ? 'le '.$f->due_day : '—' }}</td>
                    <td class="nowrap">depuis {{ $f->start_date->translatedFormat('M Y') }}@if ($f->end_date) → {{ $f->end_date->translatedFormat('M Y') }}@endif</td>
                    <td>@if ($f->isActive())<span class="chip chip-green">Active</span>@else<span class="chip chip-gray">Terminée</span>@endif</td>
                    <td class="num"><b>{{ money($f->amount) }}</b></td>
                    <td>@can('manage')<div class="actions">
                        <a href="{{ route('fixed-expenses.edit', $f) }}" class="btn btn-sm btn-icon" title="Modifier"><x-icon name="edit"/></a>
                        @include('partials.delete', ['action' => route('fixed-expenses.destroy', $f), 'message' => 'Supprimer « '.$f->label.' » ? Elle disparaîtra aussi des mois passés. Pour l\'arrêter seulement, renseignez un mois de fin.'])
                    </div>@endcan</td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">Aucune dépense fixe. Ajoutez le loyer, l'électricité, les salaires…</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
