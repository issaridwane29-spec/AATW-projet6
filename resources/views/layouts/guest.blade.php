<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('titre', 'Connexion') | QR Studio</title>
  <link rel="stylesheet" href="{{ asset('css/qr-studio-pages.css') }}">
  <style>
    .auth-wrap{min-height:100vh;display:grid;place-items:center;padding:24px}
    .auth-box{width:100%;max-width:440px}
    .auth-box .brand{justify-content:center;margin-bottom:22px}
    .auth-card h1{font-size:1.6rem;margin-bottom:6px}
    .auth-card .lead{margin-bottom:8px}
    .auth-card .btn{width:100%;margin-top:18px}
    .auth-card .btn-sec{margin-top:10px}
    .auth-card .check{display:flex;align-items:center;gap:8px;font-weight:600;margin:14px 0 0}
    .auth-card .check input{width:auto;min-height:0}
    .auth-links{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:18px;font-size:.88rem}
    .auth-foot{text-align:center;margin-top:18px;font-size:.78rem;color:#8290a5}
  </style>
</head>
<body>
<div class="auth-wrap">
  <div class="auth-box">
    <a class="brand" href="{{ url('/') }}"><span class="brand-mark" aria-hidden="true">▦</span><span>QR<span class="accent">Studio</span></span></a>

    <div class="card auth-card">
      @if (session('status')) <div class="ok" role="status">{{ session('status') }}</div> @endif
      @if ($errors->any())
        <div class="err" role="alert">
          @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
        </div>
      @endif

      @yield('contenu')
    </div>

    <p class="auth-foot">Projet AATW 6 · Génération et gestion de QR codes</p>
  </div>
</div>
</body>
</html>
