@extends('layouts.auth')
@section('title','Nouveau mot de passe')
@section('subtitle','Choisissez un nouveau mot de passe sécurisé.')
@section('content')
<form method="POST" action="{{ route('password.update') }}" class="stack">@csrf<input type="hidden" name="token" value="{{ $token }}"><label class="field">Adresse e-mail<input type="email" name="email" value="{{ old('email',$email) }}" autocomplete="email" required></label><label class="field">Nouveau mot de passe<input type="password" name="password" minlength="8" autocomplete="new-password" required></label><label class="field">Confirmation<input type="password" name="password_confirmation" autocomplete="new-password" required></label><button class="btn btn-primary wide" type="submit">Modifier le mot de passe</button></form>
@endsection
