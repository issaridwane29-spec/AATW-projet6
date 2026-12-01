<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code indisponible</title>
</head>
<body>
    <h1>QR Code indisponible</h1>
    <p><strong>Code :</strong> {{ $qr->code_court }} — {{ $qr->titre }}</p>

    @if ($reason === 'inactive')
        <p>Ce QR code est actuellement désactivé.</p>
    @else
        <p>Ce QR code a atteint son quota maximum de scans ({{ $qr->nb_scans_actuel }} / {{ $qr->nb_scans_max }}) ou a expiré.</p>
    @endif
</body>
</html>