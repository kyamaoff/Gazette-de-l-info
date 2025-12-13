<?php

/*********************************************************
 *        Bibliothèque de fonctions génériques
 *
 * Les régles de nommage sont les suivantes.
 * Les noms des fonctions respectent la notation camel case.
 *
 * Ils commencent en général par un terme définisant le "domaine" de la fonction :
 *  aff   la fonction affiche du code html / texte destiné au navigateur
 *  html  la fonction renvoie du code html / texte
 *  bd    la fonction gère la base de données
 *
 * Les fonctions qui ne sont utilisés que dans un seul script
 * sont définies dans ce script et les noms de ces fonctions se
 * sont suffixées avec la lettre 'L'.
 *
 *********************************************************/

//_______________________________________________________________
/**
 * Affichage du début de la page HTML (jusqu'au tag ouvrant de l'élément body).
 *
 * @param  string  $titre       le titre de la page
 * @param  string  $stylesheet  le chemin vers la feuille de style
 *
 * @return void
 */
function affDebut(string $titre, string $stylesheet) : void {
    echo
        '<!doctype html>',
        '<html lang="fr">',
        '<head>',
            '<title>', $titre, '</title>',
            '<meta charset="UTF-8">',
            '<link rel="stylesheet" type="text/css" href="', $stylesheet, '">',
        '</head>',
        '<body>';
}

//_______________________________________________________________
/**
 * Affichage de la fin de la page HTML.
 *
 * @return void
 */
function affFin() : void {
    echo
        '</body></html>';
}

//____________________________________________________________________________
/**
 * Arrêt du script si erreur de base de données
 *
 * Affichage d'un message d'erreur, puis arrêt du script
 * Fonction appelée quand une erreur 'base de données' se produit :
 *      - lors de la phase de connexion au serveur MySQL ou MariaDB
 *      - ou lorsque l'envoi d'une requête échoue
 *
 * @param array    $err    Informations utiles pour le débogage
 *
 * @return void
 */
function bdErreurExit(array $err):void {
    ob_end_clean(); // Suppression de tout ce qui a pu être déjà généré

    echo    '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8">',
            '<title>Erreur',
            IS_DEV ? ' base de données': '', '</title>',
            '</head><body>';
    if (IS_DEV){
        // Affichage de toutes les infos contenues dans $err
        echo    '<h4>', $err['titre'], '</h4>',
                '<pre>',
                    '<strong>Erreur mysqli</strong> : ',  $err['code'], "\n",
                    $err['message'], "\n";
        if (isset($err['autres'])){
            echo "\n";
            foreach($err['autres'] as $cle => $valeur){
                echo    '<strong>', $cle, '</strong> :', "\n", $valeur, "\n";
            }
        }
        echo    "\n",'<strong>Pile des appels de fonctions :</strong>', "\n", $err['appels'],
                '</pre>';
    }
    else {
        echo 'Une erreur s\'est produite';
    }

    echo    '</body></html>';

    if (! IS_DEV){
        // Mémorisation des erreurs dans un fichier de log
        $fichier = @fopen('error.log', 'a');
        if($fichier){
            fwrite($fichier, '['.date('d/m/Y').' '.date('H:i:s')."]\n");
            fwrite($fichier, $err['titre']."\n");
            fwrite($fichier, "Erreur mysqli : {$err['code']}\n");
            fwrite($fichier, "{$err['message']}\n");
            if (isset($err['autres'])){
                foreach($err['autres'] as $cle => $valeur){
                    fwrite($fichier,"{$cle} :\n{$valeur}\n");
                }
            }
            fwrite($fichier,"Pile des appels de fonctions :\n");
            fwrite($fichier, "{$err['appels']}\n\n");
            fclose($fichier);
        }
    }
    exit(1);        // ==> ARRET DU SCRIPT
}

//____________________________________________________________________________
/**
 * Ouverture de la connexion à la base de données en gérant les erreurs.
 *
 * En cas d'erreur de connexion, une page "propre" avec un message d'erreur
 * adéquat est affiché ET le script est arrêté.
 *
 * @return mysqli  objet connecteur à la base de données
 */
function bdConnect(): mysqli {
    // pour forcer la levée de l'exception mysqli_sql_exception
    // si la connexion échoue
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try{
        $conn = mysqli_connect(BD_SERVER, BD_USER, BD_PASS, BD_NAME);
    }
    catch(mysqli_sql_exception $e){
        $err['titre'] = 'Erreur de connexion';
        $err['code'] = $e->getCode();
        // $e->getMessage() est encodée en ISO-8859-1, il faut la convertir en UTF-8
        $err['message'] = mb_convert_encoding($e->getMessage(), 'UTF-8', 'ISO-8859-1');
        $err['appels'] = $e->getTraceAsString(); //Pile d'appels
        $err['autres'] = array('Paramètres' =>   'BD_SERVER : '. BD_SERVER
                                                    ."\n".'BD_USER : '. BD_USER
                                                    ."\n".'BD_PASS : '. BD_PASS
                                                    ."\n".'BD_NAME : '. BD_NAME);
        bdErreurExit($err); // ==> ARRET DU SCRIPT
    }
    try{
        //mysqli_set_charset() définit le jeu de caractères par défaut à utiliser lors de l'envoi
        //de données depuis et vers le serveur de base de données.
        mysqli_set_charset($conn, 'utf8');
        return $conn;     // ===> Sortie connexion OK
    }
    catch(mysqli_sql_exception $e){
        $err['titre'] = 'Erreur lors de la définition du charset';
        $err['code'] = $e->getCode();
        $err['message'] = mb_convert_encoding($e->getMessage(), 'UTF-8', 'ISO-8859-1');
        $err['appels'] = $e->getTraceAsString();
        bdErreurExit($err); // ==> ARRET DU SCRIPT
    }
}

//____________________________________________________________________________
/**
 * Envoie une requête SQL au serveur de BdD en gérant les erreurs.
 *
 * En cas d'erreur, une page propre avec un message d'erreur est affichée et le
 * script est arrêté. Si l'envoi de la requête réussit, cette fonction renvoie :
 *      - un objet de type mysqli_result dans le cas d'une requête SELECT
 *      - true dans le cas d'une requête INSERT, DELETE ou UPDATE
 *
 * @param   mysqli              $bd     Objet connecteur sur la base de données
 * @param   string              $sql    Requête SQL
 *
 * @return  mysqli_result|bool          Résultat de la requête
 */
function bdSendRequest(mysqli $bd, string $sql): mysqli_result|bool {
    try{
        return mysqli_query($bd, $sql);
    }
    catch(mysqli_sql_exception $e){
        $err['titre'] = 'Erreur de requête';
        $err['code'] = $e->getCode();
        $err['message'] = $e->getMessage();
        $err['appels'] = $e->getTraceAsString();
        $err['autres'] = array('Requête' => $sql);
        bdErreurExit($err);    // ==> ARRET DU SCRIPT
    }
}

//___________________________________________________________________
/**
 *  Protection des sorties (code HTML généré à destination du client).
 *
 *  Fonction à appeler pour toutes les chaines provenant de :
 *      - de saisies de l'utilisateur (formulaires)
 *      - de la bdD
 *  Permet de se protéger contre les attaques XSS (Cross site scripting)
 *  Convertit tous les caractères éligibles en entités HTML, notamment :
 *      - les caractères ayant une signification spéciales en HTML (<, >, ...)
 *      - les caractères accentués
 *
 *  Si on lui transmet un tableau, la fonction renvoie un tableau où toutes les chaines
 *  qu'il contient sont protégées, les autres données du tableau ne sont pas modifiées.
 *
 * @param  array|string  $content   la chaine à protéger ou un tableau contenant des chaines à protéger
 *
 * @return array|string             la chaîne protégée ou le tableau
 */
function htmlProtegerSorties(array|string $content): array|string {
    if (is_array($content)) {
        foreach ($content as &$value) {
            if (is_array($value) || is_string($value)){
                $value = htmlProtegerSorties($value);
            }
        }
        unset ($value); // à ne pas oublier (de façon générale)
        return $content;
    }
    // $content est de type string
    return htmlentities($content, ENT_QUOTES, encoding:'UTF-8');
}

//___________________________________________________________________
/**
 * Contrôle des clés présentes dans les tableaux $_GET ou $_POST - piratage ?
 *
 * Soit $x l'ensemble des clés contenues dans $_GET ou $_POST
 * L'ensemble des clés obligatoires doit être inclus dans $x.
 * De même $x doit être inclus dans l'ensemble des clés autorisées,
 * formé par l'union de l'ensemble des clés facultatives et de
 * l'ensemble des clés obligatoires. Si ces 2 conditions sont
 * vraies, la fonction renvoie true, sinon, elle renvoie false.
 * Dit autrement, la fonction renvoie false si une clé obligatoire
 * est absente ou si une clé non autorisée est présente; elle
 * renvoie true si "tout va bien"
 *
 * @param string    $tabGlobal          'post' ou 'get'
 * @param array     $clesObligatoires   tableau contenant les clés qui doivent obligatoirement être présentes
 * @param array     $clesFacultatives   tableau contenant les clés facultatives
 *
 * @return bool                         true si les paramètres sont corrects, false sinon
 */
function parametresControle(string $tabGlobal, array $clesObligatoires, array $clesFacultatives = []): bool{
    $x = strtolower($tabGlobal) == 'post' ? $_POST : $_GET;

    $x = array_keys($x);
    // $clesObligatoires doit être inclus dans $x
    if (count(array_diff($clesObligatoires, $x)) > 0){
        return false;
    }
    // $x doit être inclus dans
    // $clesObligatoires Union $clesFacultatives
    if (count(array_diff($x, array_merge($clesObligatoires, $clesFacultatives))) > 0){
        return false;
    }
    return true;
}


//___________________________________________________________________
/**
 * Teste si une valeur est une valeur entière
 *
 * @param   mixed    $x     valeur à tester
 *
 * @return  bool     true si entier, false sinon
 */
function estEntier(mixed $x):bool {
    return is_numeric($x) && ($x == (int) $x);
}

//___________________________________________________________________
/**
 * Renvoie un tableau contenant le nom des mois (utile pour certains affichages)
 *
 * @return array    Tableau à indices numériques contenant les noms des mois
 */
function getArrayMonths() : array {
    return array('Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre');
}

//___________________________________________________________________
/**
 * Teste si l'utilisateur courant est authentifié
 *
 * @return bool     true si l'utilisateur est authentifié, false sinon
 */
function estAuthentifie(): bool {
    return isset($_SESSION['pseudo']);
}

//___________________________________________________________________
/**
 * Termine une session et redirige l'utilisateur vers une page
 *
 * @param string $page   URL de la page vers laquelle rediriger (par défaut: index.php)
 *
 * @return void
 */
function sessionExit(string $page = '../index.php'): void {
    $_SESSION = [];

    if (isset($_COOKIE[session_name()])) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }

    session_destroy();

    header('Location: ' . $page);
    exit();
}

//___________________________________________________________________
/**
 * Affiche une ligne d'un tableau permettant la saisie d'un champ input
 *
 * La ligne est constituée de 2 cellules :
 * - la 1ère cellule contient un label permettant un contrôle étiqueté de l'input
 * - la 2ème cellule contient l'input
 *
 * @param string $type             Type de l'input : 'text', 'password', 'date', 'email'
 * @param string $nom              Nom de l'input (attribut name)
 * @param string $id               Identifiant de l'input (attribut id)
 * @param string $label            Libellé à afficher dans le label (attribut label)
 * @param string $valeur           Valeur par défaut de l'input (vide par défaut)
 * @param string $placeholder      Texte du placeholder (vide par défaut)
 *
 * @return void
 */
function affLigneInput(string $type, string $nom, string $id, string $label, string $valeur = '', string $placeholder = ''): void {
    $nomEchappe = htmlProtegerSorties($nom);
    $idEchappe = htmlProtegerSorties($id);
    $labelEchappe = htmlProtegerSorties($label);
    $valeurEchappe = htmlProtegerSorties($valeur);
    $placeholderEchappe = htmlProtegerSorties($placeholder);

    $typesValides = ['text', 'password', 'date', 'email'];
    if (!in_array($type, $typesValides)) {
        $type = 'text';
    }

    echo '<tr>',
            '<td><label for="', $idEchappe, '">', $labelEchappe, '</label></td>',
            '<td><input type="', $type, '" name="', $nomEchappe, '" id="', $idEchappe, '"';

    if ($type !== 'password' && $valeurEchappe !== '') {
        echo ' value="', $valeurEchappe, '"';
    }

    if ($placeholderEchappe !== '') {
        echo ' placeholder="', $placeholderEchappe, '"';
    }

    echo '></td>',
        '</tr>';
}

//___________________________________________________________________
/**
 * Calcule l'âge à partir d'une date de naissance au format YYYY-MM-DD
 *
 * @param string $dateNaissance   Date de naissance au format YYYY-MM-DD
 *
 * @return int|false               L'âge en années, ou false en cas d'erreur
 */
function calculerAge(string $dateNaissance): int|false {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/u', $dateNaissance, $matches)) {
        return false;
    }

    $anneeNaissance = (int)$matches[1];
    $moisNaissance = (int)$matches[2];
    $jourNaissance = (int)$matches[3];

    if (!checkdate($moisNaissance, $jourNaissance, $anneeNaissance)) {
        return false;
    }

    $anneeActuelle = (int)date('Y');
    $moisActuel = (int)date('m');
    $jourActuel = (int)date('d');

    $age = $anneeActuelle - $anneeNaissance;

    if ($moisActuel < $moisNaissance || ($moisActuel == $moisNaissance && $jourActuel < $jourNaissance)) {
        $age--;
    }

    return $age;
}

//___________________________________________________________________
/**
 * Vérifie et valide un pseudo
 *
 * @param string $pseudo           Le pseudo à vérifier
 * @param int    $minLength         Longueur minimale (défaut: 4)
 * @param int    $maxLength         Longueur maximale (défaut: 20)
 *
 * @return string|false             Message d'erreur si erreur détectée, false sinon
 */
function checkPseudo(string $pseudo, int $minLength = 4, int $maxLength = 20): string|false {
    $pseudo = trim($pseudo);

    if (empty($pseudo)) {
        return 'Le pseudo est obligatoire.';
    }

    if (strlen($pseudo) < $minLength) {
        return 'Le pseudo doit contenir au moins ' . $minLength . ' caractères.';
    }

    if (strlen($pseudo) > $maxLength) {
        return 'Le pseudo ne doit pas dépasser ' . $maxLength . ' caractères.';
    }

    if (!preg_match('/^[a-z0-9]+$/u', $pseudo)) {
        return 'Le pseudo ne doit contenir que des lettres minuscules (sans accent) et des chiffres.';
    }

    return false;
}

//___________________________________________________________________
/**
 * Vérifie et valide un nom ou un prénom
 *
 * @param string $nom              Le nom ou prénom à vérifier
 * @param string $type             Type de champ ('nom' ou 'prenom') pour les messages d'erreur
 * @param int    $maxLength        Longueur maximale (défaut: 50)
 *
 * @return string|false             Message d'erreur si erreur détectée, false sinon
 */
function checkNameNickName(string $nom, string $type = 'nom', int $maxLength = 50): string|false {
    $nom = trim($nom);
    $libelle = ucfirst($type); // 'Nom' ou 'Prenom'

    if (empty($nom)) {
        return 'Le ' . $type . ' est obligatoire.';
    }

    if (strlen($nom) > $maxLength) {
        return 'Le ' . $type . ' ne doit pas dépasser ' . $maxLength . ' caractères.';
    }

    if ($nom != strip_tags($nom)) {
        return 'Le ' . $type . ' ne doit pas contenir de code HTML.';
    }

    if (!preg_match('/^[\p{L}\s\'-]+$/u', $nom)) {
        return 'Le ' . $type . ' ne doit contenir que des lettres, éventuellement séparées par un espace, un tiret ou une simple quote.';
    }

    return false;
}

//___________________________________________________________________
/**
 * Vérifie et valide une date de naissance
 *
 * @param string $dateNaissance    Date de naissance au format YYYY-MM-DD
 * @param int    $ageMinimum       Âge minimum requis (défaut: 18)
 *
 * @return string|false             Message d'erreur si erreur détectée, false sinon
 */
function checkDateNaissance(string $dateNaissance, int $ageMinimum = 18): string|false {
    if (empty($dateNaissance)) {
        return 'La date de naissance est obligatoire.';
    }

    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/u', $dateNaissance, $matches)) {
        return 'Le format de la date de naissance est invalide.';
    }

    $annee = (int)$matches[1];
    $mois = (int)$matches[2];
    $jour = (int)$matches[3];

    if (!checkdate($mois, $jour, $annee)) {
        return 'La date de naissance est invalide.';
    }

    $age = calculerAge($dateNaissance);
    if ($age === false) {
        return 'Erreur lors du calcul de l\'âge.';
    }

    if ($age < $ageMinimum) {
        return 'Vous devez avoir au moins ' . $ageMinimum . ' ans pour vous inscrire.';
    }

    return false;
}

//___________________________________________________________________
/**
 * Vérifie et valide une adresse email
 *
 * @param string $email            L'email à vérifier
 * @param int    $maxLength         Longueur maximale (défaut: 100)
 *
 * @return string|false             Message d'erreur si erreur détectée, false sinon
 */
function checkEmail(string $email, int $maxLength = 100): string|false {
    $email = trim($email);

    if (empty($email)) {
        return 'L\'email est obligatoire.';
    }

    if (strlen($email) > $maxLength) {
        return 'L\'email ne doit pas dépasser ' . $maxLength . ' caractères.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'L\'adresse email n\'est pas valide.';
    }

    return false;
}

//___________________________________________________________________
/**
 * Vérifie et valide un mot de passe
 *
 * @param string $password          Le mot de passe à vérifier
 * @param int    $minLength         Longueur minimale (défaut: 4)
 *
 * @return string|false             Message d'erreur si erreur détectée, false sinon
 */
function checkPassword(string $password, int $minLength = 4, int $maxLength = 20): string|false {
    if (empty($password)) {
        return 'Le mot de passe est obligatoire.';
    }

    if (strlen($password) < $minLength) {
        return 'Le mot de passe doit contenir au moins ' . $minLength . ' caractères.';
    }

    if(strlen($password) > $maxLength) {
        return 'le mot de passe doit faire moins de     ' . $maxLength . ' caractères.';
    }

    return false;
}

//___________________________________________________________________
/**
 * Vérifie que deux mots de passe sont identiques
 *
 * @param string $password1         Premier mot de passe
 * @param string $password2         Deuxième mot de passe
 *
 * @return string|false             Message d'erreur si erreur détectée, false sinon
 */
function checkPasswordMatch(string $password1, string $password2): string|false {
    if (empty($password2)) {
        return 'Vous devez répéter le mot de passe.';
    }

    if ($password1 !== $password2) {
        return 'Les deux mots de passe saisis ne sont pas identiques.';
    }

    return false;
}

//___________________________________________________________________
/**
 * Vérifie la civilité choisie
 *
 * @param mixed $civilite           La valeur de la civilité
 *
 * @return string|false             Message d'erreur si erreur détectée, false sinon
 */
function checkCivilite($civilite): string|false {
    if (!isset($civilite) || !in_array($civilite, ['1', '2', '3'])) {
        return 'Vous devez choisir une civilité.';
    }

    return false;
}

//___________________________________________________________________
/**
 * Vérifie l'acceptation des conditions générales d'utilisation
 *
 * @param mixed $cgu                La valeur de la checkbox CGU
 *
 * @return string|false             Message d'erreur si erreur détectée, false sinon
 */
function checkCGU($cgu): string|false {
    if (!isset($cgu) || $cgu != '1') {
        return 'Vous devez accepter les conditions générales d\'utilisation.';
    }

    return false;
}

//___________________________________________________________________
/**
 * Vérifie l'unicité d'un pseudo dans la base de données
 *
 * @param mysqli $bd                Connexion à la base de données
 * @param string $pseudo            Le pseudo à vérifier
 *
 * @return string|false              Message d'erreur si pseudo déjà utilisé, false sinon
 */
function checkPseudoUnique(mysqli $bd, string $pseudo): string|false {
    $pseudoEchappe = mysqli_real_escape_string($bd, $pseudo);
    $sql = "SELECT utPseudo FROM utilisateur WHERE utPseudo = '$pseudoEchappe'";
    $res = bdSendRequest($bd, $sql);

    if (mysqli_num_rows($res) > 0) {
        mysqli_free_result($res);
        return 'Ce pseudo est déjà utilisé.';
    }

    mysqli_free_result($res);
    return false;
}

/**
 * Renvoie le password haché associé à un pseudo
 *
 * @param mysqli $bd                Connexion à la base de données
 * @param string $pseudo            Le pseudo associé au password
 *
 * @return string|false             Password Hashé en cas de succès sinon false
 */
function getHashPassword(mysqli $bd, string $pseudo) : string | false {

    $pseudoEchappe = mysqli_real_escape_string($bd, $pseudo);
    $sql = "SELECT utPasse FROM utilisateur WHERE utPseudo = '$pseudoEchappe'";
    $res = bdSendRequest($bd, $sql);

    if (mysqli_num_rows($res) === 0) {
        mysqli_free_result($res);
        return false;
    }

    // Très gros problème si plusieurs utilsateurs ont le même pseudo
    if (mysqli_num_rows($res) > 1) {
        mysqli_free_result($res);
        return false;
    }

    $ligne = mysqli_fetch_assoc($res);
    mysqli_free_result($res);

    return $ligne['utPasse'];
}

//___________________________________________________________________
/**
 * Vérifie l'unicité d'un email dans la base de données
 *
 * @param mysqli $bd                Connexion à la base de données
 * @param string $email              L'email à vérifier
 *
 * @return string|false              Message d'erreur si email déjà utilisé, false sinon
 */
function checkEmailUnique(mysqli $bd, string $email): string|false {
    $emailEchappe = mysqli_real_escape_string($bd, $email);
    $sql = "SELECT utEmail FROM utilisateur WHERE utEmail = '$emailEchappe'";
    $res = bdSendRequest($bd, $sql);

    if (mysqli_num_rows($res) > 0) {
        mysqli_free_result($res);
        return 'Cette adresse email est déjà utilisée.';
    }

    mysqli_free_result($res);
    return false;
}


/**
 * Affiche les boutons de pagination
 *
 * @param   int     $total          Nombre total d'élement
 * @param   int     $position       Numéro de la page courrante
 * @param   int     $maxParPage     Nombre maximum d'élément par page
 */
function affPagination(int $total, int $position, int $maxParPage) : void {
    $nbPages = (int)(($total + $maxParPage - 1) / $maxParPage);

    if ($nbPages > 1) {
        echo '<section class="pagination">',
                '<p>Pages :</p>',
                '<div id="btns">';
        for ($i = 1; $i <= $nbPages; $i++) {
            if($i == $position) {
                echo '<p id="pPagination"> ', $i, '</p>';
            } else {
                echo '<a id="btnPagination" href="?page=', $i,'">',$i,'</a>';
            }
        }
        echo '</div>',
            '</section>';
    }
}

/**
 * Redirige soit vers HTTP_REFERER soit vers $defaut.
 *
 * @param   string $defaut    Chemin relatif/absolu vers lequel rediriger l'utilisateur.
 */
function redirectionIntelligente(string $defaut = '../index.php'): void {
    // === MODE DEBUG - À RETIRER APRÈS ===
    echo "<pre style='background: #f0f0f0; padding: 20px; border: 2px solid red;'>";
    echo "<h3>🔍 DEBUG REDIRECTION</h3>";
    echo "Page actuelle (PHP_SELF) : " . $_SERVER['PHP_SELF'] . "\n";
    echo "Script actuel (SCRIPT_NAME) : " . $_SERVER['SCRIPT_NAME'] . "\n";
    echo "HTTP_REFERER : " . (isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'NON DÉFINI') . "\n";
    echo "Défaut de redirection : " . $defaut . "\n";
    echo "\n--- Analyse ---\n";

    $destination = '';

    // Vérifie si HTTP_REFERER existe et n'est pas vide
    if (!empty($_SERVER['HTTP_REFERER'])) {
        $referer = $_SERVER['HTTP_REFERER'];
        $pageActuelle = basename($_SERVER['PHP_SELF']);

        echo "Referer trouvé : " . $referer . "\n";
        echo "Page actuelle (basename) : " . $pageActuelle . "\n";

        // Vérifie si le referer contient "connexion.php"
        if (strpos($referer, 'connexion.php') !== false) {
            echo "⚠️ Le referer contient 'connexion.php' → On utilise le défaut\n";
            $destination = $defaut;
        } else {
            echo "✓ Le referer ne contient pas 'connexion.php' → On redirige vers le referer\n";
            $destination = $referer;
        }
    } else {
        echo "⚠️ HTTP_REFERER est vide → On utilise le défaut\n";
        $destination = $defaut;
    }

    echo "\n🎯 DESTINATION FINALE : " . $destination . "\n";
    echo "</pre>";

    echo "<p style='background: yellow; padding: 10px;'>";
    echo "⏱️ Redirection dans 5 secondes vers : <strong>" . htmlspecialchars($destination) . "</strong><br>";
    echo "<a href='" . htmlspecialchars($destination) . "'>Cliquez ici pour rediriger immédiatement</a>";
    echo "</p>";

    // Attente de 5 secondes pour lire le debug
    sleep(5);
    // === FIN MODE DEBUG ===

    // Redirection réelle
    if (!empty($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'connexion.php') === false) {
        header("Location: " . $_SERVER['HTTP_REFERER']);
    } else {
        header("Location: " . $defaut);
    }
    exit();
}


/**
 * Vérifie l'authentification d'un utilisateur.
 *
 * @param   mysqli      $bd         Connexion à la base de données
 * @param   string      $pseudo     Pseudo saisi par l'utilisateur
 * @param   string      $password   Mot de passe saisi par l'utilisateur
 *
 * @return string|false             Si l'authentificatio échoue : message d'erreur sinon false
 */
function erreursAuthentification(mysqli $bd, string $pseudo, string $password): string|false
{

    if ($password === '') {
        return "Le mot de passe est requis.";
    }

    $hash = getHashPassword($bd, $pseudo);

    if ($hash === false) {
        return "Pseudo ou mot de passe invalide.";
    }

    if (!password_verify($password, $hash)) {
        return "Pseudo ou mot de passe invalide.";
    }

    return false;
}
