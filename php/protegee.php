<?php
require_once __DIR__ . '/bibli_gazette.php';
require_once __DIR__ . '/bibli_generale.php';

session_start();

if (!estAuthentifie()) {
    header('Location: ../index.php');
    exit();
}

ob_start();

$pseudo = $_SESSION['pseudo'];
$sid = session_id();

$bd = bdConnect();

$pseudoEchappe = mysqli_real_escape_string($bd, $pseudo);
$sql = "SELECT * FROM utilisateur WHERE utPseudo = '$pseudoEchappe'";
$res = bdSendRequest($bd, $sql);

if (mysqli_num_rows($res) == 0) {
    sessionExit('../index.php');
}

$user = mysqli_fetch_assoc($res);
mysqli_free_result($res);
mysqli_close($bd);

affDebutMenuEntete('Accès restreint', '..', $pseudo, (bool)$user['utRedacteur']);

echo '<section id="protegee">',
        '<h2>Accès restreint aux utilisateurs authentifiés</h2>',
        '<p> <strong> Pseudo : ', htmlProtegerSorties($pseudo), '</strong>.</p>',
        '<ul>',
        '<li> SID : ', htmlProtegerSorties($sid), '</li>';
foreach ($user as $key => $value) {
    echo '<li>', htmlProtegerSorties($key), ': ', htmlProtegerSorties($value), '</li>';
}
echo '</ul>',
    '</section>';

affPiedFin();

ob_end_flush();



