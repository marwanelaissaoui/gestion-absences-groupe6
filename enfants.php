<?php
// Espace parents : liste des enfants suivis et leurs absences
require_once 'includes/fonctions.php';
exiger_role('parent');
$ids = enfants_ids() ?: [0];
$st = db()->prepare("SELECT e.*,
        (SELECT COUNT(*) FROM absences a WHERE a.type_personne = 'etudiant' AND a.personne_id = e.id) AS nb_abs,
        (SELECT COUNT(*) FROM absences a WHERE a.type_personne = 'etudiant' AND a.personne_id = e.id AND a.statut = 'Justifiée') AS nb_justif,
        (SELECT COALESCE(SUM(a.duree_heures), 0) FROM absences a WHERE a.type_personne = 'etudiant' AND a.personne_id = e.id) AS heures
      FROM etudiants e WHERE e.id IN (" . implode(',', array_fill(0, count($ids), '?')) . ") ORDER BY e.prenom");
$st->execute($ids);
$enfants = $st->fetchAll();
$titre = 'Mes enfants';
require 'includes/header.php'; ?>
<div class="entete"><h1>Mes enfants <span class="badge"><?= count($enfants) ?></span></h1></div>
<div class="cartes-enfants">
<?php foreach ($enfants as $en): $nj = $en['nb_abs'] - $en['nb_justif']; ?>
  <section class="carte carte-enfant">
    <div class="enfant-tete"><span class="avatar grand"><?= e(mb_strtoupper(mb_substr($en['prenom'], 0, 1))) ?></span>
      <div><h2><?= e($en['prenom'] . ' ' . $en['nom']) ?></h2><p class="muted"><?= e($en['filiere'] . ($en['groupe'] ? ' – ' . $en['groupe'] : '')) ?> · CNE <?= e($en['cne']) ?></p></div></div>
    <div class="enfant-chiffres">
      <div><b><?= (int)$en['nb_abs'] ?></b><span>absences</span></div>
      <div><b><?= (float)$en['heures'] ?> h</b><span>au total</span></div>
      <div class="<?= $nj ? 'ko' : 'ok' ?>"><b><?= $nj ?></b><span>non justifiée(s)</span></div>
    </div>
    <a class="btn" href="absences.php?personne=<?= $en['id'] ?>">Voir ses absences →</a>
  </section>
<?php endforeach; if (!$enfants): ?>
  <p class="carte vide">Aucun enfant n'est encore rattaché à votre compte. Contactez la direction de l'établissement.</p>
<?php endif; ?>
</div>
<?php require 'includes/footer.php';
