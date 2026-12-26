<?php

return [

    // Dossier de stockage des documents, partagé avec enovapi. Chemin relatif à la racine du projet.
    'uploads_path' => base_path(env('UPLOADS_PATH', 'storage/app/uploads/')),

    // Taille maximale d'un fichier envoyé, en kilo-octets.
    'taille_max_ko' => 10240,

    // Durée de validité du QR code de signature, en minutes.
    'qr_validite_minutes' => 30,

    // Adresse du site vue depuis le téléphone du client (ex. http://192.168.1.10:8000).
    // Vide : on utilise l'adresse ouverte par le commercial.
    'signature_url' => env('SIGNATURE_PUBLIC_URL'),

];
