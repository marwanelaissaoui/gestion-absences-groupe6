<?php
// T08 – Tableau de bord et statistiques
require_once 'includes/fonctions.php';
exiger_connexion();
$pdo = db();
$nb_etu = $pdo->query('SELECT COUNT(*) FROM etudiants')->fetchColumn();
$nb_emp = $pdo->query('SELECT COUNT(*) FROM employes')->fetchColumn();
$absences = $pdo->query(sql_absences())->fetchAll();
$nb_abs = count($absences);
$heures = array_sum(array_column($absences, 'duree_heures'));
$par_statut = array_fill_keys(STATUTS_ABSENCE, 0);
$par_mois = [];
for ($i = 5; $i >= 0; $i--) $par_mois[date('Y-m', strtotime("first day of -$i month"))] = 0;
$par_personne = [];
$ce_mois = 0;
foreach ($absences as $a) {
    $par_statut[$a['statut']] = ($par_statut[$a['statut']] ?? 0) + 1;
    $m = substr($a['date_absence'], 0, 7);
    if (isset($par_mois[$m])) $par_mois[$m] += (float)$a['duree_heures'];
    if ($m === date('Y-m')) $ce_mois++;
    $k = $a['type_personne'] . ':' . $a['personne_id'];
    $par_personne[$k] ??= ['nom' => $a['nom'] . ' ' . $a['prenom'], 'type' => $a['type_personne'], 'n' => 0, 'h' => 0];
    $par_personne[$k]['n']++; $par_personne[$k]['h'] += (float)$a['duree_heures'];
}
uasort($par_personne, fn($x, $y) => $y['h'] <=> $x['h']);
$top = array_slice($par_personne, 0, 5);
$taux_justif = $nb_abs ? round($par_statut['Justifiée'] * 100 / $nb_abs) : 0;
$en_attente = $pdo->query("SELECT COUNT(*) FROM justificatifs WHERE statut = 'En attente'")->fetchColumn();
$max_mois = max(1, max($par_mois));
$mois_fr = ['01'=>'Janv','02'=>'Févr','03'=>'Mars','04'=>'Avr','05'=>'Mai','06'=>'Juin','07'=>'Juil','08'=>'Août','09'=>'Sept','10'=>'Oct','11'=>'Nov','12'=>'Déc'];
$titre = 'Tableau de bord';
require 'includes/header.php'; ?>
<h1>Tableau de bord</h1>
<div class="kpis">
  <div class="kpi"><span><?= $nb_etu ?></span>Étudiants</div>
  <div class="kpi"><span><?= $nb_emp ?></span>Employés</div>
  <div class="kpi"><span><?= $nb_abs ?></span>Absences (<?= $heures ?> h)</div>
  <div class="kpi"><span><?= $ce_mois ?></span>Absences ce mois</div>
  <div class="kpi"><span><?= $taux_justif ?> %</span>Taux de justification</div>
  <div class="kpi alerte-kpi"><span><?= $en_attente ?></span><a href="justificatifs.php?statut=En+attente">Justificatifs à traiter</a></div>
</div>
<div class="grille">
  <section class="carte">
    <h2>Heures d'absence par mois</h2>
    <div class="barres">
      <?php foreach ($par_mois as $m => $h): ?>
        <div class="barre"><div class="valeur" style="height: <?= round($h * 100 / $max_mois) ?>%"><b><?= $h ?></b></div><small><?= $mois_fr[substr($m, 5)] ?></small></div>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="carte">
    <h2>Répartition par statut</h2>
    <?php foreach ($par_statut as $s => $n): $p = $nb_abs ? round($n * 100 / $nb_abs) : 0; ?>
      <div class="ligne-stat"><span><?= $s ?></span><div class="jauge"><div class="<?= e(strtolower(str_replace(['é', ' '], ['e', '-'], $s))) ?>" style="width: <?= $p ?>%"></div></div><b><?= $n ?></b></div>
    <?php endforeach; ?>
  </section>
  <section class="carte">
    <h2>Top 5 des personnes les plus absentes</h2>
    <table class="tableau compact"><thead><tr><th>Personne</th><th>Type</th><th>Absences</th><th>Heures</th></tr></thead><tbody>
    <?php foreach ($top as $t): ?><tr><td><?= e($t['nom']) ?></td><td><?= $t['type'] === 'etudiant' ? 'Étudiant' : 'Employé' ?></td><td><?= $t['n'] ?></td><td><?= $t['h'] ?> h</td></tr><?php endforeach; ?>
    <?php if (!$top): ?><tr><td colspan="4" class="vide">Aucune absence.</td></tr><?php endif; ?>
    </tbody></table>
  </section>
  <section class="carte">
    <h2>Dernières absences</h2>
    <table class="tableau compact"><thead><tr><th>Date</th><th>Personne</th><th>Statut</th></tr></thead><tbody>
    <?php usort($absences, fn($x, $y) => strcmp($y['date_absence'], $x['date_absence'])); foreach (array_slice($absences, 0, 5) as $a): ?>
      <tr><td><?= e(date('d/m/Y', strtotime($a['date_absence']))) ?></td><td><?= e($a['nom'] . ' ' . $a['prenom']) ?></td><td><span class="statut <?= e(strtolower(str_replace(['é', ' '], ['e', '-'], $a['statut']))) ?>"><?= e($a['statut']) ?></span></td></tr>
    <?php endforeach; ?>
    </tbody></table>
    <p><a href="absences.php">Voir toutes les absences →</a></p>
  </section>
</div>
<?php require 'includes/footer.php';
