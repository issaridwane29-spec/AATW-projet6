@extends('layouts.base')
@section('title','QR code indisponible')
@section('body')<main class="public-result"><a class="brand" href="{{ route('home') }}"><span class="brand-mark">▦</span> QRStudio</a><section class="panel result-card"><span class="feature-icon">⊘</span><h1>Ce QR code est indisponible.</h1><p>{{ ($reason??'')==='inactive'?'Ce code a été désactivé par son propriétaire.':'Le QR code a expiré ou sa limite de scans a été atteinte.' }}</p><p class="muted">Contactez le propriétaire du QR code pour en savoir plus.</p></section></main>@endsection
