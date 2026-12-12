@extends('layouts.guest')
@section('titre', 'Vérification de l\'email')

{{-- Page affichée tant que l'email n'est pas vérifié --}}
@section('contenu')
<h1>Vérifiez votre adresse email</h1>
<p class="lead">Un lien de vérification a été envoyé à <strong>{{ auth()->user()->email }}</strong>. Cliquez dessus pour activer votre compte.</p>

<form method="POST" action="{{ route('verification.send') }}">
    @csrf
    <button class="btn" type="submit">Renvoyer l'email</button>
</form>

<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button class="btn btn-sec" type="submit">Se déconnecter</button>
</form>
@endsection
