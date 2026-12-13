@extends('layouts.app')
@section('title', 'Dépenses')
@section('content')
<div class="page-head">
    <div><h1>Dépenses du mois</h1><p>{{ ucfirst($month->translatedFormat('F Y')) }} — quotidiennes et fixes</p></div>
    <div class="tools">
        @include('partials.month-picker', ['route' => 'expenses.index'])
        @can('manage')<a href="{{ route('expenses.create') }}" class="btn btn-dark"><x-icon name="plus"/> Nouvelle dépense</a>@endcan
    </div>
</div>

<div class="grid g-3 mb-2">
    <div class="card stat dark"><div class="label"><x-icon name="wallet"/> Total des dépenses</div><div class="value">{{ money($total) }}</div><div class="sub">quotidiennes + fixes</div></div>
    <div class="card stat"><div class="label"><x-icon name="calendar"/> Dépenses quotidiennes</div><div class="value text-red">{{ money($daily) }}</div><div class="sub">{{ $byDay->count() }} jour(s)</div></div>
    <div class="card stat"><div class="label"><x-icon name="pin"/> Dépenses fixes</div><div class="value text-gold">{{ money($fixedTotal) }}</div><div class="sub">{{ $fixed->count() }} charge(s)</div></div>
</div>

<div class="grid g-main">
    <div class="card">
        <div class="card-head"><h2><span class="ico-box"><x-icon name="calendar"/></span> Dépenses par jour</h2>
            <div class="tools">
                <form method="GET" class="filters">
                    <input type="hidden" name="mois" value="{{ $month->format('Y-m') }}">
                    <select class="input" name="categorie" onchange="this.form.submit()">
                        <option value="">Toutes catégories</option>
                        @foreach ($categories as $c)<option @selected(request('categorie') === $c)>{{ $c }}</option>@endforeach
                    </select>
                </form>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Libellé</th><th>Catégorie</th><th class="num">Montant</th><th></th></tr></thead>
                <tbody>
                @forelse ($byDay as $day => $items)
                    <tr class="day-row"><td colspan="2">{{ ucfirst(\Carbon\Carbon::parse($day)->translatedFormat('l d F')) }}</td><td class="num">{{ money($items->sum('amount')) }}</td><td></td></tr>
                    @foreach ($items as $e)
                        <tr>
                            <td><b>{{ $e->label }}</b>@if ($e->note)<div class="muted small">{{ $e->note }}</div>@endif</td>
                            <td>@if ($e->category)<span class="chip chip-gray">{{ $e->category }}</span>@else — @endif</td>
                            <td class="num">{{ money($e->amount) }}</td>
                            <td>@can('manage')<div class="actions">
                                <a href="{{ route('expenses.edit', $e) }}" class="btn btn-sm btn-icon" title="Modifier"><x-icon name="edit"/></a>
                                @include('partials.delete', ['action' => route('expenses.destroy', $e), 'message' => 'Supprimer cette dépense ?'])
                            </div>@endcan</td>
                        </tr>
                    @endforeach
                @empty
                    <tr><td colspan="4" class="empty">Aucune dépense quotidienne ce mois-ci.</td></tr>
                @endforelse
                </tbody>
                <tfoot><tr><td colspan="2">Sous-total quotidien</td><td class="num">{{ money($daily) }}</td><td></td></tr></tfoot>
            </table>
        </div>
    </div>

    <div class="grid" style="align-content:start">
        <div class="card">
            <div class="card-head"><h2><span class="ico-box"><x-icon name="pin"/></span> Dépenses fixes</h2><div class="tools"><a href="{{ route('fixed-expenses.index') }}" class="btn btn-sm">Gérer</a></div></div>
            @forelse ($fixed as $f)
                <div style="display:flex;justify-content:space-between;padding:9px 0;border-bottom:1px solid var(--line-2)">
                    <div><b>{{ $f->label }}</b><div class="muted small">{{ $f->category ?: 'Fixe' }}@if ($f->due_day) · le {{ $f->due_day }}@endif</div></div>
                    <b class="nowrap">{{ money($f->amount) }}</b>
                </div>
            @empty
                <div class="muted small center" style="padding:12px">Aucune dépense fixe pour ce mois.</div>
            @endforelse
            <div class="total-box mt-2"><span>Sous-total fixes</span><span>{{ money($fixedTotal) }}</span></div>
        </div>
        <div class="card">
            <div class="card-head"><h2><span class="ico-box"><x-icon name="chart"/></span> Par catégorie</h2></div>
            @forelse ($byCategory as $cat => $sum)
                <div class="bar-row">
                    <div class="top"><span>{{ $cat }}</span><span>{{ money($sum) }}</span></div>
                    <div class="bar"><i style="width:{{ $daily > 0 ? round($sum / $daily * 100) : 0 }}%;background-color:var(--gold)"></i></div>
                </div>
            @empty
                <div class="muted small center">—</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
