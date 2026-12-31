<?php
/**
 * CRUD commun aux étudiants et aux employés (T04 et T05).
 * La page appelante définit $cfg : table, titres et champs.
 */
require_once __DIR__ . '/fonctions.php';
exiger_role(...$cfg['roles']);
$peut_modifier = est_admin();

$table  = $cfg['table'];
$champs = $cfg['champs'];               // ['cne' => ['CNE', 20, true], ...] : libellé, longueur max, obligatoire
$cle    = array_key_first($champs);     // identifiant unique (CNE / matricule)
$action = $_GET['action'] ?? 'liste';
$id     = (int)($_GET['id'] ?? 0);
$erreurs = [];
$valeurs = array_fill_keys(array_keys($champs), '');
$valeurs['email'] = '';

if ($action !== 'liste' && !$peut_modifier) exiger_role('admin');

// ---------- Suppression ----------
if ($action === 'supprimer' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $pdo = db();
    $pdo->beginTransaction();
    $pdo->prepare("DELETE FROM justificatifs WHERE absence_id IN (SELECT id FROM absences WHERE type_personne = ? AND personne_id = ?)")->execute([$cfg['type'], $id]);
    $pdo->prepare("DELETE FROM absences WHERE type_personne = ? AND personne_id = ?")->execute([$cfg['type'], $id]);
    $pdo->prepare("DELETE FROM $table WHERE id = ?")->execute([$id]);
    $pdo->commit();
    flash('succes', $cfg['singulier'] . ' supprimé(e) avec ses absences.');
    rediriger($cfg['page']);
}

// ---------- Ajout / modification ----------
if (in_array($action, ['ajouter', 'modifier'])) {
    if ($action === 'modifier' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        $st = db()->prepare("SELECT * FROM $table WHERE id = ?");
        $st->execute([$id]);
        $valeurs = $st->fetch() ?: rediriger($cfg['page']);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifier_csrf();
        foreach ($champs as $c => [$lib, $max, $oblig]) $valeurs[$c] = valider_texte($_POST[$c] ?? '', $lib, $max, $erreurs, $oblig);
        $valeurs['email'] = valider_email($_POST['email'] ?? '', $erreurs);
        $valeurs[$cle] = strtoupper($valeurs[$cle]);
        // Unicité de l'identifiant
        $st = db()->prepare("SELECT COUNT(*) FROM $table WHERE $cle = ? AND id <> ?");
        $st->execute([$valeurs[$cle], $id]);
        if ($st->fetchColumn() > 0) $erreurs[] = "Ce {$champs[$cle][0]} existe déjà.";

        if (!$erreurs) {
            $cols = array_merge(array_keys($champs), ['email']);
            $data = array_map(fn($c) => $valeurs[$c] === '' ? null : $valeurs[$c], $cols);
            if ($action === 'ajouter') {
                $sql = "INSERT INTO $table (" . implode(',', $cols) . ") VALUES (" . rtrim(str_repeat('?,', count($cols)), ',') . ")";
                db()->prepare($sql)->execute($data);
                flash('succes', $cfg['singulier'] . ' ajouté(e) avec succès.');
            } else {
                $sql = "UPDATE $table SET " . implode(' = ?, ', $cols) . " = ? WHERE id = ?";
                db()->prepare($sql)->execute([...$data, $id]);
                flash('succes', $cfg['singulier'] . ' modifié(e) avec succès.');
            }
            rediriger($cfg['page']);
        }
    }
    $titre = ($action === 'ajouter' ? 'Ajouter' : 'Modifier') . ' ' . strtolower($cfg['singulier']);
    require __DIR__ . '/header.php'; ?>
    <h1><?= e($titre) ?></h1>
    <?php if ($erreurs): ?><div class="alerte erreur"><ul><?php foreach ($erreurs as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" class="carte formulaire">
      <?= csrf_champ() ?>
      <?php foreach ($champs as $c => [$lib, $max, $oblig]): ?>
        <label><?= e($lib) ?><?= $oblig ? ' *' : '' ?>
          <input name="<?= $c ?>" value="<?= e($valeurs[$c] ?? '') ?>" maxlength="<?= $max ?>" <?= $oblig ? 'required' : '' ?>></label>
      <?php endforeach; ?>
      <label>E-mail <input type="email" name="email" value="<?= e($valeurs['email'] ?? '') ?>" maxlength="100"></label>
      <div class="actions"><button class="btn">Enregistrer</button> <a class="btn gris" href="<?= $cfg['page'] ?>">Annuler</a></div>
    </form>
    <?php require __DIR__ . '/footer.php'; exit;
}

// ---------- Liste + recherche ----------
$q = trim($_GET['q'] ?? '');
$sql = "SELECT p.*, (SELECT COUNT(*) FROM absences a WHERE a.type_personne = ? AND a.personne_id = p.id) AS nb_abs,
               (SELECT COALESCE(SUM(a.duree_heures),0) FROM absences a WHERE a.type_personne = ? AND a.personne_id = p.id) AS heures
        FROM $table p";
$params = [$cfg['type'], $cfg['type']];
if ($q !== '') {
    $sql .= " WHERE p.nom LIKE ? OR p.prenom LIKE ? OR p.$cle LIKE ? OR p.{$cfg['groupe_col']} LIKE ?";
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
}
$sql .= " ORDER BY p.nom, p.prenom";
$st = db()->prepare($sql); $st->execute($params);
$lignes = $st->fetchAll();
$titre = $cfg['titre'];
require __DIR__ . '/header.php'; ?>
<div class="entete">
  <h1><?= e($cfg['titre']) ?> <span class="badge"><?= count($lignes) ?></span></h1>
  <?php if ($peut_modifier): ?><a class="btn" href="<?= $cfg['page'] ?>?action=ajouter">+ Ajouter</a><?php endif; ?>
</div>
<form class="recherche"><input name="q" value="<?= e($q) ?>" placeholder="Rechercher (nom, prénom, <?= e($champs[$cle][0]) ?>, <?= e($champs[$cfg['groupe_col']][0]) ?>)…"><button class="btn gris">Rechercher</button></form>
<table class="tableau">
  <thead><tr><?php foreach ($champs as [$lib]): ?><th><?= e($lib) ?></th><?php endforeach; ?><th>E-mail</th><th>Absences</th><th>Heures</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($lignes as $l): ?>
    <tr>
      <?php foreach ($champs as $c => $_): ?><td><?= e($l[$c]) ?></td><?php endforeach; ?>
      <td><?= e($l['email']) ?></td>
      <td><a href="absences.php?type=<?= $cfg['type'] ?>&personne=<?= $l['id'] ?>"><?= (int)$l['nb_abs'] ?></a></td>
      <td><?= (float)$l['heures'] ?> h</td>
      <td><div class="actions-ligne">
        <?php if (!$peut_modifier): ?><a href="absences.php?action=ajouter&personne=<?= $cfg['type'] ?>:<?= $l['id'] ?>">+ Absence</a><?php else: ?>
        <a href="<?= $cfg['page'] ?>?action=modifier&id=<?= $l['id'] ?>">Modifier</a>
        <form method="post" action="<?= $cfg['page'] ?>?action=supprimer&id=<?= $l['id'] ?>" onsubmit="return confirm('Supprimer cette personne et toutes ses absences ?')">
          <?= csrf_champ() ?><button class="lien danger">Supprimer</button></form><?php endif; ?>
      </div></td>
    </tr>
  <?php endforeach; if (!$lignes): ?><tr><td colspan="10" class="vide">Aucun résultat.</td></tr><?php endif; ?>
  </tbody>
</table>
<?php require __DIR__ . '/footer.php';
