@extends('layouts.guest')
@section('titre', 'Connexion')

@section('contenu')
<h1>Connexion</h1>
<p class="lead">Accédez à votre espace de gestion de QR codes.</p>

<form method="POST" action="{{ route('login') }}">
    @csrf {{-- jeton de sécurité obligatoire dans tout formulaire POST --}}

    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="vous@exemple.com" required autofocus>

    <label for="password">Mot de passe</label>
    <input type="password" id="password" name="password" placeholder="Votre mot de passe" required>

    <label class="check"><input type="checkbox" name="remember"> Se souvenir de moi</label>

    <button class="btn" type="submit">Se connecter</button>

    <div class="auth-links">
        <a href="{{ route('password.request') }}">Mot de passe oublié ?</a>
        <a href="{{ route('register') }}">Créer un compte</a>
    </div>
</form>
@endsection
