<?php
// =====================================================================
//  client.php : les fonctions du compte client (celui qui loue les jeux)
//  Le client est une ligne de la table ELEVE (avec un identifiant et un
//  mot de passe hashé). Sa session est séparée de celle de l'admin.
// =====================================================================

// Durée d'une location, en jours.
define('DUREE_LOCATION_JOURS', 7);

function client_connecte(): bool
{
    return !empty($_SESSION['client_id']);
}

/** Tu places cet appel en haut de chaque page réservée aux clients. */
function exiger_client(): void
{
    if (!client_connecte()) {
        flash('info', 'Connecte-toi pour louer ou rendre un jeu.');
        rediriger('client_connexion.php');
    }
}

/** Tu renvoies la location en cours de ce client pour ce jeu, ou null. */
function emprunt_en_cours(PDO $bdd, int $idLivre, int $idClient): ?array
{
    $req = $bdd->prepare(
        'SELECT DateDebut, DatePrevue FROM EMPRUNT
         WHERE IdLIVRE = :livre AND IdELEVE = :eleve AND DateRetour IS NULL
         ORDER BY DateDebut DESC LIMIT 1'
    );
    $req->execute(['livre' => $idLivre, 'eleve' => $idClient]);
    $emprunt = $req->fetch();
    return $emprunt ?: null;
}
