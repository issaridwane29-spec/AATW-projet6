@extends('layouts.auth')
@section('title','Créer un compte')
@section('subtitle','Commencez à créer et gérer vos QR codes.')
@section('content')
<form method="POST" action="{{ route('register') }}" class="stack">@csrf
<label class="field">Nom complet<input name="nom" value="{{ old('nom') }}" maxlength="100" autocomplete="name" required></label>
<label class="field">Adresse e-mail<input type="email" name="email" value="{{ old('email') }}" maxlength="150" autocomplete="email" required></label>
<label class="field">Mot de passe<input type="password" name="password" minlength="8" autocomplete="new-password" required><small>8 caractères minimum, majuscules, minuscules et chiffres.</small></label>
<label class="field">Confirmer le mot de passe<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
<button class="btn btn-primary wide" type="submit">Créer mon compte →</button></form><p class="auth-bottom">Déjà inscrit ? <a href="{{ route('login') }}">Se connecter</a></p>
@endsection
