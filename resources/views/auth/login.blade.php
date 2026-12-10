@extends('layouts.auth')
@section('title','Bienvenue !')
@section('subtitle','Connectez-vous pour retrouver vos QR codes.')
@section('content')
<form method="POST" action="{{ route('login') }}" class="stack">@csrf
<label class="field">Adresse e-mail<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" placeholder="nom@exemple.com" required></label>
<label class="field">Mot de passe<input type="password" name="password" autocomplete="current-password" placeholder="Votre mot de passe" required></label>
<div class="inline-between"><label class="check"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Se souvenir de moi</label><a href="{{ route('password.request') }}">Mot de passe oublié ?</a></div>
<button class="btn btn-primary wide" type="submit">Se connecter →</button></form><p class="auth-bottom">Pas encore de compte ? <a href="{{ route('register') }}">Créer un compte</a></p>
@endsection
