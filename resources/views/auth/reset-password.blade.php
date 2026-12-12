@extends('layouts.guest')
@section('titre', 'Nouveau mot de passe')

{{-- Étape 3 de "Mot de passe oublié" : nouveau mot de passe (page ouverte depuis le lien de l'email) --}}
@section('contenu')
<h1>Nouveau mot de passe</h1>
<p class="lead">Choisissez un nouveau mot de passe pour votre compte.</p>

<form method="POST" action="{{ route('password.update') }}">
    @csrf
    {{-- Jeton secret reçu dans le lien : prouve que la demande vient bien de l'email --}}
    <input type="hidden" name="token" value="{{ $token }}">

    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="{{ old('email', $email) }}" placeholder="vous@exemple.com" required>

    <label for="password">Nouveau mot de passe</label>
    <input type="password" id="password" name="password" placeholder="Nouveau mot de passe" required>

    <label for="password_confirmation">Confirmer le mot de passe</label>
    <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Retapez le mot de passe" required>

    <button class="btn" type="submit">Modifier le mot de passe</button>
</form>
@endsection
