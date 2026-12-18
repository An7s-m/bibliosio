<?php
// =====================================================================
//  client_inscription.php : création d'un compte client (table ELEVE)
// =====================================================================
require_once __DIR__ . '/inc/init.php';

if (client_connecte()) {
    rediriger('mes_locations.php');
}

$erreurs = [];
$nom = $prenom = $login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $nom    = trim((string) ($_POST['nom'] ?? ''));
    $prenom = trim((string) ($_POST['prenom'] ?? ''));
    $login  = trim((string) ($_POST['login'] ?? ''));
    $mdp    = (string) ($_POST['mdp'] ?? '');
    $mdp2   = (string) ($_POST['mdp2'] ?? '');

    if ($nom === '' || mb_strlen($nom) > 45) {
        $erreurs[] = 'Le nom est obligatoire (45 caractères maximum).';
    }
    if ($prenom === '' || mb_strlen($prenom) > 45) {
        $erreurs[] = 'Le prénom est obligatoire (45 caractères maximum).';
    }
    if (!preg_match('/^[A-Za-z0-9_.-]{3,45}$/', $login)) {
        $erreurs[] = 'L\'identifiant doit faire 3 à 45 caractères : lettres, chiffres, _ . ou -.';
    }
    if (strlen($mdp) < 8) {
        $erreurs[] = 'Le mot de passe doit faire au moins 8 caractères.';
    }
    if ($mdp !== $mdp2) {
        $erreurs[] = 'Les deux mots de passe ne sont pas identiques.';
    }

    // Tu vérifies que l'identifiant est libre.
    if (!$erreurs) {
        $req = $bdd->prepare('SELECT COUNT(*) FROM ELEVE WHERE LoginEleve = :login');
        $req->execute(['login' => $login]);
        if ((int) $req->fetchColumn() > 0) {
            $erreurs[] = 'Cet identifiant est déjà pris, choisis-en un autre.';
        }
    }

    if (!$erreurs) {
        try {
            // Tu stockes le HASH du mot de passe, jamais le mot de passe lui-même.
            $req = $bdd->prepare(
                'INSERT INTO ELEVE (NomEleve, PrenomEleve, LoginEleve, MdpEleve)
                 VALUES (:nom, :prenom, :login, :mdp)'
            );
            $req->execute([
                'nom'    => $nom,
                'prenom' => $prenom,
                'login'  => $login,
                'mdp'    => password_hash($mdp, PASSWORD_DEFAULT),
            ]);
            session_regenerate_id(true);
            $_SESSION['client_id']     = (int) $bdd->lastInsertId();
            $_SESSION['client_login']  = $login;
            $_SESSION['client_prenom'] = $prenom;
            flash('succes', 'Bienvenue ' . $prenom . ' ! Ton compte est créé.');
            rediriger('catalogue.php');
        } catch (PDOException $e) {
            error_log('BiblioSio - inscription : ' . $e->getMessage());
            $erreurs[] = 'L\'inscription a échoué (identifiant déjà pris ?). Réessaie.';
        }
    }
}

$titrePage  = 'Créer un compte';
$pageActive = 'compte';
$iconePage  = 'utilisateur';
require __DIR__ . '/inc/entete.php';
?>

<p>Crée ton compte pour louer des jeux et les rendre depuis le site.</p>

<?php if ($erreurs): ?>
    <div class="alerte alerte-erreur" role="alert">
        <ul><?php foreach ($erreurs as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form class="formulaire etroit" method="post" action="client_inscription.php">
    <?= csrf_champ() ?>
    <div class="champ">
        <label for="nom">Nom <span class="obligatoire">*</span></label>
        <input type="text" id="nom" name="nom" value="<?= e($nom) ?>" maxlength="45" required autocomplete="family-name">
    </div>
    <div class="champ">
        <label for="prenom">Prénom <span class="obligatoire">*</span></label>
        <input type="text" id="prenom" name="prenom" value="<?= e($prenom) ?>" maxlength="45" required autocomplete="given-name">
    </div>
    <div class="champ">
        <label for="login">Identifiant <span class="obligatoire">*</span></label>
        <input type="text" id="login" name="login" value="<?= e($login) ?>" maxlength="45" required autocomplete="username">
    </div>
    <div class="champ">
        <label for="mdp">Mot de passe (8 caractères minimum) <span class="obligatoire">*</span></label>
        <input type="password" id="mdp" name="mdp" minlength="8" required autocomplete="new-password">
    </div>
    <div class="champ">
        <label for="mdp2">Confirme le mot de passe <span class="obligatoire">*</span></label>
        <input type="password" id="mdp2" name="mdp2" minlength="8" required autocomplete="new-password">
    </div>
    <p class="actions">
        <button type="submit" class="bouton"><?= icone('plus') ?> Créer mon compte</button>
        <a class="bouton bouton-secondaire" href="client_connexion.php">J'ai déjà un compte</a>
    </p>
</form>

<?php require __DIR__ . '/inc/pied.php'; ?>
