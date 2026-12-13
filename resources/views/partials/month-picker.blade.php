{{-- Sélecteur de mois : $month (Carbon), $route --}}
@php $params = request()->except('mois', 'page'); @endphp
<div class="filters">
    <a class="btn btn-icon" href="{{ route($route, $params + ['mois' => $month->copy()->subMonth()->format('Y-m')]) }}" title="Mois précédent"><x-icon name="chevron-left"/></a>
    <form method="GET" action="{{ route($route) }}">
        @foreach ($params as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
        <input class="input" type="month" name="mois" value="{{ $month->format('Y-m') }}" onchange="this.form.submit()">
    </form>
    <a class="btn btn-icon" href="{{ route($route, $params + ['mois' => $month->copy()->addMonth()->format('Y-m')]) }}" title="Mois suivant"><x-icon name="chevron-right"/></a>
</div>
