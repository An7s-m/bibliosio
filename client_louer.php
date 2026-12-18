<?php
// =====================================================================
//  client_louer.php : un client loue un jeu disponible
//  Deux écritures qui vont ensemble : une ligne dans EMPRUNT et le jeu
//  qui passe à l'état « Emprunté ». Tu les mets dans une transaction :
//  soit tout est enregistré, soit rien.
// =====================================================================
require_once __DIR__ . '/inc/init.php';
exiger_client();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('catalogue.php');
}
csrf_verifier();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    flash('erreur', 'Jeu inconnu.');
    rediriger('catalogue.php');
}

$aujourdhui = date('Y-m-d');
$retour     = date('Y-m-d', strtotime('+' . DUREE_LOCATION_JOURS . ' days'));

try {
    $bdd->beginTransaction();

    // FOR UPDATE verrouille la ligne : deux clients ne peuvent pas louer le même jeu en même temps.
    $req = $bdd->prepare('SELECT TitreLivre, CdETAT FROM LIVRE WHERE IdLIVRE = :id FOR UPDATE');
    $req->execute(['id' => $id]);
    $livre = $req->fetch();

    if (!$livre || (int) $livre['CdETAT'] !== ETAT_DISPONIBLE) {
        $bdd->rollBack();
        flash('erreur', 'Ce jeu n\'est plus disponible.');
        rediriger('livre.php?id=' . $id);
    }

    $req = $bdd->prepare(
        'INSERT INTO EMPRUNT (IdELEVE, IdLIVRE, DateDebut, DatePrevue)
         VALUES (:eleve, :livre, :debut, :prevue)'
    );
    $req->execute([
        'eleve'  => $_SESSION['client_id'],
        'livre'  => $id,
        'debut'  => $aujourdhui,
        'prevue' => $retour,
    ]);

    $req = $bdd->prepare('UPDATE LIVRE SET CdETAT = :etat WHERE IdLIVRE = :id');
    $req->execute(['etat' => ETAT_EMPRUNTE, 'id' => $id]);

    $bdd->commit();
    flash('succes', '« ' . $livre['TitreLivre'] . ' » est à toi jusqu\'au ' . date_fr($retour) . '.');
    rediriger('mes_locations.php');
} catch (PDOException $e) {
    if ($bdd->inTransaction()) {
        $bdd->rollBack();
    }
    error_log('BiblioSio - location : ' . $e->getMessage());
    // 23000 : clé primaire (élève, livre, date) déjà utilisée = même jeu loué deux fois le même jour.
    if ($e->getCode() === '23000') {
        flash('erreur', 'Tu as déjà loué ce jeu aujourd\'hui. Réessaie demain.');
    } else {
        flash('erreur', 'La location a échoué. Réessaie.');
    }
    rediriger('livre.php?id=' . $id);
}
