<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Signature</title>
    <style>
        body { font-family: system-ui, Arial, sans-serif; text-align: center; padding: 15vh 24px; color: #222; }
        h1 { font-size: 1.4rem; color: #076633; }
    </style>
</head>
<body>
    @if ($signe)
        <h1>Merci, votre signature est enregistrée.</h1>
        <p>Vous pouvez fermer cette page.</p>
    @else
        <h1>Ce lien n'est plus valable.</h1>
        <p>Demandez un nouveau QR code à votre conseiller.</p>
    @endif
</body>
</html>
