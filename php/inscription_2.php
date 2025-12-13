<?php

require_once __DIR__ . '/bibli_gazette.php';
require_once __DIR__ . '/bibli_generale.php';

ob_start();

affDebutMenuEntete('Inscription');

define('PSEUDO_MAX_LENGTH', 20);
define('NOM_MAX_LENGTH', 50);
define('PRENOM_MAX_LENGTH', 50);
define('EMAIL_MAX_LENGTH', 100);

$erreurs = [];

$required_params = ['pseudo', 'nom', 'prenom', 'naissance', 'email', 'passe1', 'passe2', 'btnInscription'];
$optional_params = ['cbCGU', 'cbSpam', 'radSexe'];

if (!parametresControle('post', $required_params, $optional_params)) {
    header('Location: ../index.php');
    exit();
}

// Vérification du pseudo
$pseudo = isset($_POST['pseudo']) ? $_POST['pseudo'] : '';
$erreurPseudo = checkPseudo($pseudo, 4, PSEUDO_MAX_LENGTH);
if ($erreurPseudo !== false) {
    $erreurs[] = $erreurPseudo;
} else {
    $pseudo = trim($pseudo);
}

// Vérification de la civilité
$erreurCivilite = checkCivilite($_POST['radSexe'] ?? null);
if ($erreurCivilite !== false) {
    $erreurs[] = $erreurCivilite;
}

// Vérification du nom
$nom = isset($_POST['nom']) ? $_POST['nom'] : '';
$erreurNom = checkNameNickName($nom, 'nom', NOM_MAX_LENGTH);
if ($erreurNom !== false) {
    $erreurs[] = $erreurNom;
} else {
    $nom = trim($nom);
}

// Vérification du prénom
$prenom = isset($_POST['prenom']) ? $_POST['prenom'] : '';
$erreurPrenom = checkNameNickName($prenom, 'prenom', PRENOM_MAX_LENGTH);
if ($erreurPrenom !== false) {
    $erreurs[] = $erreurPrenom;
} else {
    $prenom = trim($prenom);
}

// Vérification de la date de naissance
$dateNaissance = isset($_POST['naissance']) ? $_POST['naissance'] : '';
$erreurDate = checkDateNaissance($dateNaissance, 18);
if ($erreurDate !== false) {
    $erreurs[] = $erreurDate;
}

// Vérification de l'email
$email = isset($_POST['email']) ? $_POST['email'] : '';
$erreurEmail = checkEmail($email, EMAIL_MAX_LENGTH);
if ($erreurEmail !== false) {
    $erreurs[] = $erreurEmail;
} else {
    $email = trim($email);
}

// Vérification des mots de passe
$passe1 = isset($_POST['passe1']) ? $_POST['passe1'] : '';
$erreurPassword1 = checkPassword($passe1, 4);
if ($erreurPassword1 !== false) {
    $erreurs[] = $erreurPassword1;
}

$passe2 = isset($_POST['passe2']) ? $_POST['passe2'] : '';
$erreurPasswordMatch = checkPasswordMatch($passe1, $passe2);
if ($erreurPasswordMatch !== false) {
    $erreurs[] = $erreurPasswordMatch;
}

// Vérifications nécessitant une connexion à la base de données
if (empty($erreurs)) {
    $bd = bdConnect();
    
    if (isset($pseudo) && !empty($pseudo)) {
        $erreurPseudoUnique = checkPseudoUnique($bd, $pseudo);
        if ($erreurPseudoUnique !== false) {
            $erreurs[] = $erreurPseudoUnique;
        }
    }
    
    if (isset($email) && !empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurEmailUnique = checkEmailUnique($bd, $email);
        if ($erreurEmailUnique !== false) {
            $erreurs[] = $erreurEmailUnique;
        }
    }
    
    mysqli_close($bd);
}

echo '<section>';
echo '<h2>Vérification des données reçues</h2>';
if (empty($erreurs)) {
    echo '<p>Les données soumises sont valides.</p>';
} else {
    echo '<div id="erreurs">';
    echo '<p>Les erreurs suivantes ont été détectées lors de votre inscription :</p>',
         '<ul>';
    foreach ($erreurs as $erreur) {
        echo '<li>', htmlProtegerSorties($erreur), '</li>';
    }
    echo '</ul>';
    echo '</div>';
}
echo '</section>';

affPiedFin();

ob_end_flush();
