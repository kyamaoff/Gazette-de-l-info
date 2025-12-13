<?php
/*********************************************************
 *        Bibliothèque de fonctions spécifiques          *
 *        à l'application La gazette de L-INFO           *
 *********************************************************/


define('IS_DEV', true);  //true en phase de développement, false en phase de production

if (IS_DEV){
    // Force l'affichage des erreurs
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting( E_ALL );
}

define('BD_SERVER', 'mariadb-hostname'); // nom d'hôte ou adresse IP du serveur de base de données
define('BD_NAME', 'gazette_bd'); // nom de la base sur le serveur de base de données
define('BD_USER', 'gazette_user'); // nom de l'utilisateur de la base
define('BD_PASS', 'gazette_pass'); // mot de passe de l'utilisateur de la base


//_______________________________________________________________
/**
 * Affichage du début de la page HTML, des élements nav et header, jusqu'au tag ouvrant de l'élément main.
 *
 * @param  string  $titre       la partie du titre de la page après le |
 * @param  string  $prefixe     chemin relatif vers la racine du site
 * @param  ?string $pseudo      pseudo de l'utilisatueur si un utilisateur est authentifié, null sinon (déprécié, utilise $_SESSION si null)
 * @param  bool    $redacteur   true si l'utilisateur authentifié a la droit de rédacteur, false sinon (déprécié, récupéré de la BDD si non fourni)
 * @param  ?string $id          id de l'élément main, null si pas utilisé
 *
 * @return void
 */
function affDebutMenuEntete(string $titre, string $prefixe = '..', ?string $pseudo = null, bool $redacteur = false, ?string $id = null) : void {
    // Si pseudo n'est pas fourni, récupérer depuis la session
    if ($pseudo === null && estAuthentifie()) {
        $pseudo = $_SESSION['pseudo'];

        // Si redacteur n'est pas fourni, le récupérer depuis la base de données
        if (!$redacteur) {
            $bd = bdConnect();
            $redacteur = estRedacteur($bd);
            mysqli_close($bd);
        }
    }

    affDebut("La gazette de L-INFO | $titre", "$prefixe/styles/gazette.css");

    echo
        '<nav>',
            '<ul>',
                '<li><a href="', $prefixe, '/index.php">Accueil</a></li>',
                '<li><a href="', $prefixe, '/php/actus.php">Toute l\'actu</a></li>',
                '<li><a href="', $prefixe, '/php/recherche.php">Recherche</a></li>',
                '<li><a href="', $prefixe, '/php/redaction.php">La rédac\'</a></li>';
    if ($pseudo){
        echo
                '<li><a href="#">', htmlProtegerSorties($pseudo), '</a>',
                    '<ul>',
                        '<li><a href="', $prefixe, '/php/compte.php">Mon profil</a></li>',
                        $redacteur ? "<li><a href=\"$prefixe/php/nouveau.php\">Nouvel article</a></li>" : '',
                        '<li><a href="', $prefixe,'/php/deconnexion.php">Se déconnecter</a></li>',
                    '</ul>',
                '</li>';
    }
    else{
        echo    '<li><a href="', $prefixe,'/php/inscription.php">S\'inscrire</a></li>',
                '<li><a href="', $prefixe,'/php/connexion.php">Se connecter</a></li>';
    }
    echo

            '</ul>',
        '</nav>',
        '<header>',
            '<img src="', $prefixe, '/images/titre.png" alt="Image du titre | La gazette de L-INFO" width="780" height="83">',
            '<h1>', $titre, '</h1>',
        '</header>',
        '<main', $id ? " id='$id'": '', '>';

}

//_______________________________________________________________
/**
 * Affichage du pied et de la fin de la page (tag fermant de l'élément main + élément footer jusqu'à la fin)
 *
 * @return void
 */
function affPiedFin() : void {
    echo
        '</main>',
        '<footer>&copy; Licence Informatique - Juin 2025 - Tous droits réservés</footer>';
    affFin();
}

/**
 * Détermine si un l'id d'un article possède une image
 *
 * @param int $id   l'id de l'article qu'on veut vérifier
 *
 * @return bool     Retourne true en cas de succès sinon false
 */
function idHasImage(int $id): bool {
    $imgPath = __DIR__ . '/../upload/' . $id . '.jpg';
    return file_exists($imgPath);
}

/**
 * Retourne le chemin associé à l'id si elle existe sinon retourne
 * none.jpg
 * Attention le chemin de l'image est relatif (fonctionne uniquement dans le dossier principal)
 * il faudra ajouté '.' devant le chemin si on veut par exemple l'utilisé dans /php
 *
 * @param int $id   l'id de l'article
 *
 * @return string   le chemin vers l'image en cas de succès, sinon le chemin faire none.jpg
 */
function getImage(int $id): string {
    if (idHasImage($id)) {
        return './upload/' . $id . '.jpg';
    }
    return './images/none.jpg';
}


/**
 * Renvoie un objet mysqli_result permettant d'accéder
 * aux articles de la page courante.
 *
 * @param   mysqli  $bd     BDD
 * @param   int     $pos    Position du 1er article a affiché
 *                          sur la page courante
 *
 * @return  mysqli_result   Résultat de la requête
 */
function getArticles(mysqli $bd, int $pos) : mysqli_result {
    $sql = "SELECT arID, arTitre, arResume, arDatePubli
            FROM article
            ORDER BY arDatePubli DESC
            LIMIT $pos, " . PAGINATION;
    return bdSendRequest($bd, $sql);
}

/**
 * Compte le nombre total d'articles
 *
 * @param   mysqli  $bd     Objet mysqli
 *
 * @return  int             Nombre total d'articles
 */
function compterArticles(mysqli $bd) : int {
    $sql = "SELECT COUNT(*) as total FROM article";
    $res = bdSendRequest($bd, $sql);
    $row = mysqli_fetch_assoc($res);
    return $row['total'];
}

/**
 * Transforme la date au format YYYYMMDDHHSS vers le
 * format Mois Année
 *
 * @param   string  $date   Date (YYYYMMDDHHSS)
 *
 * @return  string          Date (Mois Année)
 */
function formatMoisAnnee(string $date) : string {
    $annee = substr($date, 0, 4);
    $mois = substr($date, 4, 2);

    $moisFr = [
        '01' => 'Janvier', '02' => 'Février', '03' => 'Mars',
        '04' => 'Avril', '05' => 'Mai', '06' => 'Juin',
        '07' => 'Juillet', '08' => 'Août', '09' => 'Septembre',
        '10' => 'Octobre', '11' => 'Novembre', '12' => 'Décembre'
    ];

    return $moisFr[$mois] . ' ' . $annee;
}

/**
 * Extrait le mois et l'année d'une date au format YYYYMMDDHHSS
 *
 * @param   string  $date   YYYYMMDDHHSS
 *
 * @return  string          YYYYMM
 */
function getMoisCle(string $date) : string {
    return substr($date, 0, 6);
}

/**
 * Regroupe les articles par mois
 *
 * @param   mysqli_result   $resultat   Résultat de la requête contenant les articles
 *
 * @return  array                       Tableau du type : [moisCle => [articles]]
 */
function getArticlesParMois(mysqli_result $resultat) : array {
    $articlesParMois = [];

    while ($article = mysqli_fetch_assoc($resultat)) {
        $moisCle = getMoisCle($article['arDatePubli']);

        if (!isset($articlesParMois[$moisCle])) {
            $articlesParMois[$moisCle] = [];
        }

        $articlesParMois[$moisCle][] = $article;
    }

    return $articlesParMois;
}

/**
 * Renvoie un objet mysqli_result permettant d'accéder
 * aux articles repondant aux critères de recherche
 *
 * @param   mysqli  $bd         BDD
 * @param   array   $criteres   critères de recherche
 *                              dans un tableau
 *
 * @return  mysqli_result       Résultat de la requête
 */
function rechercherArticles(mysqli $bd, array $criteres) : mysqli_result {
    $conditions = [];

    foreach ($criteres as $critere) {
        $critere = mysqli_real_escape_string($bd, $critere);
        $conditions[] = "(arTitre LIKE '%$critere%' OR arResume LIKE '%$critere%')";
    }

    $clause = implode(' AND ', $conditions);

    $sql = "SELECT arID, arTitre, arResume, arDatePubli
            FROM article
            WHERE $clause
            ORDER BY arDatePubli DESC";

    return bdSendRequest($bd, $sql);
}


/**
 * Affiche un article individuel
 *
 * @param   array   $article    Tableau associatif [
 *                              ["arID"] => id,
 *                              ["arTitre"] => titre de l'article]
 *                              ["arResume"] => resumé de l'article]]
 *
 * @return  void
 */
function affArticle(array $article) : void {
    $id = (int) $article['arID'];
    $titre = htmlProtegerSorties($article['arTitre']);
    $resume = htmlProtegerSorties($article['arResume']);
    $imagePath = getImage($id);

    echo '<article>',
            '<img src=".', htmlProtegerSorties($imagePath), '" alt="', htmlProtegerSorties($titre), '">',
            '<div class="article-resume">',
                '<h3>', $titre, '</h3>',
                '<p>', $resume, '</p>',
                '<a href="article.php?id=', $id, '">Lire l\'article</a>',
            '</div>',
         '</article>';
}

/**
 * Affiche une liste d'articles groupés par mois
 *
 * @param   mysqli_result   $resultat   requêtes contenant les articles
 *
 * @return  void
 */
function affListeArticles(mysqli_result $resultat) : void {
    $articlesParMois = getArticlesParMois($resultat);

    if (empty($articlesParMois)) {
        echo '<section>',
                '<h2>Résultats</h2>',
                '<p>Aucun article ne correspond aux critères de recherche.</p>',
            '</section>';
        return;
    }

    foreach ($articlesParMois as $moisCle => $articles) {
        $moisAnnee = formatMoisAnnee($articles[0]['arDatePubli']);

        echo '<section class="mois-section">',
             '<h2>', htmlProtegerSorties($moisAnnee), '</h2>';

        foreach ($articles as $article) {
            affArticle($article);
        }

        echo '</section>';
    }
}

/**
 * Ajoute un commentaire dans la base de données
 *
 * @param   mysqli  $bd         BDD
 * @param   string  $texte      commentaire
 * @param   int     $idArticle  article ID
 *
 * @return  bool|string         true si succès, message d'erreur sinon
 */
function ajouterCommentaireBDD(mysqli $bd, string $texte, int $idArticle) : bool|string {
    if (!estAuthentifie()) {
        return "Vous devez être connecté pour ajouter un commentaire";
    }

    $texte = trim($texte);
    if (empty($texte)) {
        return "Le commentaire ne peut pas être vide";
    }

    if (mb_strlen($texte) > 255) {
        return "Le commentaire ne peut pas dépasser 255 caractères.";
    }

    $pseudo = $_SESSION['pseudo'];

    $texte = mysqli_real_escape_string($bd, $texte);
    $pseudo = mysqli_real_escape_string($bd, $pseudo);

    $date = (int)date('YmdHi');

    $sql = "INSERT INTO commentaire (coArticle, coAuteur, coTexte, coDate)
            VALUES ($idArticle, '$pseudo', '$texte', $date)";

    $result = bdSendRequest($bd, $sql);

    if (!$result) {
        return "Erreur lors de l'ajout du commentaire";
    }

    return true;
}

/**
 * Supprime un commentaire si l'utilisateur connecté en est l'auteur ou auteur de l'article
 *
 * @param   mysqli      $bd
 * @param   int         $commentId
 * @return  bool        true si succès, false sinon (sans message d'erreur)
 */
function supprimerCommentaire(mysqli $bd, int $commentId) : bool {
    if (!estAuthentifie()) {
        return false;
    }

    $pseudo = mysqli_real_escape_string($bd, $_SESSION['pseudo']);

    $sql = "SELECT coAuteur, arAuteur
            FROM commentaire
            INNER JOIN article ON coArticle = arID
            WHERE coID = $commentId
            LIMIT 1";
    $result = bdSendRequest($bd, $sql);

    if (!$result || mysqli_num_rows($result) == 0) {
        return false;
    }

    $tab = mysqli_fetch_assoc($result);
    if ($tab['coAuteur'] !== $pseudo && $tab['arAuteur'] !== $pseudo) {
        return false;
    }

    $sqlDelete = "DELETE FROM commentaire WHERE coID = $commentId";
    $res = bdSendRequest($bd, $sqlDelete);

    return (bool)$res;
}

/**
 * Récupère les informations de l'utilisateur depuis la base de données.
 *
 * @param   mysqli              $bd     BDD
 * @param   string              $pseudo Pseudo de l'utilisateur
 * @return  array|false                 tableau des infos utilsateurs ou false (
 *                                      en cas d'erreurs)
 */
function getInfosUtilisateur(mysqli $bd, string $pseudo): array|false {
    $pseudoEchap = mysqli_real_escape_string($bd, $pseudo);

    $sql = "SELECT utNom, utPrenom, utEmail, utCivilite, utMailsPourris
            FROM utilisateur
            WHERE utPseudo = '$pseudoEchap'";

    $result = bdSendRequest($bd, $sql);

    if ($row = mysqli_fetch_assoc($result)) {
        return $row;
    }

    return false;
}

/**
 * Met à jour les informations personnelles de l'utilisateur.
 * @param   mysqli      $bd           BDD
 * @param   string      $pseudo       Pseudo de l'utilisateur à mettre à jour
 * @param   string      $civilite     Nouvelle civilité
 * @param   string      $nom          Nouveau nom
 * @param   string      $prenom       Nouveau prénom
 * @param   string      $email        Nouvel email
 * @param   int         $mailsPourris 0 ou 1
 * @return  bool                      true si la mise à jour a réussi, false sinon
 */
function updateInfosUtilisateur(mysqli $bd, string $pseudo, string $civilite, string $nom, string $prenom, string $email, int $mailsPourris): bool {
    $pseudoEchap = mysqli_real_escape_string($bd, $pseudo);
    $civiliteEchap = mysqli_real_escape_string($bd, $civilite);
    $nomEchap = mysqli_real_escape_string($bd, $nom);
    $prenomEchap = mysqli_real_escape_string($bd, $prenom);
    $emailEchap = mysqli_real_escape_string($bd, $email);

    $sql = "UPDATE utilisateur
            SET utCivilite = '$civiliteEchap',
                utNom = '$nomEchap',
                utPrenom = '$prenomEchap',
                utEmail = '$emailEchap',
                utMailsPourris = $mailsPourris
            WHERE utPseudo = '$pseudoEchap'";

    $result = bdSendRequest($bd, $sql);

    return $result === true;
}


/**
 * Met à jour le mot de passe de l'utilisateur.
 *
 * Ne surtout pas hashé le psuudo ( il sera hashé dans
 * la fonction)
 *
 * @param   mysqli      $bd                   BDD
 * @param   string      $pseudo               Pseudo de l'utilisateur
 * @param   string      $nouveauMotDePasse    Mot de passe en clair (non hashé)
 * @return  bool                              true si la mise à jour a réussi, false sinon
 */
function updateMotDePasse(mysqli $bd, string $pseudo, string $nouveauMotDePasse): bool {
    $pseudoEchap = mysqli_real_escape_string($bd, $pseudo);
    $hashMotDePasse = password_hash($nouveauMotDePasse, PASSWORD_DEFAULT);
    $hashEchap = mysqli_real_escape_string($bd, $hashMotDePasse);

    $sql = "UPDATE utilisateur
            SET utPasse = '$hashEchap'
            WHERE utPseudo = '$pseudoEchap'";

    $result = bdSendRequest($bd, $sql);

    return $result === true;
}


/**
 * Indique si l'utilisateur connecté possède le droit de rédacteur.
 *
 * @param   mysqli  $bd     BDD
 * @return  bool            true si l'utilisateur est rédacteur, false sinon
 */
function estRedacteur(mysqli $bd): bool {
    if(!estAuthentifie()) {
        return false;
    }
    $pseudoEchappe = mysqli_real_escape_string($bd, $_SESSION['pseudo']);
    $sql = "SELECT utRedacteur FROM utilisateur WHERE utPseudo = '$pseudoEchappe'";
    $res = bdSendRequest($bd, $sql);
    if ($row = mysqli_fetch_assoc($res)) {
        mysqli_free_result($res);
        return (bool)$row['utRedacteur'];
    }
    mysqli_free_result($res);
    return false;
}

/**
 * Insère un nouvel article dans la base de données
 */
function insertArticle(mysqli $bd, string $titre, string $resume, string $texte, string $pseudo): bool {
    $titreEchap = mysqli_real_escape_string($bd, $titre);
    $resumeEchap = mysqli_real_escape_string($bd, $resume);
    $texteEchap = mysqli_real_escape_string($bd, $texte);
    $pseudoEchap = mysqli_real_escape_string($bd, $pseudo);

    $dateCreation = date('YmdHs');
    $sql = "INSERT INTO article (arTitre, arResume, arTexte, arAuteur, arDatePubli)
                VALUES ('$titreEchap', '$resumeEchap', '$texteEchap', '$pseudoEchap', '$dateCreation')";

    $result = bdSendRequest($bd, $sql);

    return $result === true;
}

/**
 * Vérifie qu'une chaîne ne contient pas de tags HTML
 */
function checkNoHTML(string $chaine, string $nomChamp): string|false {
    if (trim($chaine) === '') {
        return "Le champ $nomChamp ne peut pas être vide.";
    }

    if ($chaine !== strip_tags($chaine)) {
        return "Le champ $nomChamp ne doit pas contenir de balises HTML.";
    }

    return false;
}

/**
 * Valide un fichier image uploadé selon les critères spécifiés.
 *
 * @param array $file Le tableau $_FILES['image']
 * @return string Message d'erreur si invalide, chaîne vide sinon
 */
function validateImage(array $file): string {
    $err = '';

    switch ($file['error']) {
        case 1:
        case 2:
            $err = "'{$file['name']}' est trop gros (plus de 100 Ko).";
            break;
        case 3:
            $err = "Erreur de transfert de '{$file['name']}'.";
            break;
        case 4:
            // Pas d'image, mais comme on vérifie si présente, cela ne devrait pas arriver ici
            break;
        default:
            $err = "Erreur inconnue lors de l'upload de l'image.";
    }

    // Vérification supplémentaire de la taille (anti-piratage)
    if ($err === '' && $file['size'] > CONST_FILE_SIZE_MAX) {
        $err = "'{$file['name']}' est trop gros (plus de 100 Ko). Tentative de piratage ?";
    }

    // Vérification de l'extension
    if ($err === '') {
        $nom = $file['name'];
        $ext = strtolower(substr($nom, strrpos($nom, '.')));
        if ($ext !== '.jpg' && $ext !== '.jpeg') {
            $err = "Extension du fichier non autorisée. Seuls les fichiers JPG sont acceptés.";
        }
    }

    // Vérification du type MIME et des dimensions
    if ($err === '') {
        $infoImage = @getimagesize($file['tmp_name']);
        if ($infoImage === false) {
            $err = "Le fichier n'est pas une image valide.";
        } elseif ($infoImage['mime'] !== 'image/jpeg') {
            $err = "Type de fichier non autorisé. Seuls les fichiers JPG sont acceptés.";
        } else {
            $width = $infoImage[0];
            $height = $infoImage[1];
            if ($height === 0 || abs(($width / $height) - (4 / 3)) > 0.01) {
                $err = "L'image doit être au format 4/3.";
            }
        }
    }

    return $err;
}

/**
 * Traite et upload l'image : redimensionne si nécessaire et déplace vers upload/id.jpg
 *
 * @param array $file Le tableau $_FILES['image']
 * @param int $id L'ID de l'article
 * @return string Message d'erreur si échec, chaîne vide sinon
 */
function processAndUploadImage(array $file, int $id): string {
    if (!@is_uploaded_file($file['tmp_name'])) {
        return "une erreur interne est survenue lors du transfert de l'image.";
    }

    $path = '../upload/' . $id . '.jpg';

    // Redimensionnement si nécessaire
    list($width, $height) = getimagesize($file['tmp_name']);
    if ($width !== 248 || $height !== 186) {
        $src = @imagecreatefromjpeg($file['tmp_name']);
        if ($src === false) {
            return "une erreur est survenue lors du redimensionnement de l'image.";
        }
        $dst = @imagescale($src, 248, 186);
        if ($dst === false) {
            imagedestroy($src);
            return "une erreur est survenue lors du redimensionnement de l'image.";
        }
        if (!@imagejpeg($dst, $path, 90)) {
            imagedestroy($src);
            imagedestroy($dst);
            return "une erreur est survenue lors de l'enregistrement de l'image.";
        }
        imagedestroy($src);
        imagedestroy($dst);
    } else {
        if (!@move_uploaded_file($file['tmp_name'], $path)) {
            return "une erreur interne est survenue lors du transfert de l'image.";
        }
    }

    return '';
}
