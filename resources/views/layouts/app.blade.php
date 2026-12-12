<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('titre', 'Plateforme QR') | QR Studio</title>
  <link rel="stylesheet" href="{{ asset('css/qr-studio-pages.css') }}">
  @stack('styles')
</head>
<body>
<div class="shell">
  <aside class="sidebar">
    <a class="brand" href="{{ route('codes.index') }}"><span class="brand-mark" aria-hidden="true">▦</span><span>QR<span class="accent">Studio</span><small>ESPACE DE GESTION</small></span></a>
    <nav aria-label="Navigation principale">
      <span class="nav-caption">ESPACE DE TRAVAIL</span>
      <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span aria-hidden="true">▤</span> Tableau de bord</a>
      <a class="{{ request()->routeIs('codes.index') ? 'active' : '' }}" href="{{ route('codes.index') }}"><span aria-hidden="true">▦</span> Mes codes</a>
      <a class="{{ request()->routeIs('codes.create') ? 'active' : '' }}" href="{{ route('codes.create') }}"><span aria-hidden="true">＋</span> Nouveau QR code</a>
    </nav>
    <div class="sidebar-bottom">
      <div class="side-note"><strong>PROJET AATW · 06</strong><p>Créez, partagez et suivez vos QR codes.</p></div>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="logout" type="submit">↪ Déconnexion</button>
      </form>
    </div>
  </aside>
  <div class="workspace">
    <header class="topbar"><span>Espace de travail <span class="separator">/</span> @yield('titre')</span><span class="profile"><span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->nom ?? 'U', 0, 1)) }}</span><strong>{{ auth()->user()->nom ?? 'Utilisateur' }}</strong></span></header>
    <main>
      @if (session('status')) <div class="ok" role="status">{{ session('status') }}</div> @endif
      @if (session('success')) <div class="ok" role="status">{{ session('success') }}</div> @endif
      @if ($errors->any())
        <div class="err" role="alert">
          @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
        </div>
      @endif
      @yield('contenu')
      <footer>QR Studio · Projet AATW 6 <span>Génération et gestion de QR codes</span></footer>
    </main>
  </div>
</div>
@stack('scripts')
</body>
</html>
