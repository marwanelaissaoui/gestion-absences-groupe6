<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

/** Échappe une valeur pour l'affichage HTML (protection XSS). */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

/** Redirige vers une page puis arrête le script. */
function rediriger(string $page): void { header('Location: ' . $page); exit; }

/** Message flash affiché une seule fois. */
function flash(?string $type = null, ?string $msg = null) {
    if ($type !== null) { $_SESSION['flash'] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}

/** Oblige l'utilisateur à être connecté. */
function exiger_connexion(): void {
    if (empty($_SESSION['utilisateur'])) rediriger('login.php');
}

/* ---------- Rôles : admin (Directeur) et parent ---------- */
const ROLES = ['admin' => 'Directeur', 'parent' => 'Parent'];

function role(): string { return $_SESSION['utilisateur']['role'] ?? ''; }
function libelle_role(?string $r = null): string { return ROLES[$r ?? role()] ?? 'Utilisateur'; }
function est_admin(): bool { return role() === 'admin'; }
function est_parent(): bool { return role() === 'parent'; }

/** Réserve une page (ou une action) à certains rôles. */
function exiger_role(string ...$roles): void {
    exiger_connexion();
    if (!in_array(role(), $roles, true)) {
        flash('erreur', "Cette page n'est pas accessible avec votre profil (" . libelle_role() . ').');
        rediriger('index.php');
    }
}

/** Identifiants des enfants suivis par le parent connecté. */
function enfants_ids(): array {
    static $ids = null;
    if ($ids !== null) return $ids;
    $st = db()->prepare('SELECT id FROM etudiants WHERE parent_id = ?');
    $st->execute([(int)($_SESSION['utilisateur']['id'] ?? 0)]);
    return $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * Restriction SQL des absences selon le rôle : le parent voit seulement ses enfants,
 * le directeur tout. Renvoie [condition, paramètres].
 */
function portee_absences(string $alias = 'a'): array {
    if (est_parent()) {
        $ids = enfants_ids() ?: [0];
        return ["$alias.type_personne = 'etudiant' AND $alias.personne_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ')', $ids];
    }
    return ['1 = 1', []];
}

/** Vérifie qu'une absence est visible par l'utilisateur connecté. */
function absence_visible(array $a): bool {
    if (est_parent()) return $a['type_personne'] === 'etudiant' && in_array((int)$a['personne_id'], enfants_ids(), true);
    return true;
}

/** Classe CSS d'un statut (Justifiée → justifiee). */
function classe_statut(string $s): string { return strtolower(str_replace(['é', ' '], ['e', '-'], $s)); }

/** Jeton CSRF pour sécuriser les formulaires. */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_champ(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function verifier_csrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400); exit('Requête invalide (CSRF).');
    }
}

/** Validations simples. */
function valider_texte(?string $v, string $nom, int $max, array &$erreurs, bool $obligatoire = true): string {
    $v = trim((string)$v);
    if ($obligatoire && $v === '') $erreurs[] = "Le champ « $nom » est obligatoire.";
    elseif (mb_strlen($v) > $max) $erreurs[] = "Le champ « $nom » dépasse $max caractères.";
    return $v;
}
function valider_email(?string $v, array &$erreurs): string {
    $v = trim((string)$v);
    if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) $erreurs[] = "L'adresse e-mail n'est pas valide.";
    return $v;
}
function valider_date(?string $v, string $nom, array &$erreurs): string {
    $d = DateTime::createFromFormat('Y-m-d', (string)$v);
    if (!$d || $d->format('Y-m-d') !== $v) $erreurs[] = "La date « $nom » n'est pas valide.";
    elseif ($v > date('Y-m-d')) $erreurs[] = "La date « $nom » ne peut pas être dans le futur.";
    return (string)$v;
}

/** Nom complet d'une personne (étudiant ou employé). */
function nom_personne(string $type, int $id): string {
    $table = $type === 'etudiant' ? 'etudiants' : 'employes';
    $st = db()->prepare("SELECT nom, prenom FROM $table WHERE id = ?");
    $st->execute([$id]);
    $p = $st->fetch();
    return $p ? $p['nom'] . ' ' . $p['prenom'] : '—';
}

/** Requête commune : absences avec le nom de la personne concernée. */
function sql_absences(): string {
    return "SELECT a.*,
              CASE WHEN a.type_personne = 'etudiant' THEN et.nom ELSE em.nom END AS nom,
              CASE WHEN a.type_personne = 'etudiant' THEN et.prenom ELSE em.prenom END AS prenom,
              CASE WHEN a.type_personne = 'etudiant' THEN et.filiere ELSE em.service END AS rattachement
            FROM absences a
            LEFT JOIN etudiants et ON a.type_personne = 'etudiant' AND et.id = a.personne_id
            LEFT JOIN employes  em ON a.type_personne = 'employe'  AND em.id = a.personne_id";
}

const STATUTS_ABSENCE = ['Non justifiée', 'En attente', 'Justifiée'];
const STATUTS_JUSTIF  = ['En attente', 'Accepté', 'Refusé'];
