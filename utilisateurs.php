<?php
// Gestion des utilisateurs (Directeur) : comptes Directeur et Parent + lien parent ↔ enfants
require_once 'includes/fonctions.php';
exiger_role('admin');
$pdo = db();
$action = $_GET['action'] ?? 'liste';
$id = (int)($_GET['id'] ?? 0);
$erreurs = [];
$v = ['login' => '', 'nom_complet' => '', 'role' => 'parent', 'enfants' => []];

if ($action === 'supprimer' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    if ($id === (int)$_SESSION['utilisateur']['id']) flash('erreur', 'Vous ne pouvez pas supprimer votre propre compte.');
    else {
        $pdo->prepare('UPDATE etudiants SET parent_id = NULL WHERE parent_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM utilisateurs WHERE id = ?')->execute([$id]);
        flash('succes', 'Compte supprimé.');
    }
    rediriger('utilisateurs.php');
}

if (in_array($action, ['ajouter', 'modifier'])) {
    if ($action === 'modifier') {
        $st = $pdo->prepare('SELECT * FROM utilisateurs WHERE id = ?'); $st->execute([$id]);
        $ligne = $st->fetch() ?: rediriger('utilisateurs.php');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $v = ['login' => $ligne['login'], 'nom_complet' => $ligne['nom_complet'] ?? '', 'role' => $ligne['role'], 'enfants' => []];
            $st = $pdo->prepare('SELECT id FROM etudiants WHERE parent_id = ?'); $st->execute([$id]);
            $v['enfants'] = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
        }
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifier_csrf();
        $v['login'] = valider_texte($_POST['login'] ?? '', 'Identifiant', 50, $erreurs);
        if ($v['login'] !== '' && !preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $v['login'])) $erreurs[] = "L'identifiant doit contenir 3 à 50 lettres, chiffres, points ou tirets.";
        $v['nom_complet'] = valider_texte($_POST['nom_complet'] ?? '', 'Nom complet', 100, $erreurs);
        $v['role'] = array_key_exists($_POST['role'] ?? '', ROLES) ? $_POST['role'] : 'parent';
        $v['enfants'] = array_map('intval', (array)($_POST['enfants'] ?? []));
        $mdp = (string)($_POST['mot_de_passe'] ?? '');
        if ($action === 'ajouter' || $mdp !== '') {
            if (strlen($mdp) < 8) $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
            elseif ($mdp !== ($_POST['confirmation'] ?? '')) $erreurs[] = 'Les deux mots de passe ne correspondent pas.';
        }
        if ($action === 'modifier' && $id === (int)$_SESSION['utilisateur']['id'] && $v['role'] !== 'admin') $erreurs[] = 'Vous ne pouvez pas retirer votre propre rôle de Directeur.';
        $st = $pdo->prepare('SELECT COUNT(*) FROM utilisateurs WHERE login = ? AND id <> ?'); $st->execute([$v['login'], $id]);
        if ($st->fetchColumn()) $erreurs[] = 'Cet identifiant est déjà utilisé.';
        if (!$erreurs) {
            $pdo->beginTransaction();
            if ($action === 'ajouter') {
                $pdo->prepare('INSERT INTO utilisateurs (login, mot_de_passe, role, nom_complet) VALUES (?,?,?,?)')
                    ->execute([$v['login'], password_hash($mdp, PASSWORD_DEFAULT), $v['role'], $v['nom_complet']]);
                $id = (int)$pdo->lastInsertId();
            } else {
                $pdo->prepare('UPDATE utilisateurs SET login = ?, role = ?, nom_complet = ? WHERE id = ?')->execute([$v['login'], $v['role'], $v['nom_complet'], $id]);
                if ($mdp !== '') $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?')->execute([password_hash($mdp, PASSWORD_DEFAULT), $id]);
            }
            // Lien parent ↔ enfants
            $pdo->prepare('UPDATE etudiants SET parent_id = NULL WHERE parent_id = ?')->execute([$id]);
            if ($v['role'] === 'parent') foreach ($v['enfants'] as $eid) $pdo->prepare('UPDATE etudiants SET parent_id = ? WHERE id = ?')->execute([$id, $eid]);
            $pdo->commit();
            if ($id === (int)$_SESSION['utilisateur']['id']) $_SESSION['utilisateur']['nom_complet'] = $v['nom_complet'];
            flash('succes', $action === 'ajouter' ? 'Compte créé.' : 'Compte modifié.');
            rediriger('utilisateurs.php');
        }
    }
    $etudiants = $pdo->query('SELECT id, cne, nom, prenom, filiere, parent_id FROM etudiants ORDER BY nom, prenom')->fetchAll();
    $titre = $action === 'ajouter' ? 'Créer un compte' : 'Modifier un compte';
    require 'includes/header.php'; ?>
    <h1><?= e($titre) ?></h1>
    <?php if ($erreurs): ?><div class="alerte erreur"><ul><?php foreach ($erreurs as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" class="carte formulaire" autocomplete="off">
      <?= csrf_champ() ?>
      <label>Nom complet *<input name="nom_complet" value="<?= e($v['nom_complet']) ?>" maxlength="100" required></label>
      <label>Identifiant *<input name="login" value="<?= e($v['login']) ?>" maxlength="50" required></label>
      <label>Rôle *<select name="role" id="role"><?php foreach (ROLES as $k => $lib): ?><option value="<?= $k ?>" <?= $v['role'] === $k ? 'selected' : '' ?>><?= e($lib) ?></option><?php endforeach; ?></select></label>
      <label>Mot de passe <?= $action === 'ajouter' ? '*' : '(laisser vide pour ne pas changer)' ?><input type="password" name="mot_de_passe" minlength="8" autocomplete="new-password" <?= $action === 'ajouter' ? 'required' : '' ?>></label>
      <label>Confirmation du mot de passe<input type="password" name="confirmation" minlength="8" autocomplete="new-password"></label>
      <fieldset class="enfants-choix" id="enfants"><legend>Enfants suivis (comptes Parent)</legend>
        <?php foreach ($etudiants as $et): $autre = $et['parent_id'] && (int)$et['parent_id'] !== $id; ?>
          <label class="inline"><input type="checkbox" name="enfants[]" value="<?= $et['id'] ?>" <?= in_array((int)$et['id'], $v['enfants'], true) ? 'checked' : '' ?>>
            <?= e("{$et['nom']} {$et['prenom']} – {$et['filiere']} ({$et['cne']})") ?><?= $autre ? ' <span class="muted petit">(déjà lié à un autre parent)</span>' : '' ?></label>
        <?php endforeach; ?>
      </fieldset>
      <div class="actions"><button class="btn">Enregistrer</button> <a class="btn gris" href="utilisateurs.php">Annuler</a></div>
    </form>
    <script>
      const r = document.getElementById('role'), f = document.getElementById('enfants');
      const maj = () => f.style.display = r.value === 'parent' ? '' : 'none'; r.addEventListener('change', maj); maj();
    </script>
    <?php require 'includes/footer.php'; exit;
}

$lignes = $pdo->query('SELECT u.*, (SELECT COUNT(*) FROM etudiants e WHERE e.parent_id = u.id) AS nb_enfants FROM utilisateurs u ORDER BY u.role, u.login')->fetchAll();
$titre = 'Gestion des utilisateurs';
require 'includes/header.php'; ?>
<div class="entete">
  <h1>Gestion des utilisateurs <span class="badge"><?= count($lignes) ?></span></h1>
  <a class="btn" href="utilisateurs.php?action=ajouter">+ Créer un compte</a>
</div>
<table class="tableau">
  <thead><tr><th>Nom complet</th><th>Identifiant</th><th>Rôle</th><th>Enfants suivis</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($lignes as $l): ?>
    <tr>
      <td><?= e($l['nom_complet'] ?: '—') ?></td>
      <td><?= e($l['login']) ?></td>
      <td><span class="role role-<?= e($l['role']) ?>"><?= e(libelle_role($l['role'])) ?></span></td>
      <td><?= $l['role'] === 'parent' ? (int)$l['nb_enfants'] : '—' ?></td>
      <td><div class="actions-ligne">
        <a href="utilisateurs.php?action=modifier&id=<?= $l['id'] ?>">Modifier</a>
        <?php if ((int)$l['id'] !== (int)$_SESSION['utilisateur']['id']): ?>
        <form method="post" action="utilisateurs.php?action=supprimer&id=<?= $l['id'] ?>" onsubmit="return confirm('Supprimer ce compte ?')"><?= csrf_champ() ?><button class="lien danger">Supprimer</button></form>
        <?php endif; ?>
      </div></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php require 'includes/footer.php';
