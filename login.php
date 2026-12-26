<?php
require_once 'includes/fonctions.php';
if (!empty($_SESSION['utilisateur'])) rediriger('index.php');
$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $st = db()->prepare('SELECT * FROM utilisateurs WHERE login = ?');
    $st->execute([trim($_POST['login'] ?? '')]);
    $u = $st->fetch();
    if ($u && password_verify($_POST['mot_de_passe'] ?? '', $u['mot_de_passe'])) {
        session_regenerate_id(true);
        $_SESSION['utilisateur'] = ['id' => $u['id'], 'login' => $u['login'], 'role' => $u['role']];
        rediriger('index.php');
    }
    $erreur = 'Identifiant ou mot de passe incorrect.';
}
$titre = 'Connexion';
require 'includes/header.php';
?>
<div class="carte connexion">
  <h1>📋 <?= e(APP_NOM) ?></h1>
  <p class="muted">Connectez-vous pour gérer les absences.</p>
  <?php if ($erreur): ?><div class="alerte erreur"><?= e($erreur) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_champ() ?>
    <label>Identifiant <input name="login" required autofocus></label>
    <label>Mot de passe <input type="password" name="mot_de_passe" required></label>
    <button class="btn">Se connecter</button>
  </form>
  <p class="muted petit">Identifiants de démonstration communiqués à l'enseignante.</p>
</div>
<?php require 'includes/footer.php'; ?>
