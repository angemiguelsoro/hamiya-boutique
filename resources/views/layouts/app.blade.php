<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tableau de bord') · Hamiya Boutique</title>
    <link rel="icon" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @stack('head')
</head>
<body>
@php
    $user = auth()->user();
    $alertCount = \App\Models\Product::lowStock()->count()
        + \App\Models\Credit::open()->whereNotNull('due_date')->whereDate('due_date', '<', now()->toDateString())->count();
    $nav = [
        ['dashboard', 'Tableau de bord', 'grid', 'dashboard'],
        ['categories.index', 'Catalogue', 'tag', 'categories.*'],
        ['products.index', 'Produits', 'box', 'products.*'],
        ['purchases.index', 'Achats', 'cart', 'purchases.*'],
        ['expenses.index', 'Dépenses', 'wallet', 'expenses.*'],
        ['fixed-expenses.index', 'Dépenses fixes', 'pin', 'fixed-expenses.*'],
        ['credits.index', 'Crédits', 'credit', 'credits.*'],
        ['savings.index', 'Épargne', 'piggy', 'savings.*'],
        ['reports.index', 'Comptabilité', 'chart', 'reports.*'],
    ];
@endphp
<div class="shell">
    <aside class="sidebar">
        <a href="{{ route('dashboard') }}" class="brand">
            <img src="{{ asset('images/logo.png') }}" alt="Hamiya Boutique">
            <div><b>HAMIYA</b><span>BOUTIQUE</span></div>
        </a>
        <div class="hello">Bon retour {{ \Illuminate\Support\Str::of($user->name)->explode(' ')->first() }} 👋</div>

        <div class="menu-label">MENU</div>
        <nav class="nav">
            @foreach ($nav as [$route, $label, $icon, $pattern])
                <a href="{{ route($route) }}" class="{{ request()->routeIs($pattern) ? 'active' : '' }}">
                    <x-icon :name="$icon"/> {{ $label }}
                    @if ($route === 'products.index' && $alertCount > 0)
                        @php $low = \App\Models\Product::lowStock()->count(); @endphp
                        @if ($low)<span class="badge-count" title="Stock faible">{{ $low }}</span>@endif
                    @endif
                </a>
            @endforeach
        </nav>

        @can('manage-users')
            <div class="menu-label">ADMINISTRATION</div>
            <nav class="nav">
                <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'active' : '' }}"><x-icon name="users"/> Utilisateurs</a>
                <a href="{{ route('activity.index') }}" class="{{ request()->routeIs('activity.*') ? 'active' : '' }}"><x-icon name="history"/> Journal des activités</a>
            </nav>
        @endcan

        <div class="side-bottom">
            <div class="me">
                <a href="{{ route('profile.edit') }}" class="avatar">{{ $user->initials() }}</a>
                <a href="{{ route('profile.edit') }}" class="info">
                    <b>{{ $user->name }}</b>
                    <span class="muted">{{ $user->roleLabel() }}</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-icon" title="Déconnexion"><x-icon name="logout"/></button>
                </form>
            </div>
        </div>
    </aside>

    <main class="main">
        <div class="topbar">
            <button class="icon-btn burger" onclick="document.body.classList.toggle('nav-open')" aria-label="Menu"><x-icon name="menu"/></button>
            <form class="search" method="GET" action="{{ route('products.index') }}">
                <x-icon name="search"/>
                <input type="search" name="q" value="{{ request()->routeIs('products.index') ? request('q') : '' }}" placeholder="Rechercher un produit…">
            </form>
            <a href="{{ route('dashboard') }}#alertes" class="icon-btn" title="Alertes">
                <x-icon name="bell"/>@if ($alertCount)<span class="dot"></span>@endif
            </a>
            <span class="role-pill hide-sm">{{ $user->roleLabel() }}</span>
            @can('manage')
                <a href="{{ route('purchases.create') }}" class="btn btn-dark hide-sm"><x-icon name="plus"/> Nouvel achat</a>
            @endcan
        </div>

        @include('partials.flash')
        @yield('content')
    </main>
</div>
<script>
    document.addEventListener('click', e => {
        if (document.body.classList.contains('nav-open') && !e.target.closest('.sidebar') && !e.target.closest('.burger')) {
            document.body.classList.remove('nav-open');
        }
    });
</script>
<script src="{{ asset('js/password-toggle.js') }}?v={{ filemtime(public_path('js/password-toggle.js')) }}"></script>
@stack('scripts')
</body>
</html>
