<?php
require_once __DIR__ . '/ui.php';
$page = basename($_SERVER['SCRIPT_NAME']);
$u = $_SESSION['utilisateur'] ?? null;

// Menu latéral selon le rôle : [page, icône, libellé]
$menus = [
    'admin' => [
        ['index.php', 'accueil', 'Tableau de bord'], ['utilisateurs.php', 'utilisateurs', 'Gestion des utilisateurs'],
        ['etudiants.php', 'etudiant', 'Étudiants'], ['employes.php', 'employe', 'Employés'],
        ['absences.php', 'cal_plus', 'Absences'], ['justificatifs.php', 'fichier', 'Justificatifs'],
        ['index.php#statistiques', 'stats', 'Statistiques globales'], ['rapports.php', 'export', 'Exporter les rapports'],
    ],
    'parent' => [
        ['index.php', 'accueil', 'Tableau de bord'], ['enfants.php', 'enfants', 'Mes enfants'],
        ['absences.php', 'calendrier', 'Absences de mes enfants'], ['justificatifs.php', 'fichier', 'Justificatifs'],
        ['index.php#statistiques', 'stats', 'Statistiques'],
    ],
];
$action_courante = $_GET['action'] ?? '';
$actif = function (string $href) use ($page, $action_courante): bool {
    $cible = strtok($href, '?#');
    if ($cible !== $page || strpos($href, '#') !== false) return false;
    if (strpos($href, 'action=ajouter') !== false) return $action_courante === 'ajouter';
    return true;
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titre ?? APP_SOUS_TITRE) ?> – <?= e(APP_NOM) ?></title>
<link rel="stylesheet" href="assets/style.css?v=<?= @filemtime(__DIR__ . '/../assets/style.css') ?: 2 ?>">
</head>
<body class="<?= $u ? 'app' : 'publique' ?>">
<?php if ($u): ?>
<aside class="barre-laterale">
  <a class="marque" href="index.php"><?= logo_sijili(132) ?><span class="marque-nom"><?= e(APP_NOM) ?></span><span class="marque-sous"><?= e(APP_SOUS_TITRE) ?></span><span class="marque-trait"></span></a>
  <nav class="menu">
    <?php foreach ($menus[$u['role']] ?? $menus['admin'] as [$href, $ico, $lib]): ?>
      <a href="<?= e($href) ?>" class="<?= $actif($href) ? 'actif' : '' ?>"><?= icone($ico) ?><span><?= e($lib) ?></span></a>
    <?php endforeach; ?>
    <hr>
    <a href="logout.php"><?= icone('sortie') ?><span>Déconnexion</span></a>
  </nav>
  <?= silhouette_ville() ?>
</aside>
<div class="zone">
  <header class="barre-haut">
    <div class="haut-gauche"><?= etoile() ?><span>Établissement scolaire</span><span class="sep">|</span><span>Espace <?= e(libelle_role()) ?></span></div>
    <div class="haut-droite">
      <?php if (!est_parent()): $nb_attente = (int)db()->query("SELECT COUNT(*) FROM justificatifs WHERE statut = 'En attente'")->fetchColumn(); ?>
        <a class="cloche" href="justificatifs.php?statut=En+attente" title="Justificatifs en attente"><?= icone('cloche') ?><?php if ($nb_attente): ?><b><?= $nb_attente ?></b><?php endif; ?></a>
      <?php endif; ?>
      <div class="profil"><span class="avatar"><?= e(mb_strtoupper(mb_substr($u['nom_complet'] ?: $u['login'], 0, 1))) ?></span>
        <span class="profil-texte">Bonjour, <b><?= e($u['nom_complet'] ?: $u['login']) ?></b><small><?= e(libelle_role()) ?></small></span></div>
    </div>
  </header>
<?php endif; ?>
<main class="conteneur">
<?php if ($f = flash()): ?><div class="alerte <?= e($f[0]) ?>"><?= e($f[1]) ?></div><?php endif; ?>
