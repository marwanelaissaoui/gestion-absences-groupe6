<?php
require_once __DIR__ . '/../config.php';

/** Script SQL sans les lignes DROP/CREATE/USE DATABASE (base déjà fournie par le Cloud). */
function sql_tables_seulement(): string {
    $sql = file_get_contents(__DIR__ . '/../sql/gestion_absences.sql');
    return preg_replace('/^\s*(DROP DATABASE|CREATE DATABASE|USE)\b[^;]*;\s*$/mi', '', $sql);
}

function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
    if ($dsn = getenv('GA_DSN')) { $pdo = new PDO($dsn, null, null, $options); migrer($pdo); return $pdo; }   // tests
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn . ';dbname=' . DB_NAME, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        if ((int)($e->errorInfo[1] ?? $e->getCode()) !== 1049 && strpos($e->getMessage(), "1049") === false) throw $e;          // 1049 = base inconnue
        // Première utilisation en local : création automatique de la base à partir du script SQL
        $init = new PDO($dsn, DB_USER, DB_PASS, $options);
        $init->exec(file_get_contents(__DIR__ . '/../sql/gestion_absences.sql'));
        $init = null;
        $pdo = new PDO($dsn . ';dbname=' . DB_NAME, DB_USER, DB_PASS, $options);
    }
    // Base vide (cas du Cloud) : création des tables et des données de démonstration
    if (!$pdo->query("SHOW TABLES LIKE 'utilisateurs'")->fetch()) {
        $pdo->exec(sql_tables_seulement());
    }
    migrer($pdo);
    return $pdo;
}

/** Ajoute une colonne si elle n'existe pas encore (MySQL et SQLite). */
function ajouter_colonne(PDO $pdo, string $table, string $colonne, string $definition): void {
    try { $pdo->query("SELECT $colonne FROM $table LIMIT 1"); }
    catch (PDOException $e) { $pdo->exec("ALTER TABLE $table ADD COLUMN $colonne $definition"); }
}

/**
 * Mise à niveau SIJILI (espace Directeur + espace Parent) sur une base existante :
 * nouvelles colonnes + compte de démonstration parent (mot de passe haché).
 */
function migrer(PDO $pdo): void {
    static $fait = false;
    if ($fait) return; $fait = true;
    ajouter_colonne($pdo, 'utilisateurs', 'nom_complet', 'VARCHAR(100) NULL');
    ajouter_colonne($pdo, 'etudiants', 'parent_id', 'INT NULL');
    if (!$pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'parent'")->fetchColumn()) {
        $pdo->prepare('INSERT INTO utilisateurs (login, mot_de_passe, role, nom_complet) VALUES (?,?,?,?)')
            ->execute(['parent', '$2y$10$5PbtuaRLpQIcqQicsTBeGebzTOYCbStIlybsx4Nx4Z5nTHXQjIMf.', 'parent', 'Parent KADIRI']);
        $pid = (int)$pdo->lastInsertId();
        // Démonstration : le parent suit deux étudiants
        $pdo->prepare("UPDATE etudiants SET parent_id = ? WHERE cne IN ('D130012348', 'D130012349') AND parent_id IS NULL")->execute([$pid]);
    }
    if ($pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'admin' AND (nom_complet IS NULL OR nom_complet = '')")->fetchColumn()) {
        $pdo->exec("UPDATE utilisateurs SET nom_complet = 'Administrateur' WHERE role = 'admin' AND (nom_complet IS NULL OR nom_complet = '')");
    }
}
