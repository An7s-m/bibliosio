<?php
// =====================================================================
//  client_rendre.php : un client rend un jeu qu'il a loué
//  Tu notes la date de retour dans EMPRUNT et le jeu redevient disponible
//  (là aussi dans une transaction).
// =====================================================================
require_once __DIR__ . '/inc/init.php';
exiger_client();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('mes_locations.php');
}
csrf_verifier();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$livre = $id ? trouver_livre($bdd, $id) : null;
if ($livre === null) {
    flash('erreur', 'Jeu inconnu.');
    rediriger('mes_locations.php');
}

try {
    $bdd->beginTransaction();

    // Tu ne rends que TES locations en cours (IdELEVE = le client connecté).
    $req = $bdd->prepare(
        'UPDATE EMPRUNT SET DateRetour = :retour
         WHERE IdELEVE = :eleve AND IdLIVRE = :livre AND DateRetour IS NULL'
    );
    $req->execute(['retour' => date('Y-m-d'), 'eleve' => $_SESSION['client_id'], 'livre' => $id]);

    if ($req->rowCount() === 0) {
        $bdd->rollBack();
        flash('erreur', 'Tu n\'as pas ce jeu en location.');
        rediriger('mes_locations.php');
    }

    $req = $bdd->prepare('UPDATE LIVRE SET CdETAT = :etat WHERE IdLIVRE = :id');
    $req->execute(['etat' => ETAT_DISPONIBLE, 'id' => $id]);

    $bdd->commit();
    flash('succes', 'Merci ! « ' . $livre['TitreLivre'] . ' » est de retour.');
} catch (PDOException $e) {
    if ($bdd->inTransaction()) {
        $bdd->rollBack();
    }
    error_log('BiblioSio - retour : ' . $e->getMessage());
    flash('erreur', 'Le retour a échoué. Réessaie.');
}
rediriger('mes_locations.php');
