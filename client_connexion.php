<?php
// =====================================================================
//  client_connexion.php : connexion d'un client (table ELEVE)
// =====================================================================
require_once __DIR__ . '/inc/init.php';

if (client_connecte()) {
    rediriger('mes_locations.php');
}

$erreur = '';
$login  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $login = trim((string) ($_POST['login'] ?? ''));
    $mdp   = (string) ($_POST['mdp'] ?? '');

    // Après 5 échecs, tu imposes 30 secondes d'attente.
    $echecs  = $_SESSION['echecs_client'] ?? 0;
    $attente = ($_SESSION['dernier_echec_client'] ?? 0) + 30 - time();

    if ($echecs >= 5 && $attente > 0) {
        $erreur = "Trop d'essais. Patiente encore $attente secondes.";
    } else {
        $req = $bdd->prepare('SELECT IdELEVE, PrenomEleve, LoginEleve, MdpEleve FROM ELEVE WHERE LoginEleve = :login');
        $req->execute(['login' => $login]);
        $compte = $req->fetch();

        // Les élèves du jeu d'essai n'ont pas de mot de passe (NULL) : ils ne peuvent pas se connecter.
        if ($compte && $compte['MdpEleve'] !== null && password_verify($mdp, $compte['MdpEleve'])) {
            session_regenerate_id(true);
            $_SESSION['client_id']     = (int) $compte['IdELEVE'];
            $_SESSION['client_login']  = $compte['LoginEleve'];
            $_SESSION['client_prenom'] = $compte['PrenomEleve'];
            unset($_SESSION['echecs_client'], $_SESSION['dernier_echec_client']);
            flash('succes', 'Content de te revoir ' . $compte['PrenomEleve'] . ' !');
            rediriger('mes_locations.php');
        }

        $_SESSION['echecs_client'] = $echecs + 1;
        $_SESSION['dernier_echec_client'] = time();
        $erreur = 'Identifiant ou mot de passe incorrect.';
    }
}

$titrePage  = 'Connexion client';
$pageActive = 'compte';
$iconePage  = 'utilisateur';
require __DIR__ . '/inc/entete.php';
?>

<p>Connecte-toi pour louer un jeu ou rendre celui que tu as emprunté.</p>

<?php if ($erreur): ?>
    <div class="alerte alerte-erreur" role="alert"><?= e($erreur) ?></div>
<?php endif; ?>

<form class="formulaire etroit" method="post" action="client_connexion.php">
    <?= csrf_champ() ?>
    <div class="champ">
        <label for="login">Identifiant</label>
        <input type="text" id="login" name="login" value="<?= e($login) ?>" required autocomplete="username" autofocus>
    </div>
    <div class="champ">
        <label for="mdp">Mot de passe</label>
        <input type="password" id="mdp" name="mdp" required autocomplete="current-password">
    </div>
    <p class="actions">
        <button type="submit" class="bouton"><?= icone('utilisateur') ?> Se connecter</button>
        <a class="bouton bouton-secondaire" href="client_inscription.php">Créer un compte</a>
    </p>
</form>

<p><a class="lien-discret" href="connexion.php">Accès administrateur</a></p>

<?php require __DIR__ . '/inc/pied.php'; ?>
