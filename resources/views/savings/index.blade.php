@extends('layouts.app')
@section('title', 'Épargne')
@section('content')
<div class="page-head">
    <div><h1>Épargne</h1><p>L'argent mis de côté chaque mois (il sort de la caisse)</p></div>
    <div class="tools">
        <div class="filters">
            <a class="btn btn-icon" href="{{ route('savings.index', ['annee' => $year - 1]) }}" title="Année précédente"><x-icon name="chevron-left"/></a>
            <b style="padding:0 6px">{{ $year }}</b>
            <a class="btn btn-icon" href="{{ route('savings.index', ['annee' => $year + 1]) }}" title="Année suivante"><x-icon name="chevron-right"/></a>
        </div>
        @can('manage')<a href="{{ route('savings.create') }}" class="btn btn-dark"><x-icon name="plus"/> Nouveau versement</a>@endcan
    </div>
</div>

<div class="grid g-4 mb-2">
    <div class="card stat dark"><div class="label"><x-icon name="piggy"/> Épargne totale</div><div class="value">{{ money($balance) }}</div><div class="sub">versements − retraits</div></div>
    <div class="card stat"><div class="label"><x-icon name="calendar"/> Ce mois-ci</div><div class="value text-gold">{{ money($thisMonth) }}</div><div class="sub">{{ ucfirst(now()->translatedFormat('F Y')) }}</div></div>
    <div class="card stat"><div class="label"><x-icon name="arrow-up"/> Versé en {{ $year }}</div><div class="value text-green">{{ money($yearDeposits) }}</div></div>
    <div class="card stat"><div class="label"><x-icon name="arrow-down"/> Retiré en {{ $year }}</div><div class="value text-red">{{ money($yearWithdrawals) }}</div></div>
</div>

<div class="grid g-main">
    <div class="card">
        <div class="card-head"><h2><span class="ico-box"><x-icon name="cash"/></span> Opérations {{ $year }}</h2></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Date</th><th>Type</th><th>Note</th><th class="num">Montant</th><th></th></tr></thead>
                <tbody>
                @forelse ($items as $s)
                    <tr>
                        <td class="nowrap">{{ $s->date->format('d/m/Y') }}</td>
                        <td>@if ($s->type === 'retrait')<span class="chip chip-red">Retrait</span>@else<span class="chip chip-green">Versement</span>@endif</td>
                        <td>{{ $s->note ?: '—' }}</td>
                        <td class="num"><b class="{{ $s->type === 'retrait' ? 'text-red' : 'text-green' }}">{{ $s->type === 'retrait' ? '−' : '+' }} {{ money($s->amount) }}</b></td>
                        <td>@can('manage')<div class="actions">
                            <a href="{{ route('savings.edit', $s) }}" class="btn btn-sm btn-icon" title="Modifier"><x-icon name="edit"/></a>
                            @include('partials.delete', ['action' => route('savings.destroy', $s), 'message' => 'Supprimer cette opération d\'épargne ?'])
                        </div>@endcan</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Aucune opération en {{ $year }}.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card" style="align-self:start">
        <div class="card-head"><h2><span class="ico-box"><x-icon name="calendar"/></span> Par mois</h2></div>
        @foreach ($months as $m)
            @php $net = $m['depots'] - $m['retraits']; @endphp
            <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--line-2);{{ $m['month']->isSameMonth(now()) ? 'font-weight:700' : '' }}">
                <span>{{ ucfirst($m['month']->translatedFormat('F')) }}</span>
                <span class="{{ $net > 0 ? 'text-green' : ($net < 0 ? 'text-red' : 'muted') }}">{{ $net ? money($net) : '—' }}</span>
            </div>
        @endforeach
        <div class="total-box mt-2"><span>Net {{ $year }}</span><span>{{ money($yearDeposits - $yearWithdrawals) }}</span></div>
    </div>
</div>
@endsection
