<?php

require_once __DIR__ . '/bibli_gazette.php';
require_once __DIR__ . '/bibli_generale.php';

session_start();

ob_start();
/**
 * Affiche les résultats de recherche d'articles
 *
 * @param   array   $criteres   Tableau des critères de recherche
 *
 * @return  void
 */
function affRechercheArticles(array $criteres) : void {
    $bd = bdConnect();

    $resultat = rechercherArticles($bd, $criteres);
    affListeArticles($resultat);
    mysqli_close($bd);
}

/**
 * Affiche le formulaire de recherche et un message éventuel
 *
 * @param   string  $message    Message à afficher
 * @param   string  $type       Type du message ("succes", "erreurs")
 *
 * @return  void
 */
function affRecherche(string $message, string $type) : void {
    $rechercheValue = isset($_POST['recherche']) ? htmlProtegerSorties($_POST['recherche']) : '';

    echo '<section id="recherche">',
            '<h2>Rechercher des articles</h2>',
            '<p>Les critères de recherche doivent faire au moins 3 caractères pour être pris en compte.</p>',
            '<div class="container">',
                '<div', (!empty($type) ? ' id="' . htmlProtegerSorties($type) . '"' : ''), '>',
                    (!empty($message) ? '<span>' . htmlProtegerSorties($message) . '</span>' : ''),
                '</div>',
            '</div>',
            '<form action="recherche.php" method="post">',
                '<table>',
                    '<tr>',
                        '<td>',
                            '<input type="text" name="recherche" id="txtRecherche" value="', $rechercheValue, '">',
                        '</td>',
                        '<td>',
                            '<input type="submit" name="btnRecherche" id="btnRecherche" value="Rechercher">',
                        '</td>',
                    '</tr>',
                '</table>',
            '</form>',
        '</section>';

}

/**
 * Traite la recherche soumise par l’utilisateur
 *
 * @return  array   [["message"] => soit un message d'erreur
 *                  ou les critères utilisés,
 *                  ["type"] => type du message de retour :
 *                  erreurs ou succes,
 *                  ["criteres"] => les critères utilisés en
 *                  ca de succès]
 * ]
 */
function traitementRecherche() : array {
    if(!isset($_POST['recherche'])) {
        return [];
    }

    $str = trim($_POST['recherche']);

    if (mb_strlen($str) === 0) {
        return [
            "message" => "Le ou les critères de recherche ne sont pas valides",
            "type" => "erreurs"
        ];
    }

    $args = explode(" ", $str);
    $validArgs = [];
    foreach ($args as $arg) {
        if (mb_strlen($arg) >= 3) {
            $validArgs[] = $arg;
        }
    }

    if (empty($validArgs)) {
        return [
            "message" => "Le ou les critères de recherche ne sont pas valides",
            "type" => "erreurs"
        ];
    }

    return [
        "message" => 'Critères de recherche utilisés : "' . implode('" "', $validArgs) . '"',
        "type" => "succes",
        "criteres" => $validArgs
    ];
}


$res = ["message" => "", "type" => ""];
affDebutMenuEntete('Inscription');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnRecherche'])) {
    $res = traitementRecherche();
}

affRecherche($res["message"], $res["type"]);

if(!empty($res["criteres"])) {
    affRechercheArticles($res["criteres"]);
}

affPiedFin();
ob_end_flush();
