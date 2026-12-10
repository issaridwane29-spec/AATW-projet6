@extends('layouts.app')
@section('title','Administration')
@section('content')
<div class="page-heading"><div><span class="eyebrow">ADMINISTRATION</span><h1>Supervision de la plateforme</h1><p>Consultez les comptes et les QR codes de tous les utilisateurs.</p></div><a class="btn btn-primary" href="{{ route('dashboard') }}#stats">Statistiques globales →</a></div>
<div class="metric-grid">
@foreach([['Comptes',$userTotal],['QR codes',$qrTotal],['Scans valides',$validTotal],['Scans bloqués',$blockedTotal]] as [$label,$number])
<article class="panel metric"><span>{{ $label }}</span><strong>{{ $number }}</strong><small>Total plateforme</small></article>
@endforeach
</div>
<form method="GET" action="{{ route('admin.home') }}" class="panel filter-bar"><label class="field grow">Rechercher<input name="search" value="{{ request('search') }}" maxlength="150" placeholder="Utilisateur, e-mail ou titre du QR"></label><button class="btn btn-primary">Filtrer</button><a class="btn btn-ghost" href="{{ route('admin.home') }}">Réinitialiser</a></form>
<section class="panel"><div class="section-row"><div><h2>Utilisateurs</h2><p>Consultation des comptes et des rôles. Les mots de passe ne sont jamais affichés.</p></div></div>
<div class="table-wrap"><table><thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Adresse vérifiée</th></tr></thead><tbody>
@forelse($users as $user)
<tr><td>{{ $user->nom }}</td><td>{{ $user->email }}</td><td><span class="pill">{{ $user->role }}</span></td><td>{{ $user->email_verified_at?'Oui':'Non' }}</td></tr>
@empty<tr><td colspan="4">Aucun utilisateur trouvé.</td></tr>@endforelse
</tbody></table></div>
@if($users->hasPages())<nav class="pager" aria-label="Pagination utilisateurs">@if($users->previousPageUrl())<a class="btn btn-secondary" href="{{ $users->previousPageUrl() }}">← Précédent</a>@endif<span>Page {{ $users->currentPage() }} / {{ $users->lastPage() }}</span>@if($users->nextPageUrl())<a class="btn btn-secondary" href="{{ $users->nextPageUrl() }}">Suivant →</a>@endif</nav>@endif
</section>
<section class="panel stats-section"><div class="section-row"><div><h2>QR codes de la plateforme</h2><p>Supervision sans accès au contenu privé des codes Wi-Fi.</p></div></div><div class="table-wrap"><table><thead><tr><th>Titre</th><th>Propriétaire</th><th>Type</th><th>Statut</th><th>Scans / quota</th><th>Action</th></tr></thead><tbody>
@forelse($qrs as $qr)
@php($status=$qr->statut==='ACTIF'&&!$qr->canBeScanned()?'EXPIRE':$qr->statut)
<tr><td>{{ $qr->titre }}</td><td>{{ $qr->owner_name }}</td><td>{{ $qr->type }}</td><td>{{ $qr->type==='WIFI'?'Statique':$status }}</td><td>{{ $qr->type==='WIFI'?'—':($qr->nb_scans_actuel.' / '.($qr->nb_scans_max?:'∞')) }}</td><td>@if($qr->type!=='WIFI')<a href="{{ route('dashboard',['qr_id'=>$qr->id]) }}#stats">Statistiques →</a>@else — @endif</td></tr>
@empty<tr><td colspan="6">Aucun QR code trouvé.</td></tr>@endforelse
</tbody></table></div>
@if($qrs->hasPages())<nav class="pager" aria-label="Pagination QR codes">@if($qrs->previousPageUrl())<a class="btn btn-secondary" href="{{ $qrs->previousPageUrl() }}">← Précédent</a>@endif<span>Page {{ $qrs->currentPage() }} / {{ $qrs->lastPage() }}</span>@if($qrs->nextPageUrl())<a class="btn btn-secondary" href="{{ $qrs->nextPageUrl() }}">Suivant →</a>@endif</nav>@endif
</section>
@endsection
