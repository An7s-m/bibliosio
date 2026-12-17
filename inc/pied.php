<?php
// =====================================================================
//  pied.php : le bas de chaque page (colonne de droite + pied de page)
// =====================================================================
// Tu comptes les livres par état pour les raccourcis de la colonne.
$compteurs = $bdd->query(
    'SELECT E.CdETAT, E.LibEtat, COUNT(L.IdLIVRE) AS nb
     FROM ETAT E LEFT JOIN LIVRE L ON L.CdETAT = E.CdETAT
     GROUP BY E.CdETAT, E.LibEtat ORDER BY E.CdETAT'
)->fetchAll();
?>
        </div><!-- /.contenu -->
    </main>

    <aside class="colonne" aria-label="Compte et raccourcis">
        <ul class="liens-compte">
            <?php if (est_connectee()): ?>
                <li class="bonjour">Bonjour <?= e($_SESSION['maitresse_login']) ?></li>
                <li><a href="maitresse.php"><?= icone('maitresse') ?> Espace admin</a></li>
                <li><a href="livre_form.php"><?= icone('plus') ?> Ajouter un jeu</a></li>
                <li><a href="deconnexion.php"><?= icone('sortie') ?> Se déconnecter</a></li>
            <?php else: ?>
                <li><a href="connexion.php"><?= icone('utilisateur') ?> Se connecter</a></li>
            <?php endif; ?>
        </ul>

        <h2 class="titre-colonne">Les jeux par état</h2>
        <ul class="liens-etats">
            <?php foreach ($compteurs as $c): ?>
                <li>
                    <a href="catalogue.php?etat=<?= (int) $c['CdETAT'] ?>">
                        <?= badge_etat((int) $c['CdETAT'], $c['LibEtat']) ?>
                        <span class="nb"><?= (int) $c['nb'] ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

        <form class="recherche-colonne" action="catalogue.php" method="get" role="search">
            <label for="q-colonne">Chercher un jeu</label>
            <div class="champ-recherche">
                <input type="search" id="q-colonne" name="q" placeholder="Ex. : FORTNITE">
                <button type="submit" aria-label="Lancer la recherche"><?= icone('recherche') ?></button>
            </div>
        </form>
    </aside>
</div>

<footer class="pied">
    <ul>
        <li><a href="index.php">Accueil</a></li>
        <li><a href="catalogue.php">Catalogue</a></li>
        <li><a href="catalogue.php?etat=<?= ETAT_DISPONIBLE ?>">Jeux disponibles</a></li>
        <li><a href="maitresse.php">Espace Admin</a></li>
    </ul>
    <p><?= e(APP_NOM) ?> · Atelier professionnel BTS SIO SLAM · <?= date('Y') ?></p>
</footer>
</body>
</html>
