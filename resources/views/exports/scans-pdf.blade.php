<html>
<head>
<meta charset="UTF-8">
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 11px; }
  table { width: 100%; border-collapse: collapse; }
  th, td { border: 1px solid #ccc; padding: 4px; text-align: left; }
  th { background: #eee; }
</style>
</head>
<body>
  <h2>Rapport des scans</h2>
  <p>
    Généré le {{ $date->format('d/m/Y H:i') }}<br>
    Période : {{ $filters['from'] ?? 'début' }} au {{ $filters['to'] ?? "aujourd'hui" }}<br>
    @if(!empty($filters['country'])) Pays : {{ $filters['country'] }}<br> @endif
    @if(!empty($filters['qr_id'])) QR code : {{ $filters['qr_id'] }}<br> @endif
    @if(!empty($filters['city'])) Ville : {{ $filters['city'] }}<br> @endif
    @if(!empty($filters['ip'])) Préfixe IP : {{ $filters['ip'] }}<br> @endif
    Total de scans : {{ $total }}<br>
    @if($total > $scans->count()) Rapport limité aux {{ $scans->count() }} scans les plus récents. Utilisez le CSV pour le rapport complet.<br> @endif
  </p>
  <table>
    <tr><th>Date</th><th>QR</th><th>IP</th><th>Pays</th><th>Ville</th><th>Statut</th></tr>
    @foreach($scans as $s)
      <tr>
        <td>{{ $s->scanned_at->format('d/m/Y H:i') }}</td>
        <td>{{ $s->qr_id }}</td>
        <td>{{ $s->ip_address }}</td>
        <td>{{ $s->country }}</td>
        <td>{{ $s->city }}</td>
        <td>{{ $s->bloque ? 'Bloqué' : 'Valide' }}</td>
      </tr>
    @endforeach
  </table>
</body>
</html>