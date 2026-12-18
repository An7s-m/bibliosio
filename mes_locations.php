<?php
// =====================================================================
//  mes_locations.php : les jeux loués par le client connecté
// =====================================================================
require_once __DIR__ . '/inc/init.php';
exiger_client();

$req = $bdd->prepare(
    'SELECT L.IdLIVRE, L.TitreLivre, L.ImageLivre, EM.DateDebut, EM.DatePrevue, EM.DateRetour
     FROM EMPRUNT EM JOIN LIVRE L ON L.IdLIVRE = EM.IdLIVRE
     WHERE EM.IdELEVE = :eleve
     ORDER BY EM.DateDebut DESC'
);
$req->execute(['eleve' => $_SESSION['client_id']]);
$tous = $req->fetchAll();

$enCours    = array_filter($tous, fn($l) => $l['DateRetour'] === null);
$historique = array_filter($tous, fn($l) => $l['DateRetour'] !== null);
$aujourdhui = date('Y-m-d');

$titrePage  = 'Mes locations';
$pageActive = 'compte';
$iconePage  = 'utilisateur';
require __DIR__ . '/inc/entete.php';
?>

<p>Bonjour <?= e($_SESSION['client_prenom'] ?? '') ?> !
   <a class="lien-discret" href="deconnexion.php"><?= icone('sortie') ?> Se déconnecter</a></p>

<h2>En ce moment</h2>
<?php if ($enCours): ?>
    <div class="tableau-defilant">
        <table class="tableau">
            <caption class="visuellement-cache">Jeux que tu loues actuellement</caption>
            <thead>
                <tr><th scope="col">Jeu</th><th scope="col">Loué le</th><th scope="col">À rendre le</th><th scope="col">Action</th></tr>
            </thead>
            <tbody>
                <?php foreach ($enCours as $l): ?>
                    <tr>
                        <td><a href="livre.php?id=<?= (int) $l['IdLIVRE'] ?>"><?= e($l['TitreLivre']) ?></a></td>
                        <td><?= e(date_fr($l['DateDebut'])) ?></td>
                        <td>
                            <?= e(date_fr($l['DatePrevue'])) ?>
                            <?php if ($l['DatePrevue'] < $aujourdhui): ?><strong> (en retard)</strong><?php endif; ?>
                        </td>
                        <td>
                            <form method="post" action="client_rendre.php"
                                  data-confirmer="Rendre « <?= e($l['TitreLivre']) ?> » ?">
                                <?= csrf_champ() ?>
                                <input type="hidden" name="id" value="<?= (int) $l['IdLIVRE'] ?>">
                                <button type="submit" class="bouton-mini">Rendre</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <p class="vide">Tu ne loues aucun jeu pour le moment.
        <a href="catalogue.php?etat=<?= ETAT_DISPONIBLE ?>">Voir les jeux disponibles</a></p>
<?php endif; ?>

<h2>Historique</h2>
<?php if ($historique): ?>
    <div class="tableau-defilant">
        <table class="tableau">
            <caption class="visuellement-cache">Jeux que tu as déjà rendus</caption>
            <thead>
                <tr><th scope="col">Jeu</th><th scope="col">Loué le</th><th scope="col">Rendu le</th></tr>
            </thead>
            <tbody>
                <?php foreach ($historique as $l): ?>
                    <tr>
                        <td><a href="livre.php?id=<?= (int) $l['IdLIVRE'] ?>"><?= e($l['TitreLivre']) ?></a></td>
                        <td><?= e(date_fr($l['DateDebut'])) ?></td>
                        <td><?= e(date_fr($l['DateRetour'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <p class="vide">Aucune location terminée pour l'instant.</p>
<?php endif; ?>

<?php require __DIR__ . '/inc/pied.php'; ?>
