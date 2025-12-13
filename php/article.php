<?php

// chargement des bibliothèques de fonctions
require_once('./bibli_gazette.php');
require_once('./bibli_generale.php');

// Démarrage de la session
session_start();

// bufferisation des sorties
ob_start();

$id = verifParamGET();
$msgPubliCm = ['message' => '', 'type' => ''];
if (isset($_SESSION['msgCommentaire'])) {
    $msgPubliCm = $_SESSION['msgCommentaire'];
    unset($_SESSION['msgCommentaire']);
}

if (is_int($id)){ // $res est égal à l'identifiant de l'article
    // connexion au serveur de BdD (une seule connexion dans le script !)
    $bd = bdConnect();
    traiterCommentaire($bd,$id);
    traiterSuppressionCommentaire($bd,$id);
    $res = bdSelectInfosArticleL($bd, $id);
    // Fermeture de la connexion au serveur de BdD, réalisée le plus tôt possible
    mysqli_close($bd);
} else {
    $res = $îd;
}

if (is_string($res)){
    // l'élément main ne doit pas avoir d'id en cas d'erreur (cf. feuille de styles)
    affDebutMenuEntete('Article');
    affErreurL($res);
}
else{ // $res est un objet mysqli_result
    affDebutMenuEntete('Article', id:'article');
    // encapsulation des caractéristiques de l'article dans du code HTML
    affArticleCommentairesL($res, $msgPubliCm);
}
affPiedFin();

// envoi du buffer et fin de la bufferisation
// facultatif car fait automatiquement par PHP
ob_end_flush();


/*********************************************************
 *
 * Définitions des fonctions locales de la page
 *
 *********************************************************/
//_______________________________________________________________
/**
 * Vérification des paramètres reçus dans l'URL, c'est-à-dire dans $_GET
 *
 * @return  int|string      entier identifiant de l'article si pas d'erreur, string contenant un message d'erreur sinon
 */
function verifParamGET() : int|string{
    // $_GET est un tableau superglobal, il est donc accessible directement dans toutes les fonctions.
    // Par conséquent, il n'est pas nécessaire de le transmettre en paramètre à la fonction.
    if (count($_GET) != 1 OR ! isset($_GET['id'])){
    // ou
    //if (! parametresControle('get', ['id'])){
        return 'Il faut utiliser une URL de la forme : http://..../php/article.php?id=XXX';
    }
    if (! estEntier($_GET['id'])){
        return 'L\'identifiant doit être un entier';
    }

    $id = (int)$_GET['id'];
    // il n'y a plus d'erreur ou d'attaque possible après ce transtypage.

    if ($id <= 0){
        return 'L\'identifiant doit être un entier strictement positif';
    }
    return $id; // fin sans erreur
}

//_______________________________________________________________
/**
 * Récupération en BdD des caractéristiques de l'article, des informations sur son auteur,
 * et de ses éventuelles commentaires
 *
 * @param   mysqli            $bd     Objet connecteur sur la base de données
 * @param   int               $id     Identifiant de l'article
 *
 * @return  mysqli_result|string      objet permettant d'accéder aux données si article trouvé, string avec un message d'erreur sinon
 */
function bdSelectInfosArticleL(mysqli $bd, int $id) : mysqli_result|string{
    // Récupération de l'article, des informations sur son auteur,
    // et de ses éventuelles commentaires
    // $id est un entier, donc pas besoin de le protéger avec mysqli_real_escape_string()
    $sql = "SELECT *
            FROM (article INNER JOIN utilisateur ON arAuteur = utPseudo)
            LEFT OUTER JOIN commentaire ON arID = coArticle
            WHERE arID = $id
            ORDER BY coDate DESC, coID DESC";

    $result = bdSendRequest($bd, $sql);

    // pas d'articles --> fin de la fonction
    if (mysqli_num_rows($result) == 0) {
        // Libération de la mémoire associée au résultat de la requête
        mysqli_free_result($result);
        return "L'article d'identifiant \"$id\" n'a pas été trouvé dans la base de données";
    }
    return $result; // fin sans erreur
}

//_______________________________________________________________
/**
 * Affichage du de l'article et de ses éventuels commentaires
 *
 * @param   mysqli_result   $result     objet permettant d'accéder aux données sélectionnées
 *
 * @return  void
 */
function affArticleCommentairesL(mysqli_result $result, array $msgPubliCm) : void {
    $tab = mysqli_fetch_assoc($result);

    // Mise en forme du prénom et du nom de l'auteur pour affichage dans le pied du texte de l'article
    // Exemple :
    // - pour 'johNnY' 'bigOUde', cela donne 'J. Bigoude'
    // - pour 'éric' 'merlet', cela donne 'É. Merlet'
    // À faire avant la protection avec htmlentities() à cause des éventuels accents
    $auteur = upperCaseFirstLetterLowerCaseRemainderL(mb_substr($tab['utPrenom'], 0, 1, encoding:'UTF-8')) . '. ' . upperCaseFirstLetterLowerCaseRemainderL($tab['utNom']);

    // ATTENTION : protection contre les attaques XSS, à ne pas oublier !!!
    $auteur = htmlProtegerSorties($auteur);

    // ATTENTION : protection contre les attaques XSS, à ne pas oublier !!!
    $tab = htmlProtegerSorties($tab);

    // la protection des sorties est réalisée au dernier moment, juste avant l'encapsulation des chaînes

    $arID = (int)$tab['arID'];
    // issues de la BdD dans le code HTML
    $showImg = idHasImage($arID);
    $user = NULL;
    if(estAuthentifie()) {
        $user = $_SESSION['pseudo'];
    }
    affGestionArticle($arID, $tab['utPseudo']);
    echo
            '<article>',
                '<h3>', $tab['arTitre'], '</h3>',
                $showImg ? '<img src=".' . getImage($arID) . '" alt="Photo d\'illustration | ' . $tab['arTitre'] . '">' : '',
                $tab['arTexte'],
                '<footer>',
                    'Par <a href="redaction.php#', $tab['utPseudo'], '">', $auteur, '</a>. ',
                    'Publié le ', dateIntToStringL($tab['arDatePubli']),
                    isset($tab['arDateModif']) ? ', modifié le '. dateIntToStringL($tab['arDateModif']) : '',
                '</footer>',
            '</article>';

    //pour accéder une seconde fois au premier enregistrement de la sélection
    mysqli_data_seek($result, 0);

    // Génération du début de la zone de commentaires
    echo '<section>',
            '<h2>Réactions</h2>';

    // s'il existe des commentaires, on les affiche un par un.
    if (isset($tab['coID'])) {

        echo '<ul>';
        while ($tab = mysqli_fetch_assoc($result)) {
            $estAuteur = $user == $tab['coAuteur'] || $user == $tab["arAuteur"];
            echo '<li ', $estAuteur ? 'class="estAuteur"' : '','>',
                    '<p>Commentaire de <strong>', htmlProtegerSorties($tab['coAuteur']),
                        '</strong>, le ', dateIntToStringL($tab['coDate']),
                    '</p>',
                    '<blockquote>', htmlProtegerSorties($tab['coTexte']), '</blockquote>';

            if ($estAuteur) {
                echo '<form action="article.php?id=', $arID, '" method="post">',
                        '<input type="hidden" name="commentId" value="', $tab['coID'], '">',
                        '<input id="suprCom" type="submit" name="btnSupprimer" value="Supprimer le commentaire">',
                     '</form>';
            }
            echo '</li>';
        }
        echo '</ul>';
    }
    // sinon on indique qu'il n'y a pas de commentaires
    else {
        echo '<p>Il n\'y a pas de commentaire pour cet article. </p>';
    }


    if(estAuthentifie())  {
        AjouterCommentaire($arID, $msgPubliCm);
        echo '</section>';
    } else {
        echo
        '<p>',
        '<a href="./connexion.php">Connectez-vous</a> ou <a href="./inscription.php">inscrivez-vous</a> pour pouvoir commenter cet article !',
        '</p>',
        '</section>';
    }

    // Libération de la mémoire associée au résultat de la requête
    mysqli_free_result($result);
}


//_______________________________________________________________
/**
 * Conversion d'une date format AAAAMMJJHHMM au format JJ mois AAAA à HHhMM
 *
 * @param  int      $date   la date à afficher.
 *
 * @return string           la chaîne qui représente la date
 */
function dateIntToStringL(int $date) : string {
    // les champs date (coDate, arDatePubli, arDateModif) sont de type BIGINT dans la base de données
    // donc pas besoin de les protéger avec htmlentities()

    // si un article a été publié avant l'an 1000, ça marche encore :-)
    $minutes = substr($date, -2);
    $heure = (int)substr($date, -4, 2); //conversion en int pour supprimer le 0 de '07' pax exemple
    $jour = (int)substr($date, -6, 2);
    $mois = substr($date, -8, 2);
    $annee = substr($date, 0, -8);

    $months = getArrayMonths();

    return $jour. ' '. mb_strtolower($months[$mois - 1], encoding:'UTF-8'). ' '. $annee . ' à ' . $heure . 'h' . $minutes;
}


//___________________________________________________________________
/**
 * Renvoie une copie de la chaîne UTF8 transmise en paramètre après avoir mis sa
 * première lettre en majuscule et toutes les suivantes en minuscule
 *
 * @param  string   $str    la chaîne à transformer
 *
 * @return string           la chaîne résultat
 */
function upperCaseFirstLetterLowerCaseRemainderL(string $str) : string {
    $str = mb_strtolower($str, encoding:'UTF-8');
    $fc = mb_strtoupper(mb_substr($str, 0, 1, encoding:'UTF-8'));
    return $fc.mb_substr($str, 1, encoding:'UTF-8');
}


//_______________________________________________________________
/**
 * Affichage d'un message d'erreur dans une zone dédiée de la page.
 *
 * @param  string  $msg    le message d'erreur à afficher.
 *
 * @return void
 */
function affErreurL(string $message) : void {
    echo
        '<section>',
            '<h2>Oups, il y a eu une erreur...</h2>',
            '<p>La page que vous avez demandée a terminé son exécution avec le message d\'erreur suivant :</p>',
            '<blockquote>', $message, '</blockquote>',
        '</section>';
}


function AjouterCommentaire(int $id, array $msg) : bool {
    if(!estAuthentifie()) {
        return false;
    }

    echo '<div id="commentaire">',
            '<h3>Ajoutez un commentaire</h3>';

    if (!empty($msg['message'])) {
        echo '<div id="', $msg['type'], '">',
                $msg['message'],
             '</div>';
    }

    echo '<form action="article.php?id=', $id, '#commentaire" method="post">',
                '<textarea name="txtCom" rows="20" cols="80" maxlength="255"></textarea>',
                '<input type="submit" name="btnPublier" value="Publier ce commentaire">',
            '</form>',
        '</div>';

    return true;
}

/**
 * Traite le formulaire d'ajout de commentaire
 * → Redirection systématique (PRG) + message stocké dans $_SESSION['msgCommentaire']
 *
 * @param   int     $id     ID de l'article
 * @return  void
 */
function traiterCommentaire(mysqli $bd, int $id) : void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['btnPublier'])) {
        return;
    }

    $msg = ['message' => '', 'type' => ''];

    if (!estAuthentifie()) {
        $msg = ['message' => 'Vous devez être connecté pour commenter.', 'type' => 'erreurs'];
    }
    elseif (!isset($_POST['txtCom'])) {
        $msg = ['message' => 'Erreur de transmission du commentaire.', 'type' => 'erreurs'];
    }
    else {
        $text = $_POST['txtCom'];
        $resultat = ajouterCommentaireBDD($bd, $text, $id);

        if ($resultat === true) {
            $msg = [
                'message' => 'Votre commentaire a été publié avec succès !',
                'type'    => 'succes'
            ];
        } else {
            $msg = ['message' => $resultat, 'type' => 'erreurs'];
        }
    }
    $_SESSION['msgCommentaire'] = $msg;
    header("Location: article.php?id={$id}#commentaire");
    exit();
}

/**
 * Traite la suppression d'un commentaire
 *
 * @param   int     $idArticle  ID de l'article (pour redirection)
 *
 * @return  void
 */
function traiterSuppressionCommentaire(mysqli $bd, int $idArticle) : void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['btnSupprimer']) || !isset($_POST['commentId'])) {
        return;
    }

    $commentId = (int)$_POST['commentId'];
    $bd = bdConnect();
    $resultat = supprimerCommentaire($bd, $commentId);
    mysqli_close($bd);

    if ($resultat === true) {
        header("Location: article.php?id=$idArticle");
        exit();
    }
}


/**
 * Affiche le bandeau de gestion d'un article
 *
 * @param int    $idArticle     ID de l'article affiché
 * @param string $pseudoAuteur  Pseudo de l'auteur
 * @return void
 */
function affGestionArticle(int $idArticle, string $pseudoAuteur) : void {
    if (!estAuthentifie() || $_SESSION['pseudo'] !== $pseudoAuteur) {
        return;
    }

    echo '<section class="gestionArticle">',
            '<p>Vous êtes l’auteur de cet article, <a href="edition.php?id=', $idArticle, '">cliquez ici pour le modifier</a>.</p>',
         '</section>';
}
