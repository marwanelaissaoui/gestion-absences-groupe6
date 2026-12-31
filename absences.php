<?php
// T06 – Gestion des absences (enregistrer, modifier, supprimer, consulter, filtrer)
require_once 'includes/fonctions.php';
require_once 'includes/filtres_absences.php';
exiger_connexion();

$action = $_GET['action'] ?? 'liste';
$id = (int)($_GET['id'] ?? 0);
$erreurs = [];
$v = ['personne' => '', 'date_absence' => date('Y-m-d'), 'duree_heures' => '2', 'motif' => '', 'statut' => 'Non justifiée'];

$peut_saisir = est_admin();
if ($action !== 'liste') {
    exiger_role('admin');
    if ($id) {   // l'absence doit faire partie du périmètre de l'utilisateur
        $st = db()->prepare('SELECT * FROM absences WHERE id = ?'); $st->execute([$id]);
        $abs = $st->fetch();
        if (!$abs || !absence_visible($abs)) { flash('erreur', 'Absence introuvable.'); rediriger('absences.php'); }
    }
}

if ($action === 'supprimer' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    db()->prepare('DELETE FROM justificatifs WHERE absence_id = ?')->execute([$id]);
    db()->prepare('DELETE FROM absences WHERE id = ?')->execute([$id]);
    flash('succes', 'Absence supprimée.');
    rediriger('absences.php');
}

if (in_array($action, ['ajouter', 'modifier'])) {
    if ($action === 'modifier' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        $st = db()->prepare('SELECT * FROM absences WHERE id = ?'); $st->execute([$id]);
        $a = $st->fetch() ?: rediriger('absences.php');
        $v = ['personne' => $a['type_personne'] . ':' . $a['personne_id']] + $a;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifier_csrf();
        $v['personne'] = $_POST['personne'] ?? '';
        [$type, $pid] = array_pad(explode(':', $v['personne']), 2, 0);
        $pid = (int)$pid;
        if (!in_array($type, ['etudiant', 'employe']) || $pid <= 0) $erreurs[] = 'Choisissez un étudiant ou un employé.';
        elseif ($type === 'employe' && !est_admin()) $erreurs[] = 'Seul le Directeur peut saisir les absences des employés.';
        else {
            $st = db()->prepare('SELECT COUNT(*) FROM ' . ($type === 'etudiant' ? 'etudiants' : 'employes') . ' WHERE id = ?');
            $st->execute([$pid]);
            if (!$st->fetchColumn()) $erreurs[] = 'La personne choisie n\'existe pas.';
        }
        $v['date_absence'] = valider_date($_POST['date_absence'] ?? '', 'Date', $erreurs);
        $v['duree_heures'] = str_replace(',', '.', trim($_POST['duree_heures'] ?? ''));
        if (!is_numeric($v['duree_heures']) || $v['duree_heures'] <= 0 || $v['duree_heures'] > 12) $erreurs[] = 'La durée doit être comprise entre 0,5 et 12 heures.';
        $v['motif'] = valider_texte($_POST['motif'] ?? '', 'Motif', 255, $erreurs, false);
        $v['statut'] = in_array($_POST['statut'] ?? '', STATUTS_ABSENCE) ? $_POST['statut'] : 'Non justifiée';
        // Doublon : même personne, même date
        if (!$erreurs) {
            $st = db()->prepare('SELECT COUNT(*) FROM absences WHERE type_personne = ? AND personne_id = ? AND date_absence = ? AND id <> ?');
            $st->execute([$type, $pid, $v['date_absence'], $id]);
            if ($st->fetchColumn()) $erreurs[] = 'Une absence existe déjà pour cette personne à cette date.';
        }
        if (!$erreurs) {
            $data = [$type, $pid, $v['date_absence'], (float)$v['duree_heures'], $v['motif'], $v['statut']];
            if ($action === 'ajouter') {
                db()->prepare('INSERT INTO absences (type_personne, personne_id, date_absence, duree_heures, motif, statut) VALUES (?,?,?,?,?,?)')->execute($data);
                flash('succes', 'Absence enregistrée.');
            } else {
                db()->prepare('UPDATE absences SET type_personne=?, personne_id=?, date_absence=?, duree_heures=?, motif=?, statut=? WHERE id=?')->execute([...$data, $id]);
                flash('succes', 'Absence modifiée.');
            }
            rediriger('absences.php');
        }
    }
    $etudiants = db()->query('SELECT id, cne, nom, prenom FROM etudiants ORDER BY nom')->fetchAll();
    $employes  = est_admin() ? db()->query('SELECT id, matricule, nom, prenom FROM employes ORDER BY nom')->fetchAll() : [];
    if ($action === 'ajouter' && $_SERVER['REQUEST_METHOD'] !== 'POST' && preg_match('/^(etudiant|employe):\d+$/', $_GET['personne'] ?? '')) $v['personne'] = $_GET['personne'];
    $titre = $action === 'ajouter' ? 'Enregistrer une absence' : 'Modifier une absence';
    require 'includes/header.php'; ?>
    <h1><?= e($titre) ?></h1>
    <?php if ($erreurs): ?><div class="alerte erreur"><ul><?php foreach ($erreurs as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" class="carte formulaire">
      <?= csrf_champ() ?>
      <label>Personne *
        <select name="personne" required>
          <option value="">— Choisir —</option>
          <optgroup label="Étudiants"><?php foreach ($etudiants as $p): $k = "etudiant:{$p['id']}"; ?>
            <option value="<?= $k ?>" <?= $v['personne'] === $k ? 'selected' : '' ?>><?= e("{$p['nom']} {$p['prenom']} ({$p['cne']})") ?></option><?php endforeach; ?></optgroup>
          <?php if ($employes): ?><optgroup label="Employés"><?php foreach ($employes as $p): $k = "employe:{$p['id']}"; ?>
            <option value="<?= $k ?>" <?= $v['personne'] === $k ? 'selected' : '' ?>><?= e("{$p['nom']} {$p['prenom']} ({$p['matricule']})") ?></option><?php endforeach; ?></optgroup><?php endif; ?>
        </select></label>
      <label>Date *<input type="date" name="date_absence" value="<?= e($v['date_absence']) ?>" max="<?= date('Y-m-d') ?>" required></label>
      <label>Durée (heures) *<input type="number" step="0.5" min="0.5" max="12" name="duree_heures" value="<?= e($v['duree_heures']) ?>" required></label>
      <label>Motif<input name="motif" value="<?= e($v['motif']) ?>" maxlength="255"></label>
      <label>Statut<select name="statut"><?php foreach (STATUTS_ABSENCE as $s): ?><option <?= $v['statut'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></label>
      <div class="actions"><button class="btn">Enregistrer</button> <a class="btn gris" href="absences.php">Annuler</a></div>
    </form>
    <?php require 'includes/footer.php'; exit;
}

// ---------- Liste filtrée ----------
$lignes = filtres_absences($_GET);
$qs = http_build_query(array_intersect_key($_GET, array_flip(['type', 'personne', 'statut', 'du', 'au', 'q'])));
$total_h = array_sum(array_column($lignes, 'duree_heures'));
$titre = est_parent() ? 'Absences de mes enfants' : 'Absences';
require 'includes/header.php'; ?>
<div class="entete">
  <h1><?= e($titre) ?> <span class="badge"><?= count($lignes) ?></span></h1>
  <div>
    <a class="btn gris" href="export.php?format=excel&<?= $qs ?>">⬇ Excel</a>
    <a class="btn gris" href="export.php?format=pdf&<?= $qs ?>" target="_blank">⬇ PDF</a>
    <?php if ($peut_saisir): ?><a class="btn" href="absences.php?action=ajouter">+ Enregistrer une absence</a><?php endif; ?>
  </div>
</div>
<form class="recherche filtres">
  <input name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Nom ou prénom…">
  <?php if (est_admin()): ?><select name="type"><option value="">Tous</option><option value="etudiant" <?= ($_GET['type'] ?? '') === 'etudiant' ? 'selected' : '' ?>>Étudiants</option><option value="employe" <?= ($_GET['type'] ?? '') === 'employe' ? 'selected' : '' ?>>Employés</option></select><?php endif; ?>
  <select name="statut"><option value="">Tous les statuts</option><?php foreach (STATUTS_ABSENCE as $s): ?><option <?= ($_GET['statut'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
  <label class="inline">Du <input type="date" name="du" value="<?= e($_GET['du'] ?? '') ?>"></label>
  <label class="inline">Au <input type="date" name="au" value="<?= e($_GET['au'] ?? '') ?>"></label>
  <?php if (!empty($_GET['personne'])): ?><input type="hidden" name="personne" value="<?= (int)$_GET['personne'] ?>"><?php endif; ?>
  <button class="btn gris">Filtrer</button> <a href="absences.php">Réinitialiser</a>
</form>
<table class="tableau">
  <thead><tr><th>Date</th><th>Personne</th><th>Type</th><th>Filière / service</th><th>Durée</th><th>Motif</th><th>Statut</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($lignes as $l): ?>
    <tr>
      <td><?= e(date('d/m/Y', strtotime($l['date_absence']))) ?></td>
      <td><?= e($l['nom'] . ' ' . $l['prenom']) ?></td>
      <td><?= $l['type_personne'] === 'etudiant' ? 'Étudiant' : 'Employé' ?></td>
      <td><?= e($l['rattachement']) ?></td>
      <td><?= (float)$l['duree_heures'] ?> h</td>
      <td><?= e($l['motif']) ?></td>
      <td><span class="statut <?= e(classe_statut($l['statut'])) ?>"><?= e($l['statut']) ?></span></td>
      <td><div class="actions-ligne">
        <?php if ($l['statut'] !== 'Justifiée'): ?><a href="justificatifs.php?action=deposer&absence=<?= $l['id'] ?>">Justificatif</a><?php endif; ?>
        <?php if ($peut_saisir): ?><a href="absences.php?action=modifier&id=<?= $l['id'] ?>">Modifier</a>
        <form method="post" action="absences.php?action=supprimer&id=<?= $l['id'] ?>" onsubmit="return confirm('Supprimer cette absence ?')"><?= csrf_champ() ?><button class="lien danger">Supprimer</button></form><?php endif; ?>
      </div></td>
    </tr>
  <?php endforeach; if (!$lignes): ?><tr><td colspan="8" class="vide">Aucune absence.</td></tr><?php endif; ?>
  </tbody>
  <tfoot><tr><td colspan="4">Total</td><td><?= $total_h ?> h</td><td colspan="3"></td></tr></tfoot>
</table>
<?php require 'includes/footer.php';
