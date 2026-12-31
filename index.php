<?php
// T08 – Tableau de bord SIJILI (espace Directeur et espace Parent)
require_once 'includes/fonctions.php';
exiger_connexion();
require_once 'includes/ui.php';
$pdo = db();

// ---------- Données communes, limitées au périmètre du rôle ----------
[$cond, $params] = portee_absences();
$st = $pdo->prepare(sql_absences() . " WHERE $cond ORDER BY a.date_absence DESC, a.id DESC");
$st->execute($params);
$absences = $st->fetchAll();
$nb_abs = count($absences);
$par_statut = array_fill_keys(STATUTS_ABSENCE, 0);
foreach ($absences as $a) $par_statut[$a['statut']] = ($par_statut[$a['statut']] ?? 0) + 1;
$taux = $nb_abs ? round($par_statut['Justifiée'] * 100 / $nb_abs) : 0;
$aujourdhui = count(array_filter($absences, fn($a) => $a['date_absence'] === date('Y-m-d')));
$ce_mois = count(array_filter($absences, fn($a) => substr($a['date_absence'], 0, 7) === date('Y-m')));

$st = $pdo->prepare("SELECT j.*, x.nom, x.prenom, x.date_absence FROM justificatifs j JOIN (" . sql_absences() . " WHERE $cond) x ON x.id = j.absence_id ORDER BY j.date_depot DESC");
$st->execute($params);
$justifs = $st->fetchAll();
$en_attente = count(array_filter($justifs, fn($j) => $j['statut'] === 'En attente'));

// Activité récente : absences enregistrées + justificatifs déposés, du plus récent au plus ancien
$activite = [];
foreach (array_slice($absences, 0, 6) as $a) $activite[] = ['t' => $a['cree_le'] ?: $a['date_absence'], 'type' => 'absence', 'qui' => $a['nom'] . ' ' . $a['prenom'], 'quoi' => 'Absence enregistrée', 'detail' => $a['rattachement'] . ' · ' . date('d/m/Y', strtotime($a['date_absence'])), 'statut' => $a['statut']];
foreach (array_slice($justifs, 0, 6) as $j) $activite[] = ['t' => $j['date_depot'], 'type' => 'justif', 'qui' => $j['nom'] . ' ' . $j['prenom'], 'quoi' => 'Justificatif ' . ($j['statut'] === 'En attente' ? 'déposé' : strtolower($j['statut'])), 'detail' => $j['commentaire'] ?: 'Pièce justificative', 'statut' => $j['statut']];
usort($activite, fn($x, $y) => strcmp($y['t'], $x['t']));
$activite = array_slice($activite, 0, 4);

// Histogramme : 5 derniers mois, justifiées / non justifiées
$mois = [];
for ($i = 4; $i >= 0; $i--) $mois[date('Y-m', strtotime("first day of -$i month"))] = ['j' => 0, 'n' => 0];
foreach ($absences as $a) {
    $m = substr($a['date_absence'], 0, 7);
    if (!isset($mois[$m])) continue;
    $a['statut'] === 'Justifiée' ? $mois[$m]['j']++ : $mois[$m]['n']++;
}
$etiquettes = array_map(fn($m) => MOIS_FR[substr($m, 5)], array_keys($mois));

$VERT = '#0b6b3a'; $ROUGE = '#d62828'; $GRIS = '#c9ced6'; $BLEU = '#2563eb'; $ORANGE = '#f28c18'; $VERT2 = '#4caf50';
$titre = 'Tableau de bord';
require 'includes/header.php';

if (est_parent()):
    // =================== ESPACE PARENTS ===================
    $nb_enfants = count(enfants_ids());
    $non_justif = $nb_abs - $par_statut['Justifiée'];
    echo banniere('Bienvenue sur votre espace parents', 'Suivez facilement les absences de vos enfants'); ?>
    <div class="kpis kpis-3">
      <?= carte_kpi('enfants', 'vert', 'Mes enfants', $nb_enfants) ?>
      <?= carte_kpi('calendrier', 'rouge', 'Total des absences', $nb_abs, $ce_mois . ' ce mois-ci') ?>
      <?= carte_kpi('check', 'vert', 'Justificatifs déposés', count($justifs), $en_attente ? $en_attente . ' en attente de validation' : '') ?>
    </div>
    <div class="grille-2">
      <section class="carte" id="statistiques"><h2><?= icone('stats') ?> Répartition des absences</h2>
        <div class="donut-bloc"><?= donut([['Absences justifiées', $par_statut['Justifiée'], $VERT], ['Absences non justifiées', $non_justif, $ROUGE]], [(string)$nb_abs, 'Total'], 200) ?>
          <?= legende([['Absences justifiées', $par_statut['Justifiée'], $VERT], ['Absences non justifiées', $non_justif, $ROUGE]]) ?></div>
      </section>
      <section class="carte"><div class="carte-titre"><h2><?= icone('historique') ?> Dernières activités</h2><a class="btn" href="absences.php">Voir tout →</a></div>
        <ul class="chrono">
        <?php foreach ($activite as $x): $ok = $x['type'] === 'justif' || $x['statut'] === 'Justifiée'; ?>
          <li class="<?= $ok ? 'ok' : 'ko' ?>"><span class="chrono-ico"><?= icone($ok ? 'fichier' : 'alerte') ?></span>
            <div><b><?= e(date('d/m/Y', strtotime($x['t']))) ?> – <?= e($x['type'] === 'absence' ? 'Absence de votre enfant : ' . $x['qui'] : $x['quoi'] . ' (' . $x['qui'] . ')') ?></b>
            <small><?= e($x['type'] === 'absence' ? 'Statut : ' . $x['statut'] : $x['detail']) ?></small></div></li>
        <?php endforeach; if (!$activite): ?><li class="vide">Aucune activité pour le moment.</li><?php endif; ?>
        </ul>
      </section>
    </div>
<?php else:
    // =================== ESPACE DIRECTEUR ===================
    $nb_users = (int)$pdo->query('SELECT COUNT(*) FROM utilisateurs')->fetchColumn();
    $nb_etu = (int)$pdo->query('SELECT COUNT(*) FROM etudiants')->fetchColumn();
    $nb_emp = (int)$pdo->query('SELECT COUNT(*) FROM employes')->fetchColumn();
    $filieres = $pdo->query('SELECT filiere, COUNT(*) AS n FROM etudiants GROUP BY filiere ORDER BY n DESC')->fetchAll();
    $couleurs = [$BLEU, $ORANGE, $VERT2, $ROUGE, '#8e44ad', '#16a085'];
    $parts_fil = [];
    foreach ($filieres as $i => $f) $parts_fil[] = [$f['filiere'], (int)$f['n'], $couleurs[$i % count($couleurs)]];
    echo banniere('Bienvenue sur votre espace Directeur', 'Gérez efficacement la gestion des absences au sein de votre établissement'); ?>
    <div class="kpis">
      <?= carte_kpi('utilisateurs', 'vert', 'Total des personnes', $nb_etu + $nb_emp, $nb_etu . ' étudiants · ' . $nb_emp . ' employés · ' . $nb_users . ' comptes') ?>
      <?= carte_kpi('calendrier', 'rouge', "Absences aujourd'hui", $aujourdhui, $ce_mois . ' ce mois-ci · ' . $nb_abs . ' au total') ?>
      <?= carte_kpi('check', 'vert', 'Absences justifiées', $taux . '%') ?>
      <?= carte_kpi('fichier', 'bleu', 'Justificatifs en attente', $en_attente) ?>
    </div>
    <div class="grille-2 large-gauche">
      <section class="carte" id="statistiques"><h2><?= icone('stats') ?> Statistiques générales <span class="muted petit">(5 derniers mois)</span></h2>
        <div class="stats-bloc">
          <div class="stats-histo">
            <ul class="legende ligne"><li><span class="puce" style="background:<?= $VERT ?>"></span>Absences justifiées</li><li><span class="puce" style="background:<?= $ROUGE ?>"></span>Absences non justifiées</li></ul>
            <?= histogramme($etiquettes, ['Justifiées' => [$VERT, array_column($mois, 'j')], 'Non justifiées' => [$ROUGE, array_column($mois, 'n')]]) ?>
          </div>
          <div class="stats-donut"><?= donut([['Justifiées', $par_statut['Justifiée'], $VERT], ['Non justifiées', $nb_abs - $par_statut['Justifiée'], $ROUGE]], [$taux . '%', 'Justifiées'], 170) ?>
            <ul class="legende ligne"><li><span class="puce" style="background:<?= $VERT ?>"></span>Justifiées</li><li><span class="puce" style="background:<?= $ROUGE ?>"></span>Non justifiées</li></ul></div>
        </div>
      </section>
      <section class="carte"><h2><?= icone('etudiant') ?> Répartition par filière</h2>
        <div class="donut-bloc"><?= donut($parts_fil, [(string)$nb_etu, 'Étudiants'], 190) ?><?= legende($parts_fil) ?></div>
      </section>
    </div>
    <div class="grille-2 large-gauche">
      <section class="carte"><div class="carte-titre"><h2><?= icone('historique') ?> Activité récente</h2><a class="btn gris" href="absences.php">Voir tout →</a></div>
        <table class="tableau compact"><thead><tr><th>Date</th><th>Personne</th><th>Action</th><th>Détails</th></tr></thead><tbody>
        <?php foreach ($activite as $x): ?>
          <tr><td><?= e(date('d/m/Y H:i', strtotime($x['t']))) ?></td><td><?= e($x['qui']) ?></td><td><?= e($x['quoi']) ?></td><td><?= e($x['detail']) ?></td></tr>
        <?php endforeach; if (!$activite): ?><tr><td colspan="4" class="vide">Aucune activité.</td></tr><?php endif; ?>
        </tbody></table>
      </section>
      <section class="carte"><h2><?= icone('eclair') ?> Actions rapides</h2>
        <div class="actions-rapides">
          <?= action_rapide('utilisateurs.php', 'utilisateurs', 'Gérer les utilisateurs', 'vert') ?>
          <?= action_rapide('etudiants.php', 'etudiant', 'Consulter les étudiants', 'rouge') ?>
          <?= action_rapide('absences.php', 'calendrier', 'Voir les absences', 'vert') ?>
          <?= action_rapide('rapports.php', 'stats', 'Voir les statistiques', 'bleu') ?>
        </div>
      </section>
    </div>
    <?php // Top 5 des personnes les plus absentes (en heures)
      $par_personne = [];
      foreach ($absences as $a) {
          $k = $a['type_personne'] . ':' . $a['personne_id'];
          $par_personne[$k] ??= ['nom' => $a['nom'] . ' ' . $a['prenom'], 'type' => $a['type_personne'], 'ratt' => $a['rattachement'], 'n' => 0, 'h' => 0];
          $par_personne[$k]['n']++; $par_personne[$k]['h'] += (float)$a['duree_heures'];
      }
      uasort($par_personne, fn($x, $y) => $y['h'] <=> $x['h']); ?>
    <section class="carte"><h2><?= icone('alerte') ?> Top 5 des personnes les plus absentes</h2>
      <table class="tableau compact"><thead><tr><th>Personne</th><th>Type</th><th>Filière / service</th><th>Absences</th><th>Heures</th></tr></thead><tbody>
      <?php foreach (array_slice($par_personne, 0, 5) as $t): ?>
        <tr><td><?= e($t['nom']) ?></td><td><?= $t['type'] === 'etudiant' ? 'Étudiant' : 'Employé' ?></td><td><?= e($t['ratt']) ?></td><td><?= $t['n'] ?></td><td><?= $t['h'] ?> h</td></tr>
      <?php endforeach; if (!$par_personne): ?><tr><td colspan="5" class="vide">Aucune absence.</td></tr><?php endif; ?>
      </tbody></table>
    </section>
<?php endif;
require 'includes/footer.php';
