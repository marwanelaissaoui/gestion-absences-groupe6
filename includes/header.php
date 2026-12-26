<?php $page = basename($_SERVER['SCRIPT_NAME']); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titre ?? APP_NOM) ?> – <?= e(APP_NOM) ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php if (!empty($_SESSION['utilisateur'])): ?>
<nav class="nav">
  <span class="logo">📋 <?= e(APP_NOM) ?></span>
  <a href="index.php" class="<?= $page === 'index.php' ? 'actif' : '' ?>">Tableau de bord</a>
  <a href="etudiants.php" class="<?= $page === 'etudiants.php' ? 'actif' : '' ?>">Étudiants</a>
  <a href="employes.php" class="<?= $page === 'employes.php' ? 'actif' : '' ?>">Employés</a>
  <a href="absences.php" class="<?= $page === 'absences.php' ? 'actif' : '' ?>">Absences</a>
  <a href="justificatifs.php" class="<?= $page === 'justificatifs.php' ? 'actif' : '' ?>">Justificatifs</a>
  <span class="user">👤 <?= e($_SESSION['utilisateur']['login']) ?> · <a href="logout.php">Déconnexion</a></span>
</nav>
<?php endif; ?>
<main class="conteneur">
<?php if ($f = flash()): ?><div class="alerte <?= e($f[0]) ?>"><?= e($f[1]) ?></div><?php endif; ?>
