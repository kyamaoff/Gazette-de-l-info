<?php
require_once('./bibli_gazette.php');
require_once('./bibli_generale.php');

session_start();
ob_start();
define('PAGINATION', 4);

/**
 * Affiche la liste des articles groupés par mois avec pagination
 *
 * @return  void
 */
function affPaginationArticles() : void {
    $bd = bdConnect();

    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    if ($page < 1) {
        $page = 1;
    }

    $pos = ($page - 1) * PAGINATION;

    $nbTotal = compterArticles($bd);
    $resultat = getArticles($bd, $pos);

    affPagination($nbTotal, $page, PAGINATION);
    affListeArticles($resultat);

    mysqli_close($bd);
}


affDebutMenuEntete("L'actu");

affPaginationArticles();

affPiedFin();

ob_end_flush();

