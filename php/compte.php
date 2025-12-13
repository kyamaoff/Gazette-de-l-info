<?php

require_once('./bibli_gazette.php');
require_once('./bibli_generale.php');

define('NOM_MAX_LENGTH', 50);
define('PRENOM_MAX_LENGTH', 50);
define('EMAIL_MAX_LENGTH', 100);
define('PASSE_MAX_LENGTH', 20);
define('PASSE_MIN_LENGTH', 4);



ob_start();
session_start();

affDebutMenuEntete('Mon compte');

$erreurs = [];
$erreursPass = [];
$bd = bdConnect();

if (isset($_POST['btnModifier'])) {
    $erreurs = traitementModificationsInfos($bd);
}

if (isset($_POST['btnModifierPass'])) {
    $erreursPass = traitementModificationMotDePasse($bd);
}


affFormulaireInfosPerso($bd, $erreurs);
affFormulaireMotDePasse($erreursPass);
affPiedFin();
ob_end_flush();
mysqli_close($bd);

/**
 * Traite la modification des informations personnelles.
 *
 *
 * @param   mysqli      $bd     BDD
 * @return  array               Tableau associatif d'erreurs/succes ['type' => 'message']
 */
function traitementModificationsInfos(mysqli $bd): array {
    $erreurs = [];

    if (!estAuthentifie()) {
        header("Location: ../index.php");
        exit();
    }

    $requiered_params = ['pass', 'btnModifier'];
    $optional_params = ['prenom', 'nom', 'email', 'cbSpam', 'radSexe'];

    if (!parametresControle('post', $requiered_params, $optional_params)) {
        sessionExit('../index.php');
    }

    // Vérification de la civilité
    $civilite = '';
    $erreurCivilite = checkCivilite($_POST['radSexe'] ?? null);
    if ($erreurCivilite !== false) {
        $erreurs[] = $erreurCivilite;
    } else {
        $civilite = $_POST['radSexe'];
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

    // Vérification de l'email
    $email = isset($_POST['email']) ? $_POST['email'] : '';
    $erreurEmail = checkEmail($email, EMAIL_MAX_LENGTH);
    if ($erreurEmail !== false) {
        $erreurs[] = $erreurEmail;
    } else {
        $email = trim($email);
    }

    // Récupération du checkbox spam
    $mailsPourris = isset($_POST['cbSpam']) && $_POST['cbSpam'] == '1' ? 1 : 0;

    // Vérification du mot de passe
    $password = isset($_POST['pass']) ? (string) $_POST['pass'] : '';
    $pseudo = $_SESSION['pseudo'];

    if ($password === '') {
        $erreurs[] = "Le mot de passe est requis.";
        return $erreurs;
    }

    $hash = getHashPassword($bd, $pseudo);

    if ($hash === false) {
        $erreurs[] = "Pseudo ou mot de passe invalide.";
        return $erreurs;
    }

    if (!password_verify($password, $hash)) {
        $erreurs[] = "Pseudo ou mot de passe invalide.";
        return $erreurs;
    }

    // Si aucune erreur on met à jour les données utilisateurs
    if (empty($erreurs)) {
        if (updateInfosUtilisateur($bd, $pseudo, $civilite, $nom, $prenom, $email, $mailsPourris)) {
            return ['success' => "Vos informations ont été modifiées avec succès."];
        } else {
            $erreurs[] = "Une erreur est survenue lors de la mise à jour de vos informations.";
        }
    }

    return $erreurs;
}

/**
 * Affiche le formulaire des informations personnelles.
 *
 * @param   mysqli      $bd      BDD
 * @param   array       $erreurs Tableau associatifs erreurs/succes (clé => message)
 * @return  void
 */
function affFormulaireInfosPerso($bd, array $erreurs): void {
    echo '<section id="modifierInfos">',
            '<h2>Informations personnelles</h2>',
            '<p>Vous pouvez modifier les informations personnelles suivantes (le mot de passe doit être saisi pour validation).</p>';

    if (isset($erreurs['success'])) {
        echo '<div id="succes">',
             '<p>', htmlProtegerSorties($erreurs['success']), '</p>',
             '</div>';
        $erreurs = [];
    }

    if (!empty($erreurs)) {
        echo '<div id="erreurs">',
             '<p>Les erreurs suivantes ont été détectées :</p>',
             '<ul>';
        foreach ($erreurs as $erreur) {
            echo '<li>', htmlProtegerSorties($erreur), '</li>';
        }
        echo '</ul>',
             '</div>';
    }

    $pseudo = $_SESSION['pseudo'];
    $infosUtilisateur = getInfosUtilisateur($bd, $pseudo);

    if ($infosUtilisateur !== false) {
        $nomValue = htmlProtegerSorties($infosUtilisateur['utNom']);
        $prenomValue = htmlProtegerSorties($infosUtilisateur['utPrenom']);
        $emailValue = htmlProtegerSorties($infosUtilisateur['utEmail']);
        $radSexeValue = $infosUtilisateur['utCivilite'];
        $cbSpamChecked = ($infosUtilisateur['utMailsPourris'] == 1) ? 'checked' : '';
    } else {
        $nomValue = $prenomValue = $emailValue = '';
        $radSexeValue = '';
        $cbSpamChecked = '';
    }

    $checked1 = ($radSexeValue == 'h') ? ' checked' : '';
    $checked2 = ($radSexeValue == 'f') ? ' checked' : '';
    $checked3 = ($radSexeValue == 'nb') ? ' checked' : '';

    echo '<form action="compte.php" method="post">',
                '<table>',
                    '<tr>',
                        '<td>Votre civilité :</td>',
                        '<td>',
                            '<label><input type="radio" name="radSexe" value="1"', $checked1, '> Monsieur</label> ',
                            '<label><input type="radio" name="radSexe" value="2"', $checked2, '> Madame</label> ',
                            '<label><input type="radio" name="radSexe" value="3"', $checked3, '> Non binaire</label>',
                        '</td>',
                    '</tr>';

    affLigneInput('text', 'nom', 'txtNom', 'Votre nom :', $nomValue);
    affLigneInput('text', 'prenom', 'txtPrenom', 'Votre prénom :', $prenomValue);
    affLigneInput('email', 'email', 'txtEmail', 'Votre email :', $emailValue);
    affLigneInput('password', 'pass', 'txtPassword', 'Mot de passe :', '');

    echo '<tr>',
            '<td colspan="2">',
                '<label><input type="checkbox" name="cbSpam" value="1" ', $cbSpamChecked, '> J\'accepte de recevoir des tonnes de mails pourris</label>',
            '</td>',
        '</tr>',
        '<tr>',
            '<td colspan="2">',
                '<input type="submit" name="btnModifier" value="Enregistrer">',
                ' ',
                '<input type="reset" value="Réinitialiser">',
            '</td>',
        '</tr>',
        '</table>',
        '</form>',
        '</section>';
}

/**
 * Traite la modification du mot de passe.
 *
 * @param   mysqli      $bd     BDD
 * @return  array               Tableau associatif d'erreurs/succes ['type' => 'message']
 */
function traitementModificationMotDePasse(mysqli $bd): array {
    $erreurs = [];

    if (!estAuthentifie()) {
        header("Location: ../index.php");
        exit();
    }

    $requiered_params = ['passActuel', 'passNouveau', 'passConfirm', 'btnModifierPass'];

    if (!parametresControle('post', $requiered_params, [])) {
        sessionExit('../index.php');
    }

    $passActuel = isset($_POST['passActuel']) ? (string) $_POST['passActuel'] : '';
    $passNouveau = isset($_POST['passNouveau']) ? (string) $_POST['passNouveau'] : '';
    $passConfirm = isset($_POST['passConfirm']) ? (string) $_POST['passConfirm'] : '';
    $pseudo = $_SESSION['pseudo'];

    if ($passActuel === '') {
        $erreurs[] = "Le mot de passe actuel est requis.";
    }

    if ($passNouveau === '') {
        $erreurs[] = "Le nouveau mot de passe est requis.";
    }

    if ($passConfirm === '') {
        $erreurs[] = "La confirmation du mot de passe est requise.";
    }

    if (!empty($erreurs)) {
        return $erreurs;
    }

    $hash = getHashPassword($bd, $pseudo);

    if ($hash === false) {
        $erreurs[] = "Erreur lors de la récupération de vos informations.";
        return $erreurs;
    }

    if (!password_verify($passActuel, $hash)) {
        $erreurs[] = "Le mot de passe actuel est incorrect.";
        return $erreurs;
    }

    $erreurMotDePasse = checkPassword($passNouveau, PASSE_MIN_LENGTH, PASSE_MAX_LENGTH);
    if ($erreurMotDePasse !== false) {
        $erreurs[] = $erreurMotDePasse;
    }

    if ($passNouveau !== $passConfirm) {
        $erreurs[] = "Le nouveau mot de passe et sa confirmation ne correspondent pas.";
    }

    if (empty($erreurs)) {
        if (updateMotDePasse($bd, $pseudo, $passNouveau)) {
            return ['success' => "Le mot de passe a été changé avec succès."];
        } else {
            $erreurs[] = "Une erreur est survenue lors de la mise à jour de votre mot de passe.";
        }
    }

    return $erreurs;
}

/**
 * Affiche le formulaire de modification du mot de passe.
 *
 *
 * @param   array       $erreurs Tableau d'erreurs/succes (clé => message)
 * @return  void
 */
function affFormulaireMotDePasse(array $erreurs): void {
    echo '<section id="modifierPass">',
            '<h2>Modification du mot de passe</h2>',
            '<p>Pour modifier votre mot de passe, vous devez saisir votre mot de passe actuel puis le nouveau mot de passe deux fois.</p>';

    if (isset($erreurs['success'])) {
        echo '<div id="succes">',
             '<p>', htmlProtegerSorties($erreurs['success']), '</p>',
             '</div>';
        $erreurs = [];
    }

    if (!empty($erreurs)) {
        echo '<div id="erreurs">',
             '<p>Les erreurs suivantes ont été détectées :</p>',
             '<ul>';
        foreach ($erreurs as $erreur) {
            echo '<li>', htmlProtegerSorties($erreur), '</li>';
        }
        echo '</ul>',
             '</div>';
    }

    echo '<form action="compte.php#modifierPass" method="post">',
                '<table>';

    affLigneInput('password', 'passActuel', 'txtPassActuel', 'Ancien mot de passe :', '');
    affLigneInput('password', 'passNouveau', 'txtPassNouveau', 'Choissisez un nouveau mot de passe :', '');
    affLigneInput('password', 'passConfirm', 'txtPassConfirm', 'Répétez le nouveau mot de passe :', '');

    echo '<tr>',
            '<td colspan="2">',
                '<input type="submit" name="btnModifierPass" value="Modifier le mot de passe">',
                ' ',
                '<input type="reset" value="Réinitialiser">',
            '</td>',
        '</tr>',
        '</table>',
        '</form>',
        '</section>';
}

