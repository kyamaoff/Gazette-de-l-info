<?php

require_once('./bibli_gazette.php');
require_once('./bibli_generale.php');

define('CONST_FILE_SIZE_MAX', 102400);

ob_start();
session_start();
$bd = bdConnect();
if(!estRedacteur($bd)) {
    header("Location: ../index.php");
    exit();
}
$messages = [];
if (isset($_POST['btnCreer'])){
    $messages = traitementNouvelArticle($bd);
}
affDebutMenuEntete("Nouvel article");
affFormulaireNouvelArticle($messages);
affPiedFin();
mysqli_close($bd);

/**
 * Traite la création d'un nouvel article
 */
function traitementNouvelArticle($bd): array {
    $messages = [];

    $requiered_params = ['titre', 'resume', 'texte'];
    $optional_params = ['MAX_FILE_SIZE','btnCreer', 'image'];


    if (!parametresControle('post', $requiered_params, $optional_params)) {
        sessionExit('../index.php');
    }

    $titre = isset($_POST['titre']) ? $_POST['titre'] : '';
    $resume = isset($_POST['resume']) ? $_POST['resume'] : '';
    $texte = isset($_POST['texte']) ? $_POST['texte'] : '';

    // Validation du titre
    $erreurTitre = checkNoHTML($titre, 'titre');
    if ($erreurTitre !== false) {
        $messages[] = $erreurTitre;
    } else {
        $titre = trim($titre);
    }

    // Validation du résumé
    $erreurResume = checkNoHTML($resume, 'résumé');
    if ($erreurResume !== false) {
        $messages[] = $erreurResume;
    } else {
        $resume = trim($resume);
    }

    // Validation du texte
    $erreurTexte = checkNoHTML($texte, 'texte');
    if ($erreurTexte !== false) {
        $messages[] = $erreurTexte;
    } else {
        $texte = trim($texte);
    }

    // Validation de l'image si présente
    $f = [];
    $image_err = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== 4) {
        $f = $_FILES['image'];
        $image_err = validateImage($f);
        if ($image_err !== '') {
            $messages[] = $image_err;
        }
    }

    if (empty($messages)) {
        $pseudo = $_SESSION['pseudo'];

        if (insertArticle($bd, $titre, $resume, $texte, $pseudo)) {
            $id = mysqli_insert_id($bd);
            $success_msg = "Votre article a été créé avec succès.";

            // // Traitement de l'image si présente
            // if (!empty($f) && $f['error'] === 0) {
            //     $image_err = processAndUploadImage($f, $id);
            //     if ($image_err !== '') {
            //         $success_msg .= " Cependant, " . $image_err;
            //     } else {
            //         $success_msg .= " L'image a été uploadée et traitée avec succès.";
            //     }
            // }

            return ['success' => $success_msg];
        } else {
            $messages[] = "Une erreur est survenue lors de la création de l'article.";
        }
    }

    return $messages;
}


/**
 * Affiche le formulaire de création d'un nouvel article
 *
 * @param   array         $messages   tableau associatif (["type" => "message"])
 * @return  void
 */
function affFormulaireNouvelArticle(array $messages = []): void {

    echo '<section id="nouvelArticle">',
            '<h2>Rédiger un nouvel article</h2>',
            '<p>Remplissez le formulaire ci-dessous pour créer un nouvel article.</p>';

    if (isset($messages['success'])) {
        echo '<div id="succes">',
             '<p>', htmlProtegerSorties($messages['success']), '</p>',
             '</div>';
        $messages = [];
    }

    if (!empty($messages)) {
        echo '<div id="erreurs">',
             '<p>Les erreurs suivantes ont été détectées :</p>',
             '<ul>';
        foreach ($messages as $erreur) {
            echo '<li>', htmlProtegerSorties($erreur), '</li>';
        }
        echo '</ul>',
             '</div>';
    }

    $titreValue = isset($_POST['titre']) ? htmlProtegerSorties($_POST['titre']) : '';
    $resumeValue = isset($_POST['resume']) ? htmlProtegerSorties($_POST['resume']) : '';
    $texteValue = isset($_POST['texte']) ? htmlProtegerSorties($_POST['texte']) : '';

    echo '<form action="nouveau.php" method="post" enctype="multipart/form-data">',
         '<input type="hidden" name="MAX_FILE_SIZE" value="' . CONST_FILE_SIZE_MAX . '">',
                '<table>';

    affLigneInput('text', 'titre', 'txtTitre', 'Titre de l\'article :', $titreValue);

    // Champ résumé (textarea)
    echo '<tr>',
            '<td><label for="txtResume">Résumé :</label></td>',
            '<td><textarea name="resume" id="txtResume" rows="4" cols="50">', $resumeValue, '</textarea></td>',
         '</tr>';

    // Champ texte (textarea)
    echo '<tr>',
            '<td><label for="txtTexte">Texte de l\'article :</label></td>',
            '<td><textarea name="texte" id="txtTexte" rows="10" cols="50">', $texteValue, '</textarea></td>',
         '</tr>';

    // Champ upload image
    echo '<tr>',
            '<td><label for="fileImage">Image (facultatif) :</label></td>',
            '<td><input type="file" name="image" id="fileImage" accept="image/jpeg"></td>',
         '</tr>';

    echo '<tr>',
            '<td colspan="2">',
                '<input type="submit" name="btnCreer" value="Créer l\'article">',
                ' ',
                '<input type="reset" value="Réinitialiser">',
            '</td>',
        '</tr>',
        '</table>',
        '</form>',
        '</section>';
}
