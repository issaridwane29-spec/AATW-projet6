@extends('layouts.app')
@section('titre', 'Mes codes')

@section('contenu')
<div class="page-heading"><div><span class="eyebrow">BIBLIOTHÈQUE</span><h1>Mes codes</h1><p>Retrouvez, téléchargez et gérez vos créations.</p></div><a class="btn" href="{{ route('codes.create') }}">＋ Nouveau QR code</a></div>
<div class="qr-grid">
@forelse ($codes as $qr)
  <article class="card qr-card">
    <div class="card-top"><span class="type-badge">{{ $qr->type }}</span><span class="badge {{ $qr->statut }}">{{ $qr->statut }}</span></div>
    <div class="qr-thumb"><img src="{{ url('/qr/'.$qr->code_court.'/png') }}" alt="QR {{ $qr->code_court }}" width="120" height="120" loading="lazy"></div>
    <div class="qr-details">
            <h2>{{ $qr->titre }}</h2>
            @if ($qr->type !== 'WIFI')
              Lien : <a href="{{ url('/q/'.$qr->code_court) }}" target="_blank" rel="noopener noreferrer">{{ url('/q/'.$qr->code_court) }}</a><br>
            @endif
            Scans : {{ $qr->nb_scans_actuel }} / {{ $qr->nb_scans_max > 0 ? $qr->nb_scans_max : 'illimité' }}
            @if ($qr->date_expiration) <br>Expire le : {{ $qr->date_expiration->format('d/m/Y H:i') }} @endif
    </div>
    <div class="formats">
            <a href="{{ url('/qr/'.$qr->code_court.'/png') }}" download>↓ PNG</a>
            <a href="{{ url('/qr/'.$qr->code_court.'/svg') }}" download>↓ SVG</a>
            <a href="{{ url('/qr/'.$qr->code_court.'/pdf') }}" download>↓ PDF</a>
    </div>
    <div class="qr-actions">
            <form class="inline" method="POST" action="{{ route('codes.quota', $qr) }}">
              @csrf @method('PATCH')
              <input type="number" name="nb_scans_max" min="0" value="{{ $qr->nb_scans_max }}" title="0 = illimité" aria-label="Quota maximum (0 = illimité)">
              <button class="btn" type="submit">Ajuster le quota</button>
            </form><br>

            @if ($qr->statut !== 'EXPIRE')
              <form class="inline" method="POST" action="{{ route('codes.pause', $qr) }}">
                @csrf @method('PATCH')
                <button class="btn btn-sec" type="submit">{{ $qr->statut === 'ACTIF' ? 'Mettre en pause' : 'Réactiver' }}</button>
              </form>
            @endif

            <form class="inline" method="POST" action="{{ route('codes.destroy', $qr) }}"
                  onsubmit="return confirm('Supprimer ce QR code et tout son historique de scans ?')">
              @csrf @method('DELETE')
              <button class="btn btn-danger" type="submit">Supprimer</button>
            </form>
    </div>
  </article>
@empty
  <div class="card empty"><span class="brand-mark" aria-hidden="true">▦</span><h2>Aucun QR code</h2><p>Créez votre premier code pour commencer.</p><a class="btn" href="{{ route('codes.create') }}">Créer un QR code</a></div>
@endforelse
</div>

@if ($codes->hasPages())
  <p class="pager">
    @if ($codes->previousPageUrl()) <a class="btn btn-sec" href="{{ $codes->previousPageUrl() }}">← Précédent</a> @endif
    Page {{ $codes->currentPage() }} / {{ $codes->lastPage() }}
    @if ($codes->nextPageUrl()) <a class="btn btn-sec" href="{{ $codes->nextPageUrl() }}">Suivant →</a> @endif
  </p>
@endif
@endsection
