<?php
require_once 'includes/fonctions.php';
require_once 'includes/ui.php';
if (!empty($_SESSION['utilisateur'])) rediriger('index.php');
$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $st = db()->prepare('SELECT * FROM utilisateurs WHERE login = ?');
    $st->execute([trim($_POST['login'] ?? '')]);
    $u = $st->fetch();
    if ($u && password_verify($_POST['mot_de_passe'] ?? '', $u['mot_de_passe'])) {
        session_regenerate_id(true);
        $_SESSION['utilisateur'] = ['id' => $u['id'], 'login' => $u['login'], 'role' => $u['role'], 'nom_complet' => $u['nom_complet'] ?? ''];
        rediriger('index.php');
    }
    $erreur = 'Identifiant ou mot de passe incorrect.';
}
$titre = 'Connexion';
require 'includes/header.php';
?>
<div class="connexion-page">
  <div class="connexion-visuel">
    <svg class="vagues" viewBox="0 0 600 700" preserveAspectRatio="none" aria-hidden="true">
      <path d="M0 640c160-40 340-30 600 25v35H0z" fill="#c1272d"/><path d="M0 668c170-30 350-20 600 22v10H0z" fill="#fff" opacity=".18"/>
    </svg>
    <div class="connexion-marque"><?= logo_sijili(190) ?><h1><?= e(APP_NOM) ?></h1><p><?= e(APP_SOUS_TITRE) ?></p></div>
    <ul class="connexion-roles">
      <li><?= icone('utilisateurs') ?><span><b>Directeur</b> – étudiants, employés, absences, justificatifs et exports</span></li>
      <li><?= icone('enfants') ?><span><b>Parent</b> – suivi des absences de ses enfants</span></li>
    </ul>
    <?= silhouette_ville() ?>
  </div>
  <div class="connexion-form">
    <div class="carte connexion">
      <div class="connexion-entete"><?= etoile('#c1272d', 26) ?><span>Espace sécurisé</span></div>
      <h2>Connexion</h2>
      <p class="muted">Connectez-vous pour accéder à votre espace.</p>
      <?php if ($erreur): ?><div class="alerte erreur"><?= e($erreur) ?></div><?php endif; ?>
      <form method="post" class="formulaire">
        <?= csrf_champ() ?>
        <label>Identifiant <input name="login" required autofocus autocomplete="username"></label>
        <label>Mot de passe <input type="password" name="mot_de_passe" required autocomplete="current-password"></label>
        <button class="btn btn-large"><?= icone('cadenas') ?> Se connecter</button>
      </form>
      <p class="muted petit">Les identifiants des comptes de démonstration sont communiqués à l'enseignante.</p>
    </div>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
