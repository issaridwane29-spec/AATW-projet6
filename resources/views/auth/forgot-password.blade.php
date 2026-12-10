@extends('layouts.auth')
@section('title','Mot de passe oublié ?')
@section('subtitle','Recevez un lien de réinitialisation par e-mail.')
@section('content')
<form action="{{ route('password.email') }}" method="POST" class="stack">@csrf<label class="field">Adresse e-mail<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label><button type="submit" class="btn btn-primary wide">Envoyer le lien</button></form><p class="auth-bottom"><a href="{{ route('login') }}">← Retour à la connexion</a></p>
@endsection
