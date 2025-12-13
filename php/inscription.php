<?php

require_once('./bibli_gazette.php');
require_once('./bibli_generale.php');
require_once('./constantes.php');

ob_start();
session_start();

if (estAuthentifie()) {
    header('Location: compte.php');
    exit();
}

affDebutMenuEntete('Inscription');

$erreurs = [];
if (isset($_POST['btnInscription'])) {
    $erreurs = traitementInscriptionL();
}

affFormulaireL($erreurs);

affPiedFin();

ob_end_flush();

//_______________________________________________________________
/**
 * Traitement de l'inscription : vérification des données et enregistrement
 *
 * @return array  Tableau d'erreurs si erreurs détectées, tableau vide sinon
 */
function traitementInscriptionL(): array {
    $erreurs = [];

    $required_params = ['pseudo', 'nom', 'prenom', 'naissance', 'email', 'passe1', 'passe2', 'cbCGU', 'cbSpam','btnInscription'];
    $optional_params = ['radSexe'];

    if (!parametresControle('post', $required_params, $optional_params)) {
        sessionExit('../index.php');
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
    $erreurPassword1 = checkPassword($passe1, PASSE_MIN_LENGTH, PASSE_MAX_LENGTH);
    if ($erreurPassword1 !== false) {
        $erreurs[] = $erreurPassword1;
    }

    $passe2 = isset($_POST['passe2']) ? $_POST['passe2'] : '';
    $erreurPasswordMatch = checkPasswordMatch($passe1, $passe2);
    if ($erreurPasswordMatch !== false) {
        $erreurs[] = $erreurPasswordMatch;
    }

    // Vérification des condition générale d'utilisation
    $cgu = isset($_POST['cbCGU']) ? $_POST['cbCGU'] : '';
    $erreurCGU = checkCGU($cgu);
    if($erreurCGU !== false) {
        $erreurs[] = $erreurCGU;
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

        // Si aucune erreur, insertion dans la base de données
        if (empty($erreurs)) {
            $hashPass = password_hash($passe1, PASSWORD_DEFAULT);

            $pseudoEchappe = mysqli_real_escape_string($bd, $pseudo);
            $nomEchappe = mysqli_real_escape_string($bd, $nom);
            $prenomEchappe = mysqli_real_escape_string($bd, $prenom);
            $emailEchappe = mysqli_real_escape_string($bd, $email);
            $hashPassEchappe = mysqli_real_escape_string($bd, $hashPass);

            $dateNaissanceBDD = str_replace('-', '', $dateNaissance);

            $accepteSpam = isset($_POST['cbSpam']) && $_POST['cbSpam'] == '1' ? 1 : 0;

            $sql = "INSERT INTO utilisateur (utPseudo, utCivilite, utNom, utPrenom, utDateNaissance, utEmail, utPasse, utMailsPourris, utRedacteur)
                    VALUES ('$pseudoEchappe', '$civilite', '$nomEchappe', '$prenomEchappe', $dateNaissanceBDD, '$emailEchappe', '$hashPassEchappe', $accepteSpam, 0)";

            $res = bdSendRequest($bd, $sql);

            if(!$res) {
                $erreurs[] = "Création du compte impossible pour le moment.";
            } else {
                $_SESSION["pseudo"] = $pseudoEchappe;
                header("Location: ../index.php");
            }
        }

        mysqli_close($bd);
    }

    return $erreurs;
}

//_______________________________________________________________
/**
 * Affichage du formulaire d'inscription
 *
 * @param array $erreurs  Tableau d'erreurs à afficher (vide si aucune erreur)
 *
 * @return void
 */
function affFormulaireL(array $erreurs): void {
    echo '<section>',
            '<h2>Formulaire d\'inscription</h2>',
            '<p>Pour vous inscrire, remplissez le formulaire ci-dessous.</p>';

    // Affichage des erreurs si présentes
    if (!empty($erreurs)) {
        echo '<div id="erreurs">',
             '<p>Les erreurs suivantes ont été détectées lors de votre inscription :</p>',
             '<ul>';
        foreach ($erreurs as $erreur) {
            echo '<li>', htmlProtegerSorties($erreur), '</li>';
        }
        echo '</ul>',
             '</div>';
    }

    $pseudoValue = isset($_POST['pseudo']) ? htmlProtegerSorties($_POST['pseudo']) : '';
    $nomValue = isset($_POST['nom']) ? htmlProtegerSorties($_POST['nom']) : '';
    $prenomValue = isset($_POST['prenom']) ? htmlProtegerSorties($_POST['prenom']) : '';
    $naissanceValue = isset($_POST['naissance']) ? htmlProtegerSorties($_POST['naissance']) : '';
    $emailValue = isset($_POST['email']) ? htmlProtegerSorties($_POST['email']) : '';
    $radSexeValue = isset($_POST['radSexe']) ? $_POST['radSexe'] : '';
    $cbSpamChecked = (!isset($_POST['btnInscription']) || (isset($_POST['cbSpam']) && $_POST['cbSpam'] == '1')) ? 'checked' : '';

    echo '<form action="inscription.php" method="post">',
         '<table>';

    affLigneInput('text', 'pseudo', 'txtPseudo', 'Choisissez un pseudo :', $pseudoValue, '4 lettres minuscules ou chiffres minimum');

    $checked1 = ($radSexeValue == '1') ? ' checked' : '';
    $checked2 = ($radSexeValue == '2') ? ' checked' : '';
    $checked3 = ($radSexeValue == '3') ? ' checked' : '';

    echo '<tr>',
            '<td>Votre civilité :</td>',
            '<td>',
                '<label><input type="radio" name="radSexe" value="1"', $checked1, '> Monsieur</label>',
                '<label for="radio1"><input type="radio" name="radSexe" id="radio1" value="2"', $checked2, '> Madame</label>',
                '<label for="radio2"><input type="radio" name="radSexe" id="radio2" value="3"', $checked3, '> Non binaire</label>',
            '</td>',
        '</tr>';

    affLigneInput('text', 'nom', 'txtNom', 'Votre nom :', $nomValue);
    affLigneInput('text', 'prenom', 'txtPrenom', 'Votre prénom :', $prenomValue);
    affLigneInput('date', 'naissance', 'dateNaissance', 'Votre date de naissance :', $naissanceValue);
    affLigneInput('email', 'email', 'txtEmail', 'Votre email :', $emailValue);
    affLigneInput('password', 'passe1', 'txtPassword1', 'Choisissez un mot de passe :', '', '4 caractères minimum');
    affLigneInput('password', 'passe2', 'txtPassword2', 'Répétez le mot de passe :');
    echo '<tr>',
            '<td colspan="2">',
                '<label><input type="checkbox" name="cbCGU" value="1" required> J\'ai lu et j\'accepte les conditions générales d\'utilisation </label>',
                ' ',
                '<label><input type="checkbox" name="cbSpam" value="1" ', $cbSpamChecked, '> J\'accepte de recevoir des tonnes de mails pourris </label>',
            '</td>',
        '</tr>';
    echo '<tr>',
            '<td colspan="2">',
                '<input type="submit" name="btnInscription" value="S\'inscrire">',
                ' ',
                '<input type="reset" value="Réinitialiser">',
            '</td>',
        '</tr>',
        '</table>',
        '</form>';

    '</section>';
}
