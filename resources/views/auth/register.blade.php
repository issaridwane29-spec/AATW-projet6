@extends('layouts.guest')
@section('titre', 'Créer un compte')

@section('contenu')
<h1>Créer un compte</h1>
<p class="lead">Commencez à créer et suivre vos QR codes.</p>

<form method="POST" action="{{ route('register') }}">
    @csrf

    <label for="nom">Nom</label>
    <input type="text" id="nom" name="nom" value="{{ old('nom') }}" placeholder="Votre nom" required autofocus>

    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="vous@exemple.com" required>

    <label for="password">Mot de passe</label>
    <input type="password" id="password" name="password" placeholder="Choisissez un mot de passe" required>

    {{-- "password_confirmation" : nom exigé par la règle 'confirmed' --}}
    <label for="password_confirmation">Confirmer le mot de passe</label>
    <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Retapez le mot de passe" required>

    <button class="btn" type="submit">Créer mon compte</button>

    <div class="auth-links">
        <span>Déjà inscrit ?</span>
        <a href="{{ route('login') }}">Se connecter</a>
    </div>
</form>
@endsection
