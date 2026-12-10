@extends('layouts.base')
@section('body')
<div class="app-shell">
<aside class="sidebar" id="sidebar" aria-label="Navigation principale">
<a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark" aria-hidden="true">▦</span><span>QR<span class="brand-accent">Studio</span><small>ESPACE DE GESTION</small></span></a>
<div class="nav-caption">ESPACE DE TRAVAIL</div>
<nav class="nav-list">
<a class="nav-item {{ request()->routeIs('dashboard') ? 'active':'' }}" href="{{ route('dashboard') }}"><span aria-hidden="true">▤</span> Vue d’ensemble</a>
<a class="nav-item {{ request()->routeIs('qr.index','qr.edit') ? 'active':'' }}" href="{{ route('qr.index') }}"><span aria-hidden="true">▦</span> Mes QR codes</a>
<a class="nav-item {{ request()->routeIs('qr.create') ? 'active':'' }}" href="{{ route('qr.create') }}"><span aria-hidden="true">＋</span> Créer un QR code</a>
<a class="nav-item" href="{{ route('dashboard') }}#stats"><span aria-hidden="true">▥</span> Statistiques</a>
<a class="nav-item" href="{{ route('dashboard') }}#history"><span aria-hidden="true">◷</span> Historique</a>
@if(auth()->user()->isAdmin())
<a class="nav-item {{ request()->routeIs('admin.home')?'active':'' }}" href="{{ route('admin.home') }}"><span aria-hidden="true">◎</span> Administration</a>
@endif
</nav>
<div class="sidebar-bottom"><div class="side-note"><span class="eyebrow">PROJET AATW · 06</span><p>Créez, partagez et suivez vos QR codes en un seul endroit.</p></div><form action="{{ route('logout') }}" method="POST">@csrf<button type="submit" class="nav-item logout"><span aria-hidden="true">↪</span> Déconnexion</button></form></div>
</aside>
<div class="workspace"><header class="topbar"><div class="topbar-left"><button class="menu-toggle btn btn-ghost" type="button" aria-label="Ouvrir la navigation" aria-controls="sidebar" aria-expanded="false">☰</button><span class="breadcrumb">Espace de travail <span aria-hidden="true">/</span> @yield('title','Tableau de bord')</span></div><div class="profile"><span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->nom,0,1)) }}</span><span><strong>{{ auth()->user()->nom }}</strong><small>{{ auth()->user()->role === 'ADMIN' ? 'Administrateur' : 'Mon espace' }}</small></span></div></header>
<main class="main-content" id="main-content">
@if(session('status'))<div class="notice success" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="notice error" role="alert"><strong>Veuillez vérifier les informations.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')
<footer class="workspace-footer">QR Studio · Projet AATW 6 <span>Génération et gestion de QR codes</span></footer>
</main></div></div>
@endsection
