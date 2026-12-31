<?php
require_once 'includes/fonctions.php';
// T04 – Gestion des étudiants (CRUD)
$cfg = [
    'type' => 'etudiant', 'table' => 'etudiants', 'page' => 'etudiants.php',
    'roles' => ['admin'],
    'titre' => 'Étudiants', 'singulier' => 'Étudiant', 'groupe_col' => 'filiere',
    'champs' => [
        'cne' => ['CNE', 20, true], 'nom' => ['Nom', 60, true], 'prenom' => ['Prénom', 60, true],
        'filiere' => ['Filière', 60, true], 'groupe' => ['Groupe', 20, false],
    ],
];
require 'includes/personnes.php';
