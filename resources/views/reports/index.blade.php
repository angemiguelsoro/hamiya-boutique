@extends('layouts.app')
@section('title', 'Comptabilité')
@section('content')
<div class="page-head">
    <div><h1>Comptabilité</h1><p>Entrées et sorties jour par jour — {{ $month->translatedFormat('F Y') }}</p></div>
    <div class="tools">
        @include('partials.month-picker', ['route' => 'reports.index'])
        <button onclick="window.print()" class="btn no-print"><x-icon name="print"/> Imprimer</button>
    </div>
</div>

<div class="grid g-4 mb-2">
    <div class="card stat"><div class="label"><x-icon name="cash"/> Espèces</div><div class="value text-green">{{ money($totals['especes']) }}</div><div class="sub">achats {{ money($totals['sales_especes']) }} + remb. {{ money($totals['especes'] - $totals['sales_especes']) }}</div></div>
    <div class="card stat"><div class="label"><x-icon name="credit"/> Mobile Money</div><div class="value" style="color:var(--blue)">{{ money($totals['mobile']) }}</div><div class="sub">achats {{ money($totals['sales_mobile']) }} + remb. {{ money($totals['mobile'] - $totals['sales_mobile']) }}</div></div>
    <div class="card stat"><div class="label"><x-icon name="arrow-down"/> Sorties</div><div class="value text-red">{{ money($totals['out']) }}</div><div class="sub">quotidiennes {{ money($totals['expenses']) }} + fixes {{ money($totals['fixed']) }}</div></div>
    <div class="card stat dark"><div class="label"><x-icon name="chart"/> Résultat net</div><div class="value" style="color:{{ $totals['balance'] < 0 ? '#ff8c7a' : '#7ee2b8' }}">{{ money($totals['balance']) }}</div><div class="sub">entrées {{ money($totals['in']) }} − sorties</div></div>
</div>

<div class="card mb-2">
    <div class="card-head"><h2><span class="ico-box"><x-icon name="calendar"/></span> Somme par jour</h2>
        <div class="tools no-print"><label class="check small"><input type="checkbox" id="hide-empty" checked> Masquer les jours sans mouvement</label></div></div>
    <div class="table-wrap">
        <table class="table" id="days">
            <thead><tr><th>Jour</th><th class="num">Espèces</th><th class="num">Mobile Money</th><th class="num">Total entrées</th><th class="num">Dépenses</th><th class="num">Solde du jour</th><th class="num">Cumul</th><th class="num muted">Ventes à crédit</th></tr></thead>
            <tbody>
            @foreach ($days as $d)
                @php $empty = ! $d['in'] && ! $d['out'] && ! $d['credit_sales']; @endphp
                <tr class="{{ $empty ? 'is-empty' : '' }}" @if ($d['date']->isToday()) style="outline:2px solid var(--gold-2);outline-offset:-2px" @endif>
                    <td class="nowrap"><a href="{{ route('purchases.index', ['jour' => $d['date']->toDateString()]) }}"><b>{{ $d['date']->format('d') }}</b> <span class="muted">{{ $d['date']->translatedFormat('D') }}</span></a></td>
                    <td class="num">{{ $d['especes'] ? money($d['especes'], false) : '—' }}</td>
                    <td class="num">{{ $d['mobile'] ? money($d['mobile'], false) : '—' }}</td>
                    <td class="num text-green"><b>{{ $d['in'] ? money($d['in'], false) : '—' }}</b></td>
                    <td class="num text-red"><b>{{ $d['out'] ? money($d['out'], false) : '—' }}</b></td>
                    <td class="num"><b class="{{ $d['balance'] < 0 ? 'text-red' : '' }}">{{ money($d['balance'], false) }}</b></td>
                    <td class="num muted">{{ money($d['cumul'], false) }}</td>
                    <td class="num muted">{{ $d['credit_sales'] ? money($d['credit_sales'], false) : '—' }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr><td>Total jours</td><td class="num">{{ money($totals['especes'], false) }}</td><td class="num">{{ money($totals['mobile'], false) }}</td><td class="num text-green">{{ money($totals['in'], false) }}</td><td class="num text-red">{{ money($totals['expenses'], false) }}</td><td class="num">{{ money($totals['in'] - $totals['expenses'], false) }}</td><td></td><td class="num">{{ money($totals['credit_sales'], false) }}</td></tr>
                <tr><td colspan="4">Dépenses fixes du mois</td><td class="num text-red">{{ money($totals['fixed'], false) }}</td><td class="num">− {{ money($totals['fixed'], false) }}</td><td colspan="2"></td></tr>
                <tr><td colspan="5">Résultat net du mois ({{ config('app.currency') }})</td><td class="num {{ $totals['balance'] < 0 ? 'text-red' : 'text-green' }}">{{ money($totals['balance'], false) }}</td><td colspan="2"></td></tr>
                <tr><td colspan="5">Épargne du mois (versements − retraits)</td><td class="num text-gold">− {{ money($totals['savings'], false) }}</td><td colspan="2"></td></tr>
                <tr><td colspan="5">Reste après épargne</td><td class="num {{ $totals['after_savings'] < 0 ? 'text-red' : '' }}">{{ money($totals['after_savings'], false) }}</td><td colspan="2"></td></tr>
            </tfoot>
        </table>
    </div>
    <p class="muted small" style="margin:12px 0 0">Espèces et Mobile Money incluent les achats payés et les remboursements de crédits reçus ce jour-là.</p>
</div>

<div class="card">
    <div class="card-head"><h2><span class="ico-box"><x-icon name="chart"/></span> Bilan de l'année {{ $month->year }}</h2></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Mois</th><th class="num">Achats (total)</th><th class="num">Espèces</th><th class="num">Mobile Money</th><th class="num">Entrées</th><th class="num">Dépenses</th><th class="num">Fixes</th><th class="num">Sorties</th><th class="num">Résultat</th></tr></thead>
            <tbody>
            @foreach ($year as $m)
                <tr @if ($m['month']->isSameMonth($month)) style="background:var(--gold-soft)" @endif>
                    <td><a href="{{ route('reports.index', ['mois' => $m['month']->format('Y-m')]) }}"><b>{{ ucfirst($m['month']->translatedFormat('F')) }}</b></a></td>
                    <td class="num">{{ money($m['sales'], false) }}</td>
                    <td class="num">{{ money($m['especes'], false) }}</td>
                    <td class="num">{{ money($m['mobile'], false) }}</td>
                    <td class="num text-green">{{ money($m['in'], false) }}</td>
                    <td class="num">{{ money($m['expenses'], false) }}</td>
                    <td class="num">{{ money($m['fixed'], false) }}</td>
                    <td class="num text-red">{{ money($m['out'], false) }}</td>
                    <td class="num"><b class="{{ $m['balance'] < 0 ? 'text-red' : 'text-green' }}">{{ money($m['balance'], false) }}</b></td>
                </tr>
            @endforeach
            </tbody>
            <tfoot><tr><td>Total {{ $month->year }}</td>
                <td class="num">{{ money(collect($year)->sum('sales'), false) }}</td><td class="num">{{ money(collect($year)->sum('especes'), false) }}</td><td class="num">{{ money(collect($year)->sum('mobile'), false) }}</td><td class="num">{{ money(collect($year)->sum('in'), false) }}</td>
                <td class="num">{{ money(collect($year)->sum('expenses'), false) }}</td><td class="num">{{ money(collect($year)->sum('fixed'), false) }}</td>
                <td class="num">{{ money(collect($year)->sum('out'), false) }}</td><td class="num">{{ money(collect($year)->sum('balance'), false) }}</td></tr></tfoot>
        </table>
    </div>
</div>
@endsection
@push('scripts')
<script>
    const cb = document.getElementById('hide-empty');
    const apply = () => document.querySelectorAll('#days tr.is-empty').forEach(r => r.hidden = cb.checked);
    cb.addEventListener('change', apply); apply();
</script>
@endpush
