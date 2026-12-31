<?php
// Configuration de la base de données
// - En local (XAMPP) : valeurs par défaut ci-dessous.
// - Dans le Cloud (Railway) : valeurs lues dans les variables d'environnement
//   fournies par le service MySQL (aucun mot de passe n'est écrit dans le code).
define('DB_HOST', getenv('MYSQLHOST') ?: 'localhost');
define('DB_PORT', getenv('MYSQLPORT') ?: '3306');
define('DB_NAME', getenv('MYSQLDATABASE') ?: 'gestion_absences');
define('DB_USER', getenv('MYSQLUSER') ?: 'root');
define('DB_PASS', getenv('MYSQLPASSWORD') ?: '');   // XAMPP : mot de passe vide par défaut
define('APP_NOM', 'SIJILI');
define('APP_SOUS_TITRE', 'Gestion des Absences');
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_MAX', 2 * 1024 * 1024); // 2 Mo
