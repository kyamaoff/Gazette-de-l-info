<?php
require_once('./bibli_gazette.php');
require_once('./bibli_generale.php');

session_start();
ob_start();

if (estAuthentifie()) {
    header("Location: ../index.php");
}

affDebutMenuEntete('Connexion');

$erreurs = traitementConnexion();
affFormulaire($erreurs);
affPiedFin();
ob_end_flush();

/**
 * Traite la tentative de connexion.
 *
 * En cas d'erreurs renvoie un tableau d'erreurs
 * sinon redirige l'utilisateur vers la page précedente
 *
 * @return array    tableau des erreurs ( si vide aucune erreurs)
 */
function traitementConnexion(): array {
    $erreurs = [];

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return $erreurs;
    }

    $pseudo = isset($_POST['pseudo']) ? trim((string) $_POST['pseudo']) : '';
    $password = isset($_POST['passe']) ? (string) $_POST['passe'] : '';

    if ($pseudo === '') {
        $erreurs[] = "Le pseudo est requis.";
    }

    $bd = bdConnect();

    $res = erreursAuthentification($bd, $pseudo, $password);
    if($res  !== false )  {
        $erreurs[] = $res;
    }

    mysqli_close($bd);

    if (!empty($erreurs)) {
        return $erreurs;
    }

    $_SESSION['pseudo'] = $pseudo;

    header("Location: ../index.php");
    exit();

}


/**
 * Affiche les erreurs si présentes, puis le formulaire de connexion.
 * @param   array        $erreurs  tableau d'erreurs
 *
 * @return void
 */
function affFormulaire(array $erreurs) : void {
    $pseudoValue = isset($_POST['pseudo']) ? htmlProtegerSorties($_POST['pseudo']) : '';


    echo '<section>',
            '<h2>Connexion</h2>',
            '<p>Pour vous authentifier, remplissez le formulaire ci-dessous.</p>';

    if (!empty($erreurs)) {
        echo '<div id="erreurs">';
        echo '<p>Les erreurs suivantes ont étaient détectées lors de l\'inscription :</p>',
                '<ul>';
        foreach ($erreurs as $erreur) {
            echo '<li>', htmlProtegerSorties($erreur), '</li>';
        }
        echo '</ul>';
        echo '</div>';
    }

    echo '<form action="connexion.php" method="post">',
            '<table>';

    affLigneInput('text', 'pseudo', 'txtPseudo', 'Pseudo :', $pseudoValue);
    affLigneInput('password', 'passe', 'txtPassword', 'Mot de passe :', '');

    echo '<tr>',
            '<td colspan="2">',
                '<input type="submit" name="btnConnexion" value="Se connecter">',
                ' ',
                '<input type="reset" value="Annuler">',
            '</td>',
            '</tr>',

            '</table>',
            '</form>',
            '<p>Pas encore inscrit ? N\'attendez pas, <a href="./inscription.php">inscrivez-vous</a>.</p>',
         '</section>';
}
