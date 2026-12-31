<?php
// Rapports : bilan par statut et par personne + export Excel / PDF avec filtres
require_once 'includes/fonctions.php';
require_once 'includes/filtres_absences.php';
exiger_role('admin');
$lignes = filtres_absences($_GET);
$qs = http_build_query(array_intersect_key($_GET, array_flip(['type', 'statut', 'du', 'au', 'q'])));
$par_statut = array_fill_keys(STATUTS_ABSENCE, 0);
$par_personne = [];
foreach ($lignes as $l) {
    $par_statut[$l['statut']]++;
    $k = $l['type_personne'] . ':' . $l['personne_id'];
    $par_personne[$k] ??= ['nom' => $l['nom'] . ' ' . $l['prenom'], 'ratt' => $l['rattachement'], 'n' => 0, 'h' => 0, 'nj' => 0];
    $par_personne[$k]['n']++; $par_personne[$k]['h'] += (float)$l['duree_heures'];
    if ($l['statut'] !== 'Justifiée') $par_personne[$k]['nj']++;
}
uasort($par_personne, fn($x, $y) => $y['h'] <=> $x['h']);
$titre = 'Rapports';
require 'includes/header.php'; ?>
<div class="entete"><h1>Rapports et exports</h1>
  <div><a class="btn gris" href="export.php?format=excel&<?= $qs ?>">⬇ Excel</a> <a class="btn" href="export.php?format=pdf&<?= $qs ?>" target="_blank">⬇ PDF</a></div></div>
<form class="recherche filtres carte">
  <?php if (est_admin()): ?><select name="type"><option value="">Étudiants et employés</option><option value="etudiant" <?= ($_GET['type'] ?? '') === 'etudiant' ? 'selected' : '' ?>>Étudiants</option><option value="employe" <?= ($_GET['type'] ?? '') === 'employe' ? 'selected' : '' ?>>Employés</option></select><?php endif; ?>
  <select name="statut"><option value="">Tous les statuts</option><?php foreach (STATUTS_ABSENCE as $s): ?><option <?= ($_GET['statut'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
  <label class="inline">Du <input type="date" name="du" value="<?= e($_GET['du'] ?? '') ?>"></label>
  <label class="inline">Au <input type="date" name="au" value="<?= e($_GET['au'] ?? '') ?>"></label>
  <button class="btn gris">Appliquer</button> <a href="rapports.php">Réinitialiser</a>
</form>
<div class="kpis">
  <?= carte_kpi('calendrier', 'rouge', 'Absences', count($lignes), array_sum(array_column($lignes, 'duree_heures')) . ' heures') ?>
  <?= carte_kpi('check', 'vert', 'Justifiées', $par_statut['Justifiée']) ?>
  <?= carte_kpi('sablier', 'bleu', 'En attente', $par_statut['En attente']) ?>
  <?= carte_kpi('alerte', 'rouge', 'Non justifiées', $par_statut['Non justifiée']) ?>
</div>
<section class="carte"><h2><?= icone('stats') ?> Bilan par personne</h2>
  <table class="tableau"><thead><tr><th>Personne</th><th>Filière / service</th><th>Absences</th><th>Heures</th><th>Non justifiées</th></tr></thead><tbody>
  <?php foreach ($par_personne as $p): ?><tr><td><?= e($p['nom']) ?></td><td><?= e($p['ratt']) ?></td><td><?= $p['n'] ?></td><td><?= $p['h'] ?> h</td><td><?= $p['nj'] ?></td></tr><?php endforeach; ?>
  <?php if (!$par_personne): ?><tr><td colspan="5" class="vide">Aucune absence pour ces filtres.</td></tr><?php endif; ?>
  </tbody></table>
</section>
<?php require 'includes/footer.php';
