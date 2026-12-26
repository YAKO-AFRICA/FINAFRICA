<?php

function Refgenerate($table,$init,$key)
{
    $latest = $table::latest('id')->first();
    if (! $latest) {
        return $init.'-00001';
    }

    $string = preg_replace("/[^0-9\.]/", '', $latest->$key);

    return $init.'-' . sprintf('%05d',$string+1);
}

/**
 * Prochain numéro de bulletin libre : on continue la série du produit, en sautant les numéros
 * déjà pris par un autre produit (le numéro est unique dans toute la table).
 */
function RefgenerateBulletin($table, $codeProduit, $key, $init)
{
    // Tri par longueur d'abord : dans un champ texte, « 9 » passerait avant « 10 ».
    $dernier = $table::where('codeproduit', $codeProduit)
        ->whereNotNull($key)
        ->whereRaw("LENGTH($key) <= 18")
        ->orderByRaw("LENGTH($key) DESC")
        ->orderByDesc($key)
        ->limit(50)
        ->pluck($key)
        ->first(fn ($numero) => ctype_digit((string) $numero));

    $suivant = $dernier === null ? (int) ($init . '1') : (int) $dernier + 1;

    while (true) {
        $candidats = array_map('strval', range($suivant, $suivant + 199));
        $pris = $table::whereIn($key, $candidats)->pluck($key)->map(fn ($numero) => (string) $numero)->all();

        if ($libres = array_diff($candidats, $pris)) {
            return reset($libres);
        }

        $suivant += 200;
    }
}

function nombreEnLettre($nombre) {
    $unites = array('zero', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf', 'dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize', 'dix-sept', 'dix-huit', 'dix-neuf');
    $dizaines = array('', 'dix', 'vingt', 'trente', 'quarante', 'cinquante', 'soixante', 'soixante-dix', 'quatre-vingts', 'quatre-vingt-dix');
    $centaines = array('', 'cent', 'deux cents', 'trois cents', 'quatre cents', 'cinq cents', 'six cents', 'sept cents', 'huit cents', 'neuf cents');

    if ($nombre < 20) {
        return $unites[$nombre];
    } elseif ($nombre < 100) {
        return $dizaines[floor($nombre / 10)] . ($nombre % 10 > 0 ? ' ' . $unites[$nombre % 10] : '');
    } elseif ($nombre < 1000) {
        return $centaines[floor($nombre / 100)] . ($nombre % 100 > 0 ? ' ' . nombreEnLettre($nombre % 100) : '');
    } elseif ($nombre < 1000000) {
        return nombreEnLettre(floor($nombre / 1000)) . ' mille' . ($nombre % 1000 > 0 ? ' ' . nombreEnLettre($nombre % 1000) : '');
    } elseif ($nombre < 1000000000) {
        return nombreEnLettre(floor($nombre / 1000000)) . ' million' . ($nombre % 1000000 > 0 ? ' ' . nombreEnLettre($nombre % 1000000) : '');
    } else {
        return nombreEnLettre(floor($nombre / 1000000000)) . ' milliard' . ($nombre % 1000000000 > 0 ? ' ' . nombreEnLettre($nombre % 1000000000) : '');
    }
}






?>