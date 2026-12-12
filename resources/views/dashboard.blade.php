@extends('layouts.app')
@section('titre', 'Tableau de bord')

@push('styles')
<style>
  .dash-filters{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;align-items:end}
  .dash-actions{display:flex;gap:8px;flex-wrap:wrap}
  .dash-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px}
  .dash-card{margin-bottom:16px}
  .dash-card h2,.dash-card h3{margin-bottom:12px}
  .dash-counters{display:flex;gap:24px;flex-wrap:wrap}
  .dash-pager{display:flex;gap:10px;align-items:center;margin-top:12px;flex-wrap:wrap}
  .dash-table th,.dash-table td{padding:9px 8px;border-bottom:1px solid #e0e6ef;text-align:left}
  #quotaModal form{display:block}
  @media(max-width:800px){.dash-grid{grid-template-columns:1fr}}
</style>
@endpush

@section('contenu')
<h1>Tableau de bord des scans</h1>
<p style="margin-bottom:18px">Suivez les scans de vos QR codes par période, par zone et par adresse IP.</p>

<div class="card dash-card">
  <form id="filters" class="dash-filters">
    <input type="number" name="qr_id" placeholder="ID du QR">
    <input type="date" name="from" aria-label="Date de début">
    <input type="date" name="to" aria-label="Date de fin">
    <select name="granularity">
      <option value="day">Jour</option>
      <option value="week">Semaine</option>
      <option value="month">Mois</option>
    </select>
    <select name="level">
      <option value="country">Par pays</option>
      <option value="city">Par ville</option>
    </select>
    <input type="text" name="country" placeholder="Pays">
    <input type="text" name="ip" placeholder="IP">
    <div class="dash-actions">
      <button type="submit" class="btn">Appliquer</button>
      <button type="button" id="reset" class="btn btn-sec">Réinitialiser</button>
    </div>
  </form>
</div>

<div class="card dash-card">
  <div class="dash-counters">
    <span><strong>Scans valides :</strong> <span id="validCount">0</span></span>
    <span><strong>Scans bloqués :</strong> <span id="blockedCount">0</span></span>
  </div>
</div>

<div class="dash-grid">
  <div class="card"><h3>Scans par période (valides)</h3><canvas id="periodChart"></canvas></div>
  <div class="card"><h3>Scans par zone (valides)</h3><canvas id="zoneChart"></canvas></div>
</div>

<div class="card dash-card">
  <h2>Mes QR codes</h2>
  <div class="table-wrap">
    <table class="dash-table">
      <thead>
        <tr>
          <th>Titre</th><th>Code court</th><th>Scans</th><th>Quota max</th><th>Statut</th><th>Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($qrCodes as $qr)
          <tr>
            <td>{{ $qr->titre }}</td>
            <td><code>{{ $qr->code_court }}</code></td>
            <td>{{ $qr->nb_scans_actuel }}</td>
            <td>{{ $qr->nb_scans_max > 0 ? $qr->nb_scans_max : 'Illimité (0)' }}</td>
            <td><span class="badge {{ $qr->statut }}">{{ $qr->statut }}</span></td>
            <td>
              <button type="button" class="btn btn-sec"
                onclick="ouvrirModalQuota({{ $qr->id }}, '{{ addslashes($qr->titre) }}', '{{ $qr->code_court }}', {{ $qr->nb_scans_actuel }}, {{ $qr->nb_scans_max }})">
                Ajuster le quota
              </button>
            </td>
          </tr>
        @empty
          <tr><td colspan="6">Aucun QR code trouvé.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<div id="quotaModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); align-items:center; justify-content:center; z-index:999;">
  <div style="background:#fff; padding:20px; border-radius:12px; max-width:420px; width:90%;">
    <h3 style="margin-top:0;">Ajuster le quota du QR code</h3>
    <p id="quotaModalInfo" style="font-size:14px; margin:8px 0 14px;"></p>

    <form id="quotaModalForm" method="POST" action="">
      @csrf
      @method('PATCH')

      <div style="margin-bottom:14px;">
        <label for="nb_scans_max" style="display:block; margin-bottom:6px; font-weight:bold;">
          Nouveau quota maximum (0 = illimité) :
        </label>
        <input type="number" id="nb_scans_max" name="nb_scans_max" min="0" required>
      </div>

      <div style="display:flex; gap:10px; justify-content:flex-end;">
        <button type="button" class="btn btn-sec" onclick="fermerModalQuota()">Annuler</button>
        <button type="submit" class="btn">Enregistrer et réactiver</button>
      </div>
    </form>
  </div>
</div>

<div class="card dash-card">
  <h3>Historique</h3>
  <div class="dash-actions" style="margin-bottom:12px">
    <button id="csv" class="btn btn-sec" type="button">Exporter CSV</button>
    <button id="pdf" class="btn btn-sec" type="button">Exporter PDF</button>
  </div>
  <div class="table-wrap">
    <table class="dash-table">
      <thead><tr><th>Date</th><th>QR</th><th>IP</th><th>Pays</th><th>Ville</th><th>Statut</th></tr></thead>
      <tbody id="rows"></tbody>
    </table>
  </div>
  <p id="empty" style="display:none">Aucun scan trouvé.</p>
  <div class="dash-pager">
    <button id="prev" class="btn btn-sec" type="button">Précédent</button>
    <span id="pageInfo"></span>
    <button id="next" class="btn btn-sec" type="button">Suivant</button>
  </div>
</div>
@endsection

@push('scripts')
<script>
    function ouvrirModalQuota(id, titre, codeCourt, actuel, max) {
        const modal = document.getElementById('quotaModal');
        const form = document.getElementById('quotaModalForm');
        const info = document.getElementById('quotaModalInfo');
        const input = document.getElementById('nb_scans_max');

        form.action = `/dashboard/qr-codes/${id}/quota`;
        info.textContent = `${titre} (${codeCourt}) — Scans actuels : ${actuel}. Le statut repassera automatiquement à ACTIF.`;
        input.value = max > actuel ? max : actuel + 1;
        modal.style.display = 'flex';
    }

    function fermerModalQuota() {
        document.getElementById('quotaModal').style.display = 'none';
    }
</script>
<script src="{{ asset('js/chart.umd.min.js') }}"></script>
<script>
const form = document.getElementById('filters');

const qs = (extra = {}) => {
  const p = new URLSearchParams(new FormData(form));
  Object.entries(extra).forEach(([k, v]) => p.set(k, v));
  for (const [k, v] of [...p]) if (v === '') p.delete(k);
  return p.toString();
};

const getJSON = async url => {
  const r = await fetch(url, { headers: { Accept: 'application/json' } });
  if (!r.ok) throw new Error('Erreur ' + r.status);
  return r.json();
};

let periodChart, zoneChart, page = 1, lastPage = 1;

async function loadPeriod() {
  try {
    const d = await getJSON('/dashboard/stats/by-period?' + qs());
    periodChart?.destroy();
    periodChart = new Chart(document.getElementById('periodChart'), {
      type: 'line',
      data: {
        labels: d.map(x => x.period),
        datasets: [{ label: 'Scans', data: d.map(x => x.total), tension: .3, fill: true }]
      }
    });
  } catch (e) { console.error('Période', e); alert('Graphique période : ' + e.message); }
}

async function loadZone() {
  try {
    const d = await getJSON('/dashboard/stats/by-zone?' + qs());
    zoneChart?.destroy();
    zoneChart = new Chart(document.getElementById('zoneChart'), {
      type: 'bar',
      data: {
        labels: d.map(x => x.zone),
        datasets: [{ label: 'Scans', data: d.map(x => x.total) }]
      }
    });
  } catch (e) { console.error('Zone', e); alert('Graphique zone : ' + e.message); }
}

async function loadHistory() {
  try {
    const r = await getJSON('/dashboard/scans?' + qs({ page }));
    lastPage = r.last_page;
    document.getElementById('rows').innerHTML = r.data.map(s =>
      `<tr><td>${s.scanned_at}</td><td>${s.qr_id}</td>
       <td>${s.ip_address ?? ''}</td><td>${s.country ?? ''}</td><td>${s.city ?? ''}</td>
       <td>${s.bloque ? 'Bloqué' : 'Valide'}</td></tr>`
    ).join('');
    document.getElementById('empty').style.display = r.data.length ? 'none' : 'block';
    document.getElementById('pageInfo').textContent =
      `Page ${r.current_page} / ${r.last_page} (${r.total} scans)`;
  } catch (e) { console.error('Historique', e); alert('Historique : ' + e.message); }
}

async function loadSummary() {
  try {
    const d = await getJSON('/dashboard/stats/summary?' + qs());
    document.getElementById('validCount').textContent = d.valides;
    document.getElementById('blockedCount').textContent = d.bloques;
  } catch (e) { console.error('Compteurs', e); alert('Compteurs : ' + e.message); }
}

function loadAll() { loadPeriod(); loadZone(); loadHistory(); loadSummary(); }

form.addEventListener('submit', e => { e.preventDefault(); page = 1; loadAll(); });
document.getElementById('reset').onclick = () => { form.reset(); page = 1; loadAll(); };
document.getElementById('prev').onclick = () => { if (page > 1) { page--; loadHistory(); } };
document.getElementById('next').onclick = () => { if (page < lastPage) { page++; loadHistory(); } };
document.getElementById('csv').onclick = () => location.href = '/dashboard/scans/export?' + qs({ format: 'csv' });
document.getElementById('pdf').onclick = () => location.href = '/dashboard/scans/export?' + qs({ format: 'pdf' });

loadAll();
</script>
@endpush
