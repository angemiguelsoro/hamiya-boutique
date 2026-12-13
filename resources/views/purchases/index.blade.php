@extends('layouts.app')
@section('title', 'Achats')
@section('content')
@php
    $period = $day ? ucfirst($day->translatedFormat('l d F Y')) : ucfirst($month->translatedFormat('F Y'));
    $base = $day ? ['jour' => $day->toDateString()] : ['mois' => $month->format('Y-m')];
@endphp
<div class="page-head">
    <div><h1>Achats</h1><p>Achats des clients — {{ $period }}</p></div>
    <div class="tools">
        @can('manage')<a href="{{ route('purchases.create') }}" class="btn btn-dark"><x-icon name="plus"/> Nouvel achat</a>@endcan
    </div>
</div>

{{-- Choix de la période : un jour précis ou un mois --}}
<div class="card mb-2">
    <div class="filters">
        <div class="segmented">
            <a href="{{ route('purchases.index', ['jour' => now()->toDateString()]) }}" class="{{ $day ? 'on' : '' }}">Par jour</a>
            <a href="{{ route('purchases.index', ['mois' => $month->format('Y-m')]) }}" class="{{ $day ? '' : 'on' }}">Par mois</a>
        </div>
        @if ($day)
            <a class="btn btn-icon" href="{{ route('purchases.index', ['jour' => $day->copy()->subDay()->toDateString()]) }}" title="Jour précédent"><x-icon name="chevron-left"/></a>
            <form method="GET" action="{{ route('purchases.index') }}">
                <input class="input" type="date" name="jour" value="{{ $day->toDateString() }}" onchange="this.form.submit()">
            </form>
            <a class="btn btn-icon" href="{{ route('purchases.index', ['jour' => $day->copy()->addDay()->toDateString()]) }}" title="Jour suivant"><x-icon name="chevron-right"/></a>
            @unless ($day->isToday())<a class="btn btn-sm" href="{{ route('purchases.index', ['jour' => now()->toDateString()]) }}">Aujourd'hui</a>@endunless
        @else
            @include('partials.month-picker', ['route' => 'purchases.index'])
            <form method="GET" action="{{ route('purchases.index') }}" class="filters" style="margin-left:auto">
                <label class="small muted">Consulter une date :</label>
                <input class="input" type="date" name="jour" onchange="this.form.submit()">
            </form>
        @endif
    </div>
</div>

<div class="grid g-4 mb-2">
    <div class="card stat dark"><div class="label"><x-icon name="cart"/> {{ $day ? 'Total du jour' : 'Total du mois' }}</div><div class="value">{{ money($total) }}</div><div class="sub">{{ $count }} achat(s)</div></div>
    <div class="card stat"><div class="label"><x-icon name="cash"/> Espèces</div><div class="value text-green">{{ money($especes) }}</div><div class="sub">encaissé en liquide</div></div>
    <div class="card stat"><div class="label"><x-icon name="credit"/> Mobile Money</div><div class="value" style="color:var(--blue)">{{ money($mobile) }}</div><div class="sub">encaissé par mobile</div></div>
    <div class="card stat"><div class="label"><x-icon name="calendar"/> À crédit</div><div class="value text-gold">{{ money($credit) }}</div><div class="sub">non encaissé</div></div>
</div>

@unless ($day)
    {{-- Somme des achats quotidiens --}}
    <div class="card mb-2">
        <div class="card-head"><h2><span class="ico-box"><x-icon name="calendar"/></span> Achats quotidiens</h2><div class="tools muted small">Cliquez sur un jour pour le détail</div></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Jour</th><th class="num">Nb</th><th class="num">Espèces</th><th class="num">Mobile Money</th><th class="num">Crédit</th><th class="num">Total du jour</th></tr></thead>
                <tbody>
                @forelse ($daily as $d)
                    <tr>
                        <td><a href="{{ route('purchases.index', ['jour' => $d['date']->toDateString()]) }}"><b>{{ ucfirst($d['date']->translatedFormat('l d F')) }}</b></a></td>
                        <td class="num">{{ $d['count'] }}</td>
                        <td class="num">{{ $d['especes'] ? money($d['especes'], false) : '—' }}</td>
                        <td class="num">{{ $d['mobile'] ? money($d['mobile'], false) : '—' }}</td>
                        <td class="num">{{ $d['credit'] ? money($d['credit'], false) : '—' }}</td>
                        <td class="num"><b>{{ money($d['total']) }}</b></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Aucun achat ce mois-ci.</td></tr>
                @endforelse
                </tbody>
                @if ($count)
                    <tfoot><tr><td>Total du mois</td><td class="num">{{ $count }}</td><td class="num">{{ money($especes, false) }}</td><td class="num">{{ money($mobile, false) }}</td><td class="num">{{ money($credit, false) }}</td><td class="num">{{ money($total) }}</td></tr></tfoot>
                @endif
            </table>
        </div>
    </div>
@endunless

<div class="card">
    <div class="card-head">
        <h2><span class="ico-box"><x-icon name="cart"/></span> Détail des achats</h2>
        <div class="tools">
            <div class="segmented">
                <a href="{{ route('purchases.index', $base) }}" class="{{ ! request('mode') ? 'on' : '' }}">Tous</a>
                @foreach (\App\Models\Purchase::MODES as $k => $v)
                    <a href="{{ route('purchases.index', $base + ['mode' => $k]) }}" class="{{ request('mode') === $k ? 'on' : '' }}">{{ $v }}</a>
                @endforeach
            </div>
        </div>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Article</th><th>Client</th><th class="num">Qté</th><th class="num">Prix unit.</th><th class="num">Total</th><th>Paiement</th><th></th></tr></thead>
            <tbody>
            @forelse ($byDay as $date => $items)
                @unless ($day)
                    <tr class="day-row">
                        <td colspan="4">{{ ucfirst(\Carbon\Carbon::parse($date)->translatedFormat('l d F')) }}</td>
                        <td class="num">{{ money($items->sum('total')) }}</td><td colspan="2" class="muted small">{{ $items->count() }} achat(s)</td>
                    </tr>
                @endunless
                @foreach ($items as $p)
                    <tr>
                        <td><b>{{ $p->label }}</b>@if ($p->note)<div class="muted small">{{ $p->note }}</div>@endif</td>
                        <td>{{ $p->client_name ?: '—' }}</td>
                        <td class="num">{{ $p->quantity }}</td>
                        <td class="num">{{ money($p->unit_price) }}</td>
                        <td class="num"><b>{{ money($p->total) }}</b></td>
                        <td>
                            @if ($p->payment_mode === 'credit' && $p->credit)
                                <a href="{{ route('credits.show', $p->credit) }}" class="chip chip-orange">Crédit · {{ $p->credit->status() }}</a>
                            @else
                                @include('partials.payment-chip', ['mode' => $p->payment_mode])
                            @endif
                        </td>
                        <td>
                            @can('manage')
                                <div class="actions">
                                    <a href="{{ route('purchases.edit', $p) }}" class="btn btn-sm btn-icon" title="Modifier"><x-icon name="edit"/></a>
                                    @include('partials.delete', ['action' => route('purchases.destroy', $p), 'message' => 'Supprimer cet achat ? Le stock sera restauré.'])
                                </div>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            @empty
                <tr><td colspan="7" class="empty">Aucun achat {{ $day ? 'ce jour-là' : 'ce mois-ci' }}.</td></tr>
            @endforelse
            </tbody>
            @if ($byDay->isNotEmpty())
                <tfoot><tr><td colspan="4">Total {{ request('mode') ? '('.(\App\Models\Purchase::MODES[request('mode')] ?? '').')' : '' }}</td><td class="num">{{ money($byDay->flatten()->sum('total')) }}</td><td colspan="2"></td></tr></tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
