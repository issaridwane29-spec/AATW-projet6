@extends('layouts.guest')
@section('titre', 'Mot de passe oublié')

{{-- Étape 1 de "Mot de passe oublié" : saisie de l'email --}}
@section('contenu')
<h1>Mot de passe oublié</h1>
<p class="lead">Entrez votre adresse email : nous vous enverrons un lien pour choisir un nouveau mot de passe.</p>

<form method="POST" action="{{ route('password.email') }}">
    @csrf

    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="vous@exemple.com" required autofocus>

    <button class="btn" type="submit">Envoyer le lien</button>

    <div class="auth-links">
        <a href="{{ route('login') }}">← Retour à la connexion</a>
    </div>
</form>
@endsection
