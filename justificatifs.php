<?php
// T07 – Gestion des justificatifs d'absence (dépôt, validation, refus, téléchargement)
require_once 'includes/fonctions.php';
exiger_connexion();

$action = $_GET['action'] ?? 'liste';
$id = (int)($_GET['id'] ?? 0);
$erreurs = [];
$extensions = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];

$peut_valider = est_admin();
/** Charge un justificatif avec son absence, seulement s'il est dans le périmètre de l'utilisateur. */
function justificatif_visible(int $id): ?array {
    $st = db()->prepare('SELECT j.*, a.type_personne, a.personne_id FROM justificatifs j JOIN absences a ON a.id = j.absence_id WHERE j.id = ?');
    $st->execute([$id]);
    $j = $st->fetch();
    return $j && absence_visible($j) ? $j : null;
}
if (in_array($action, ['accepter', 'refuser', 'supprimer', 'telecharger']) && !justificatif_visible($id)) {
    flash('erreur', 'Justificatif introuvable.'); rediriger('justificatifs.php');
}

// Valider / refuser : met aussi à jour le statut de l'absence
if (in_array($action, ['accepter', 'refuser']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    exiger_role('admin');
    verifier_csrf();
    $st = db()->prepare('SELECT absence_id FROM justificatifs WHERE id = ?'); $st->execute([$id]);
    if ($absence = $st->fetchColumn()) {
        $statut = $action === 'accepter' ? 'Accepté' : 'Refusé';
        db()->prepare('UPDATE justificatifs SET statut = ? WHERE id = ?')->execute([$statut, $id]);
        db()->prepare('UPDATE absences SET statut = ? WHERE id = ?')->execute([$action === 'accepter' ? 'Justifiée' : 'Non justifiée', $absence]);
        flash('succes', "Justificatif $statut. Le statut de l'absence a été mis à jour.");
    }
    rediriger('justificatifs.php');
}

if ($action === 'supprimer' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    exiger_role('admin');
    verifier_csrf();
    $st = db()->prepare('SELECT * FROM justificatifs WHERE id = ?'); $st->execute([$id]);
    if ($j = $st->fetch()) {
        $f = UPLOAD_DIR . basename($j['fichier']);
        if (is_file($f)) unlink($f);
        db()->prepare('DELETE FROM justificatifs WHERE id = ?')->execute([$id]);
        flash('succes', 'Justificatif supprimé.');
    }
    rediriger('justificatifs.php');
}

if ($action === 'telecharger') {
    $st = db()->prepare('SELECT fichier FROM justificatifs WHERE id = ?'); $st->execute([$id]);
    $f = UPLOAD_DIR . basename((string)$st->fetchColumn());
    if (!is_file($f)) { flash('erreur', 'Fichier introuvable (exemple de démonstration).'); rediriger('justificatifs.php'); }
    $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
    header('Content-Type: ' . ($extensions[$ext] ?? 'application/octet-stream'));
    header('Content-Disposition: inline; filename="' . basename($f) . '"');
    readfile($f); exit;
}

if ($action === 'deposer') {
    $absence_id = (int)($_GET['absence'] ?? $_POST['absence'] ?? 0);
    $st = db()->prepare(sql_absences() . ' WHERE a.id = ?'); $st->execute([$absence_id]);
    $absence = $st->fetch() ?: rediriger('absences.php');
    if (!absence_visible($absence)) { flash('erreur', 'Absence introuvable.'); rediriger('absences.php'); }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifier_csrf();
        $commentaire = valider_texte($_POST['commentaire'] ?? '', 'Commentaire', 255, $erreurs, false);
        $fichier = $_FILES['fichier'] ?? null;
        if (!$fichier || $fichier['error'] !== UPLOAD_ERR_OK) $erreurs[] = 'Veuillez choisir un fichier.';
        else {
            $ext = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
            if (!isset($extensions[$ext]) || $extensions[$ext] !== $mime) $erreurs[] = 'Formats acceptés : PDF, JPG, PNG.';
            if ($fichier['size'] > UPLOAD_MAX) $erreurs[] = 'Le fichier dépasse 2 Mo.';
        }
        if (!$erreurs) {
            if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0775, true);
            $nom = 'justif_' . $absence_id . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            if (move_uploaded_file($fichier['tmp_name'], UPLOAD_DIR . $nom)) {
                db()->prepare('INSERT INTO justificatifs (absence_id, fichier, commentaire) VALUES (?,?,?)')->execute([$absence_id, $nom, $commentaire]);
                db()->prepare("UPDATE absences SET statut = 'En attente' WHERE id = ?")->execute([$absence_id]);
                flash('succes', 'Justificatif déposé. Absence en attente de validation.');
                rediriger('justificatifs.php');
            }
            $erreurs[] = 'Erreur lors de l\'enregistrement du fichier.';
        }
    }
    $titre = 'Déposer un justificatif';
    require 'includes/header.php'; ?>
    <h1>Déposer un justificatif</h1>
    <p class="carte">Absence de <strong><?= e($absence['nom'] . ' ' . $absence['prenom']) ?></strong> le <?= e(date('d/m/Y', strtotime($absence['date_absence']))) ?> (<?= (float)$absence['duree_heures'] ?> h) – statut actuel : <?= e($absence['statut']) ?></p>
    <?php if ($erreurs): ?><div class="alerte erreur"><ul><?php foreach ($erreurs as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="carte formulaire">
      <?= csrf_champ() ?><input type="hidden" name="absence" value="<?= $absence_id ?>">
      <label>Fichier (PDF, JPG, PNG – 2 Mo max) *<input type="file" name="fichier" accept=".pdf,.jpg,.jpeg,.png" required></label>
      <label>Commentaire<input name="commentaire" maxlength="255" placeholder="Ex. : certificat médical"></label>
      <div class="actions"><button class="btn">Déposer</button> <a class="btn gris" href="absences.php">Annuler</a></div>
    </form>
    <?php require 'includes/footer.php'; exit;
}

// ---------- Liste ----------
$filtre = in_array($_GET['statut'] ?? '', STATUTS_JUSTIF) ? $_GET['statut'] : '';
[$cond, $params] = portee_absences();
$sql = "SELECT j.*, x.nom, x.prenom, x.date_absence, x.type_personne FROM justificatifs j JOIN (" . sql_absences() . " WHERE $cond) x ON x.id = j.absence_id"
     . ($filtre ? ' WHERE j.statut = ?' : '') . ' ORDER BY j.date_depot DESC';
if ($filtre) $params[] = $filtre;
$st = db()->prepare($sql); $st->execute($params);
$lignes = $st->fetchAll();
$titre = 'Justificatifs';
require 'includes/header.php'; ?>
<div class="entete"><h1>Justificatifs <span class="badge"><?= count($lignes) ?></span></h1>
  <a class="btn gris" href="absences.php?statut=Non+justifi%C3%A9e"><?= est_parent() ? 'Déposer un justificatif →' : 'Absences non justifiées →' ?></a></div>
<form class="recherche"><select name="statut" onchange="this.form.submit()"><option value="">Tous les statuts</option><?php foreach (STATUTS_JUSTIF as $s): ?><option <?= $filtre === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></form>
<table class="tableau">
  <thead><tr><th>Déposé le</th><th>Personne</th><th>Absence du</th><th>Fichier</th><th>Commentaire</th><th>Statut</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($lignes as $l): ?>
    <tr>
      <td><?= e(date('d/m/Y', strtotime($l['date_depot']))) ?></td>
      <td><?= e($l['nom'] . ' ' . $l['prenom']) ?> <span class="muted petit">(<?= $l['type_personne'] === 'etudiant' ? 'étudiant' : 'employé' ?>)</span></td>
      <td><?= e(date('d/m/Y', strtotime($l['date_absence']))) ?></td>
      <td><a href="justificatifs.php?action=telecharger&id=<?= $l['id'] ?>" target="_blank">📎 Voir</a></td>
      <td><?= e($l['commentaire']) ?></td>
      <td><span class="statut <?= e(classe_statut($l['statut'])) ?>"><?= e($l['statut']) ?></span></td>
      <td><div class="actions-ligne">
        <?php if ($l['statut'] === 'En attente' && $peut_valider): ?>
          <form method="post" action="justificatifs.php?action=accepter&id=<?= $l['id'] ?>"><?= csrf_champ() ?><button class="lien succes">Accepter</button></form>
          <form method="post" action="justificatifs.php?action=refuser&id=<?= $l['id'] ?>"><?= csrf_champ() ?><button class="lien danger">Refuser</button></form>
        <?php endif; ?>
        <?php if (est_admin()): ?><form method="post" action="justificatifs.php?action=supprimer&id=<?= $l['id'] ?>" onsubmit="return confirm('Supprimer ce justificatif ?')"><?= csrf_champ() ?><button class="lien danger">Supprimer</button></form><?php endif; ?>
      </div></td>
    </tr>
  <?php endforeach; if (!$lignes): ?><tr><td colspan="7" class="vide">Aucun justificatif.</td></tr><?php endif; ?>
  </tbody>
</table>
<?php require 'includes/footer.php';
