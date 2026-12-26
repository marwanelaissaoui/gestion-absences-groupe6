<?php
require_once __DIR__ . '/../config.php';

function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
    if ($dsn = getenv('GA_DSN')) return $pdo = new PDO($dsn, null, null, $options);   // tests
    $dsn = 'mysql:host=' . DB_HOST . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn . ';dbname=' . DB_NAME, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        if ((int)($e->errorInfo[1] ?? $e->getCode()) !== 1049 && strpos($e->getMessage(), "1049") === false) throw $e;          // 1049 = base inconnue
        // Première utilisation : création automatique de la base à partir du script SQL
        $init = new PDO($dsn, DB_USER, DB_PASS, $options);
        $init->exec(file_get_contents(__DIR__ . '/../sql/gestion_absences.sql'));
        $init = null;
        $pdo = new PDO($dsn . ';dbname=' . DB_NAME, DB_USER, DB_PASS, $options);
    }
    return $pdo;
}
