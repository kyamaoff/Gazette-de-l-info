<?php

// chargement des bibliothèques de fonctions
require_once __DIR__ . '/bibli_gazette.php';
require_once __DIR__ . '/bibli_generale.php';

// bufferisation des sorties
ob_start();

affDebutMenuEntete('Inscription');

echo '<section>',
        '<h2>Avec une boucle foreach :</h2>',
        '<pre>';
foreach($_POST as $cle => $valeur) {
    echo htmlProtegerSorties($cle), ' => ', htmlProtegerSorties($valeur), "\n";
}

echo '</pre>',
        '</section>',
        '<section>',
        '<h2>Avec var_dump() :</h2>',
        '<pre>';

var_dump($_POST);
echo '</pre>',
        '</section>',
        '<section>',
        '<h2>Avec print_r() :</h2>',
        '<pre>';
print_r($_POST);

echo '</pre>',
        '</section>';


affPiedFin();
ob_end_flush();
