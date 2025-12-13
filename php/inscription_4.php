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
    
    // Vérification des paramètres reçus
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
            
            bdSendRequest($bd, $sql);
            
            echo '<section>',
                    '<h2>Inscription réussie</h2>',
                    '<p>Félicitations <strong>', htmlProtegerSorties($pseudo), '</strong>, votre inscription a bien été enregistrée.</p>',
                    '<p>Vous pouvez maintenant vous <a href="connexion.php">connecter</a>.</p>',
                '</section>';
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
        echo '<div id="erreurs">';
        echo '<p>Les erreurs suivantes ont été détectées lors de votre inscription :</p>',
             '<ul>';
        foreach ($erreurs as $erreur) {
            echo '<li>', htmlProtegerSorties($erreur), '</li>';
        }
        echo '</ul>';
        echo '</div>';
    }
    
    $pseudoValue = isset($_POST['pseudo']) ? htmlProtegerSorties($_POST['pseudo']) : '';
    $nomValue = isset($_POST['nom']) ? htmlProtegerSorties($_POST['nom']) : '';
    $prenomValue = isset($_POST['prenom']) ? htmlProtegerSorties($_POST['prenom']) : '';
    $naissanceValue = isset($_POST['naissance']) ? htmlProtegerSorties($_POST['naissance']) : '';
    $emailValue = isset($_POST['email']) ? htmlProtegerSorties($_POST['email']) : '';
    $radSexeValue = isset($_POST['radSexe']) ? $_POST['radSexe'] : '';
    $cbSpamChecked = (!isset($_POST['btnInscription']) || (isset($_POST['cbSpam']) && $_POST['cbSpam'] == '1')) ? 'checked' : '';
    
    echo '<form action="inscription_4.php" method="post">',
            '<table>',
                '<tr>',
                    '<td><label for="txtPseudo">Choisissez un pseudo :</label></td>',
                    '<td><input type="text" name="pseudo" id="txtPseudo" value="', $pseudoValue, '" placeholder="4 lettres minuscules ou chiffres minimum"></td>',
                '</tr>',
                '<tr>',
                    '<td>Votre civilité :</td>',
                    '<td>',
                        '<label><input type="radio" name="radSexe" value="1"', ($radSexeValue == '1' ? ' checked' : ''), '> Monsieur</label>',
                        '<input type="radio" name="radSexe" id="radio1" value="2"', ($radSexeValue == '2' ? ' checked' : ''), '> <label for="radio1">Madame</label>',
                        '<input type="radio" name="radSexe" id="radio2" value="3"', ($radSexeValue == '3' ? ' checked' : ''), '> <label for="radio2">Non binaire</label>',
                    '</td>',
                '</tr>',
                '<tr>',
                    '<td><label for="txtNom">Votre nom :</label></td>',
                    '<td><input type="text" name="nom" id="txtNom" value="', $nomValue, '"></td>',
                '</tr>',
                '<tr>',
                    '<td><label for="txtPrenom">Votre prénom :</label></td>',
                    '<td><input type="text" name="prenom" id="txtPrenom" value="', $prenomValue, '"></td>',
                '</tr>',
                '<tr>',
                    '<td><label for="dateNaissance">Votre date de naissance :</label></td>',
                    '<td><input type="date" id="dateNaissance" name="naissance" value="', $naissanceValue, '"></td>',
                '</tr>',
                '<tr>',
                    '<td><label for="txtEmail">Votre email :</label></td>',
                    '<td><input type="email" name="email" id="txtEmail" value="', $emailValue, '"></td>',
                '</tr>',
                '<tr>',
                    '<td><label for="txtPassword1">Choisissez un mot de passe :</label></td>',
                    '<td><input type="password" name="passe1" id="txtPassword1" placeholder="4 caractères minimum"></td>',
                '</tr>',
                '<tr>',
                    '<td><label for="txtPassword2">Répétez le mot de passe :</label></td>',
                    '<td><input type="password" name="passe2" id="txtPassword2"></td>',
                '</tr>',
                '<tr>',
                    '<td colspan="2">',
                        '<label><input type="checkbox" name="cbCGU" value="1" required>',
                        'J\'ai lu et j\'accepte les conditions générales d\'utilisation </label>',
                        '<label><input type="checkbox" name="cbSpam" value="1" ', $cbSpamChecked, '>',
                        'J\'accepte de recevoir des tonnes de mails pourris </label>',
                    '</td>',
                '</tr>',
                '<tr>',
                    '<td colspan="2">',
                        '<input type="submit" name="btnInscription" value="S\'inscrire">',
                        '<input type="reset" value="Réinitialiser">',
                    '</td>',
                '</tr>',
            '</table>',
        '</form>',
    '</section>';
}

