<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion · Hamiya Boutique</title>
    <link rel="icon" href="{{ asset('images/logo.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
<div class="login-wrap">
    <form class="login" method="POST" action="{{ route('login') }}">
        @csrf
        <img class="logo" src="{{ asset('images/logo.png') }}" alt="Hamiya Boutique">
        <h1>Connexion</h1>
        <p class="sub">Accédez à la gestion de votre boutique</p>

        @if ($errors->any())
            <div class="flash flash-error"><x-icon name="alert"/> {{ $errors->first() }}</div>
        @endif

        <div class="field">
            <label for="email">Adresse e-mail</label>
            <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </div>
        <div class="field mt-2">
            <label for="password">Mot de passe</label>
            <input class="input" id="password" type="password" name="password" required autocomplete="current-password">
        </div>
        <label class="check mt-2"><input type="checkbox" name="remember"> Se souvenir de moi</label>
        <button class="btn btn-dark mt-3" style="width:100%;justify-content:center;padding:12px">Se connecter</button>
    </form>
</div>
<script src="{{ asset('js/password-toggle.js') }}?v={{ filemtime(public_path('js/password-toggle.js')) }}"></script>
</body>
</html>
