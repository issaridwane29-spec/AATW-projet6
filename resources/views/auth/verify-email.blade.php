@extends('layouts.auth')
@section('title','Vérifiez votre e-mail')
@section('subtitle','Un lien de vérification a été envoyé à votre adresse.')
@section('content')
<div class="panel soft"><strong>{{ auth()->user()->email }}</strong><p>Consultez votre boîte de réception, ainsi que vos courriers indésirables.</p></div><form class="stack" method="POST" action="{{ route('verification.send') }}">@csrf<button type="submit" class="btn btn-primary wide">Renvoyer l’e-mail</button></form><form method="POST" action="{{ route('logout') }}" class="auth-bottom">@csrf<button class="btn btn-ghost" type="submit">Se déconnecter</button></form>
@endsection
