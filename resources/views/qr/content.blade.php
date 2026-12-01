<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $qr->titre }}</title>
</head>
<body>
    <h1>{{ $qr->titre }} ({{ $qr->type }})</h1>
    <pre>{{ $qr->contenu }}</pre>
</body>
</html>