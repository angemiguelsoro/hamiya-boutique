@extends('layouts.app')
@section('title', 'Journal des activités')
@section('content')
@php
    $actionChip = ['created' => 'chip-green', 'updated' => 'chip-blue', 'deleted' => 'chip-red'];
    $roleChip = ['super_admin' => 'chip-gold', 'admin' => 'chip-blue', 'viewer' => 'chip-gray'];
@endphp
<div class="page-head">
    <div><h1>Journal des activités</h1><p>Tous les ajouts, modifications et suppressions, avec la date, l'heure et l'auteur</p></div>
</div>

<div class="grid g-3 mb-2">
    <div class="card stat"><div class="label"><x-icon name="plus"/> Ajouts aujourd'hui</div><div class="value text-green">{{ $todayCounts['created'] ?? 0 }}</div></div>
    <div class="card stat"><div class="label"><x-icon name="edit"/> Modifications aujourd'hui</div><div class="value" style="color:var(--blue)">{{ $todayCounts['updated'] ?? 0 }}</div></div>
    <div class="card stat"><div class="label"><x-icon name="trash"/> Suppressions aujourd'hui</div><div class="value text-red">{{ $todayCounts['deleted'] ?? 0 }}</div></div>
</div>

<div class="card">
    <form method="GET" class="filters mb-2">
        @if ($day)
            <a class="btn btn-icon" href="{{ route('activity.index', request()->except('jour', 'page') + ['jour' => $day->copy()->subDay()->toDateString()]) }}" title="Jour précédent"><x-icon name="chevron-left"/></a>
        @endif
        <input class="input" type="date" name="jour" value="{{ $day?->toDateString() }}" onchange="this.form.submit()" title="Choisir un jour">
        @if ($day)
            <a class="btn btn-icon" href="{{ route('activity.index', request()->except('jour', 'page') + ['jour' => $day->copy()->addDay()->toDateString()]) }}" title="Jour suivant"><x-icon name="chevron-right"/></a>
        @endif
        <select class="input" name="utilisateur" onchange="this.form.submit()">
            <option value="">Tous les utilisateurs</option>
            @foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('utilisateur') == $u->id)>{{ $u->name }} ({{ $u->roleLabel() }})</option>@endforeach
        </select>
        <select class="input" name="action" onchange="this.form.submit()">
            <option value="">Toutes les actions</option>
            @foreach (\App\Models\ActivityLog::ACTIONS as $k => $v)<option value="{{ $k }}" @selected(request('action') === $k)>{{ $v }}</option>@endforeach
        </select>
        <select class="input" name="element" onchange="this.form.submit()">
            <option value="">Tous les éléments</option>
            @foreach (\App\Models\ActivityLog::SUBJECTS as $k => $v)<option value="{{ $k }}" @selected(request('element') === $k)>{{ $v }}</option>@endforeach
        </select>
        @if (request()->hasAny(['jour', 'utilisateur', 'action', 'element']))
            <a href="{{ route('activity.index') }}" class="btn">Tout afficher</a>
        @endif
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th style="width:70px">Heure</th><th>Utilisateur</th><th>Action</th><th>Élément</th><th>Détail</th></tr></thead>
            <tbody>
            @forelse ($byDay as $date => $items)
                <tr class="day-row"><td colspan="5">{{ ucfirst(\Carbon\Carbon::parse($date)->translatedFormat('l d F Y')) }} <span class="muted small">· {{ $items->count() }} opération(s)</span></td></tr>
                @foreach ($items as $log)
                    <tr>
                        <td class="nowrap muted">{{ $log->created_at->format('H:i') }}</td>
                        <td class="nowrap">
                            <b>{{ $log->user_name ?? 'Inconnu' }}</b>
                            @if ($log->user_role)<div><span class="chip {{ $roleChip[$log->user_role] ?? 'chip-gray' }}">{{ \App\Models\User::ROLES[$log->user_role] ?? $log->user_role }}</span></div>@endif
                        </td>
                        <td><span class="chip {{ $actionChip[$log->action] ?? 'chip-gray' }}">{{ $log->actionLabel() }}</span></td>
                        <td><span class="muted small">{{ $log->subjectLabel() }}</span><div><b>{{ $log->subject_label }}</b></div></td>
                        <td class="small">
                            @if ($log->action === 'updated')
                                @foreach ($log->changes ?? [] as $field => $c)
                                    <div>
                                        <span class="muted">{{ \App\Models\ActivityLog::fieldLabel($field) }} :</span>
                                        <span class="text-red" style="text-decoration:line-through">{{ \App\Models\ActivityLog::display($c['old'] ?? null, $field) }}</span>
                                        → <b class="text-green">{{ \App\Models\ActivityLog::display($c['new'] ?? null, $field) }}</b>
                                    </div>
                                @endforeach
                            @else
                                <details>
                                    <summary class="muted" style="cursor:pointer">{{ $log->action === 'deleted' ? 'Voir ce qui a été supprimé' : 'Voir ce qui a été ajouté' }}</summary>
                                    @foreach ($log->changes ?? [] as $field => $value)
                                        <div><span class="muted">{{ \App\Models\ActivityLog::fieldLabel($field) }} :</span> {{ \App\Models\ActivityLog::display($value, $field) }}</div>
                                    @endforeach
                                </details>
                            @endif
                        </td>
                    </tr>
                @endforeach
            @empty
                <tr><td colspan="5" class="empty">Aucune activité {{ $day ? 'ce jour-là' : 'enregistrée' }}.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</div>
@endsection
