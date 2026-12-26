<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Pièce d'identité</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; }
        h4 { margin: 0 0 8px; }
        .face { height: 480px; }
        img { max-width: 100%; max-height: 430px; }
    </style>
</head>
<body>
    <div class="face"><h4>Recto</h4><img src="data:image/jpeg;base64,{{ $recto }}"></div>
    <div class="face"><h4>Verso</h4><img src="data:image/jpeg;base64,{{ $verso }}"></div>
</body>
</html>
