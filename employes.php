<?php
// T05 – Gestion des employés (CRUD)
$cfg = [
    'type' => 'employe', 'table' => 'employes', 'page' => 'employes.php',
    'roles' => ['admin'],
    'titre' => 'Employés', 'singulier' => 'Employé', 'groupe_col' => 'service',
    'champs' => [
        'matricule' => ['Matricule', 20, true], 'nom' => ['Nom', 60, true], 'prenom' => ['Prénom', 60, true],
        'service' => ['Service', 60, true], 'poste' => ['Poste', 60, false],
    ],
];
require 'includes/personnes.php';
