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
