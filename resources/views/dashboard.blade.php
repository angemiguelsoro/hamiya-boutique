@extends('layouts.app')
@section('title', 'Tableau de bord')
@section('content')
@php
    $diff = $totals['balance'] - $lastMonth['balance'];
    $maxOut = max($totals['out'], 1);
@endphp

<div class="page-head">
    <div>
        <h1>Tableau de bord</h1>
        <p>{{ ucfirst(now()->translatedFormat('l d F Y')) }}</p>
    </div>
    <div class="tools">
        @can('manage')
            <a href="{{ route('expenses.create') }}" class="btn"><x-icon name="wallet"/> Dépense</a>
            <a href="{{ route('credits.create') }}" class="btn"><x-icon name="credit"/> Crédit</a>
        @endcan
        <a href="{{ route('reports.index') }}" class="btn btn-gold"><x-icon name="chart"/> Comptabilité</a>
    </div>
</div>

{{-- Caisse et épargne --}}
<div class="grid g-cash mb-2" id="caisse">
    <div class="card stat dark" style="background:linear-gradient(135deg,#18181b 0,#2b2620 100%)">
        <div class="label"><x-icon name="safe"/> Caisse actuelle</div>
        <div class="value" style="font-size:36px;color:{{ $cashBox['balance'] < 0 ? '#ff8c7a' : '#fff' }}">{{ money($cashBox['balance']) }}</div>
        <div style="display:flex;flex-wrap:wrap;gap:10px 28px;margin-top:10px;font-size:12.5px">
            <div><span class="muted" style="color:#b9b9c0">Espèces encaissées</span><br><b style="color:#7ee2b8">{{ money($cashBox['especes']) }}</b></div>
            <div><span style="color:#b9b9c0">Mobile Money encaissé</span><br><b style="color:#9db8ff">{{ money($cashBox['mobile']) }}</b></div>
            <div><span style="color:#b9b9c0">− Dépenses</span><br><b style="color:#ff8c7a">{{ money($cashBox['expenses'] + $cashBox['fixed']) }}</b></div>
            <div><span style="color:#b9b9c0">− Épargne</span><br><b style="color:#e8c77a">{{ money($cashBox['savings']) }}</b></div>
        </div>
    </div>
    <div class="card stat" style="background:var(--gold-soft);border-color:#f0e1bb">
        <div class="label" style="color:#8a6720"><x-icon name="piggy"/> Épargne</div>
        <span class="chip chip-gold" style="background:#fff">Total</span>
        <div class="value" style="font-size:30px;color:#7a5b17">{{ money($cashBox['savings']) }}</div>
        <div class="sub" style="color:#8a6720">Versé ce mois-ci : <b>{{ money($savingsMonth) }}</b></div>
        <div class="actions mt-2" style="justify-content:flex-start">@can('manage')<a href="{{ route('savings.create') }}" class="btn btn-sm btn-gold"><x-icon name="plus"/> Mettre de côté</a>@endcan<a href="{{ route('savings.index') }}" class="btn btn-sm">Voir</a></div>
    </div>
</div>

{{-- Indicateurs --}}
<div class="grid g-4">
    <div class="card stat dark">
        <div class="label"><x-icon name="cart"/> Achats du jour</div>
        <div class="value">{{ money($today['sales']) }}</div>
        <div class="sub">Espèces {{ money($today['especes']) }} · Mobile {{ money($today['mobile']) }}</div>
    </div>
    <div class="card stat">
        <div class="label"><x-icon name="arrow-up"/> Achats du mois</div>
        <span class="chip chip-green">{{ ucfirst($month->translatedFormat('F')) }}</span>
        <div class="value">{{ money($totals['sales']) }}</div>
        <div class="sub">espèces {{ money($totals['sales_especes']) }} · mobile {{ money($totals['sales_mobile']) }} · crédit {{ money($totals['credit_sales']) }}</div>
    </div>
    <div class="card stat">
        <div class="label"><x-icon name="wallet"/> Dépenses du mois</div>
        <span class="chip chip-red">Sorties</span>
        <div class="value">{{ money($totals['out']) }}</div>
        <div class="sub">quotidiennes {{ money($totals['expenses']) }} · fixes {{ money($totals['fixed']) }}</div>
    </div>
    <div class="card stat">
        <div class="label"><x-icon name="credit"/> Crédits en cours</div>
        <span class="chip chip-orange">{{ $openCreditsCount }} client(s)</span>
        <div class="value">{{ money($outstanding) }}</div>
        <div class="sub">reste à encaisser</div>
    </div>
</div>

<div class="grid g-main mt-3">
    {{-- Vue d'ensemble --}}
    <div class="card hero">
        <div class="card-head">
            <h2><span class="ico-box"><x-icon name="chart"/></span> Vue d'ensemble — {{ $month->translatedFormat('F Y') }}</h2>
            <div class="tools"><a href="{{ route('reports.index') }}" class="btn btn-sm">Détail par jour</a></div>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:24px;align-items:flex-end">
            <div>
                <div class="muted small">Solde du mois (entrées − sorties)</div>
                <div class="big {{ $totals['balance'] < 0 ? 'text-red' : '' }}">{{ money($totals['balance']) }}</div>
                <div class="small mt-1">
                    <span class="{{ $diff >= 0 ? 'text-green' : 'text-red' }}" style="font-weight:700">{{ $diff >= 0 ? '+' : '' }}{{ money($diff) }}</span>
                    <span class="muted">comparé au mois dernier</span>
                </div>
            </div>
            <div style="margin-left:auto;display:flex;gap:18px">
                <div><div class="muted small">Total entrées</div><b class="text-green">{{ money($totals['in']) }}</b></div>
                <div><div class="muted small">Total sorties</div><b class="text-red">{{ money($totals['out']) }}</b></div>
            </div>
        </div>
        <div style="height:280px;margin-top:18px"><canvas id="chart"></canvas></div>
    </div>

    <div class="grid" style="align-content:start">
        <div class="card" id="alertes">
            <div class="card-head"><h2><x-icon name="alert" class="svg text-red"/> Alertes</h2></div>
            @forelse ($overdueCredits as $c)
                <a href="{{ route('credits.show', $c) }}" class="alert-item">
                    <x-icon name="alert"/>
                    <div><b>Crédit en retard — {{ $c->client_name }}</b><span>Reste {{ money($c->remaining()) }} · échéance {{ $c->due_date->format('d/m/Y') }}</span></div>
                </a>
            @empty @endforelse
            @foreach ($lowStock as $p)
                <a href="{{ route('products.show', $p) }}" class="alert-item warn">
                    <x-icon name="box"/>
                    <div><b>Stock faible — {{ $p->name }}</b><span>{{ $p->quantity }} restant(s) · seuil {{ $p->alert_quantity }}</span></div>
                </a>
            @endforeach
            @if ($overdueCredits->isEmpty() && $lowStock->isEmpty())
                <div class="muted center small" style="padding:14px">Aucune alerte. Tout va bien ✨</div>
            @endif
        </div>

        <div class="card">
            <div class="card-head"><h2><span class="ico-box"><x-icon name="wallet"/></span> Répartition des sorties</h2></div>
            <div class="bar-row">
                <div class="top"><span>Dépenses quotidiennes</span><span>{{ money($totals['expenses']) }}</span></div>
                <div class="bar"><i style="width:{{ round($totals['expenses'] / $maxOut * 100) }}%;background-color:var(--red)"></i></div>
            </div>
            <div class="bar-row">
                <div class="top"><span>Dépenses fixes</span><span>{{ money($totals['fixed']) }}</span></div>
                <div class="bar"><i style="width:{{ round($totals['fixed'] / $maxOut * 100) }}%;background-color:var(--orange)"></i></div>
            </div>
            <div class="bar-row">
                <div class="top"><span>Valeur du stock ({{ $productsCount }} produits)</span><span>{{ money($stockValue) }}</span></div>
                <div class="bar"><i style="width:100%;background-color:var(--blue)"></i></div>
            </div>
        </div>
    </div>
</div>

@can('manage-users')
<div class="card mt-3">
    <div class="card-head">
        <h2><span class="ico-box"><x-icon name="history"/></span> Activité récente</h2>
        <div class="tools"><a href="{{ route('activity.index') }}" class="btn btn-sm btn-dark">Journal complet</a></div>
    </div>
    @forelse ($recentActivity as $log)
        <div style="display:flex;gap:12px;align-items:center;padding:9px 0;border-bottom:1px solid var(--line-2)">
            <span class="chip {{ ['created' => 'chip-green', 'updated' => 'chip-blue', 'deleted' => 'chip-red'][$log->action] ?? 'chip-gray' }}" style="min-width:96px;justify-content:center">{{ $log->actionLabel() }}</span>
            <div style="flex:1;min-width:0"><b>{{ $log->subjectLabel() }}</b> · {{ $log->subject_label }}</div>
            <div class="muted small nowrap">{{ $log->user_name }} · {{ $log->created_at->format('d/m H:i') }}</div>
        </div>
    @empty
        <div class="muted small center" style="padding:12px">Aucune activité pour le moment.</div>
    @endforelse
</div>
@endcan

<div class="grid g-main mt-3">
    <div class="card">
        <div class="card-head">
            <h2><span class="ico-box"><x-icon name="cart"/></span> Achats récents</h2>
            <div class="tools"><a href="{{ route('purchases.index') }}" class="btn btn-sm btn-dark">Tout voir</a></div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Date</th><th>Article</th><th>Client</th><th class="num">Qté</th><th class="num">Total</th><th>Paiement</th></tr></thead>
                <tbody>
                @forelse ($recentPurchases as $p)
                    <tr>
                        <td class="nowrap muted">{{ $p->date->format('d/m/Y') }}</td>
                        <td><b>{{ $p->label }}</b></td>
                        <td>{{ $p->client_name ?: '—' }}</td>
                        <td class="num">{{ $p->quantity }}</td>
                        <td class="num"><b>{{ money($p->total) }}</b></td>
                        <td>@include('partials.payment-chip', ['mode' => $p->payment_mode])</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Aucun achat enregistré pour le moment.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2><span class="ico-box"><x-icon name="pin"/></span> Dépenses fixes du mois</h2>
            <div class="tools"><a href="{{ route('fixed-expenses.index') }}" class="btn btn-sm">Gérer</a></div>
        </div>
        @forelse ($fixedExpenses as $f)
            <div style="display:flex;justify-content:space-between;padding:9px 0;border-bottom:1px solid var(--line-2)">
                <div><b>{{ $f->label }}</b><div class="muted small">{{ $f->category ?: 'Fixe' }}@if ($f->due_day) · le {{ $f->due_day }}@endif</div></div>
                <b class="nowrap">{{ money($f->amount) }}</b>
            </div>
        @empty
            <div class="muted small center" style="padding:14px">Aucune dépense fixe définie.</div>
        @endforelse
        <div class="total-box mt-2"><span>Total fixes</span><span>{{ money($totals['fixed']) }}</span></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    const data = @json($chart);
    new Chart(document.getElementById('chart'), {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [
                { label: 'Entrées', data: data.in, backgroundColor: '#14a36f', borderRadius: 6, maxBarThickness: 14 },
                { label: 'Sorties', data: data.out, backgroundColor: '#e04f3a', borderRadius: 6, maxBarThickness: 14 },
            ]
        },
        options: {
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'top', align: 'end', labels: { usePointStyle: true, boxWidth: 8 } },
                tooltip: { backgroundColor: '#18181b', padding: 12, cornerRadius: 10,
                    callbacks: { title: i => 'Jour ' + i[0].label, label: c => ' ' + c.dataset.label + ' : ' + new Intl.NumberFormat('fr-FR').format(c.raw) + ' {{ config('app.currency') }}' } }
            },
            scales: {
                x: { grid: { display: false } },
                y: { grid: { color: 'rgba(0,0,0,.05)' }, ticks: { callback: v => new Intl.NumberFormat('fr-FR', { notation: 'compact' }).format(v) } }
            }
        }
    });
</script>
@endpush
