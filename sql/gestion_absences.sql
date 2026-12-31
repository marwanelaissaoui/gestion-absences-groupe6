-- Gestionnaire des absences – Groupe 6 (EL AISSAOUI Marouane & EL ALAMY Ali)
-- À importer dans phpMyAdmin (onglet Importer) ou : mysql -u root < gestion_absences.sql
DROP DATABASE IF EXISTS gestion_absences;
CREATE DATABASE gestion_absences CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gestion_absences;

CREATE TABLE utilisateurs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  login VARCHAR(50) NOT NULL UNIQUE,
  mot_de_passe VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'admin',   -- admin (Directeur), enseignant, parent
  nom_complet VARCHAR(100) NULL
);

CREATE TABLE etudiants (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cne VARCHAR(20) NOT NULL UNIQUE,
  nom VARCHAR(60) NOT NULL,
  prenom VARCHAR(60) NOT NULL,
  filiere VARCHAR(60) NOT NULL,
  groupe VARCHAR(20),
  email VARCHAR(100),
  parent_id INT NULL                           -- compte Parent qui suit cet étudiant
);

CREATE TABLE employes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  matricule VARCHAR(20) NOT NULL UNIQUE,
  nom VARCHAR(60) NOT NULL,
  prenom VARCHAR(60) NOT NULL,
  service VARCHAR(60) NOT NULL,
  poste VARCHAR(60),
  email VARCHAR(100)
);

CREATE TABLE absences (
  id INT AUTO_INCREMENT PRIMARY KEY,
  type_personne VARCHAR(10) NOT NULL CHECK (type_personne IN ('etudiant','employe')),
  personne_id INT NOT NULL,
  date_absence DATE NOT NULL,
  duree_heures DECIMAL(4,1) NOT NULL DEFAULT 2,
  motif VARCHAR(255),
  statut VARCHAR(20) NOT NULL DEFAULT 'Non justifiée',
  cree_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_personne (type_personne, personne_id),
  INDEX idx_date (date_absence)
);

CREATE TABLE justificatifs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  absence_id INT NOT NULL,
  fichier VARCHAR(255) NOT NULL,
  commentaire VARCHAR(255),
  statut VARCHAR(20) NOT NULL DEFAULT 'En attente',
  date_depot TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (absence_id) REFERENCES absences(id) ON DELETE CASCADE
);

-- Compte administrateur de démonstration (mot de passe haché avec password_hash)
INSERT INTO utilisateurs (login, mot_de_passe, role, nom_complet) VALUES
('admin', '$2y$10$kdiwRMBOvcVkMg.aWH6.MOoyKH/xabrq9A3qIIscOGFF0KFQZ5YPm', 'admin', 'Administrateur');
-- Les comptes de démonstration « enseignant » et « parent » sont créés automatiquement
-- au premier lancement (includes/db.php, fonction migrer()).

INSERT INTO etudiants (cne, nom, prenom, filiere, groupe, email) VALUES
('D130012345', 'EL AISSAOUI', 'Marouane', 'IDIA', 'G1', 'marouane@ump.ac.ma'),
('D130012346', 'EL ALAMY', 'Ali', 'IDIA', 'G1', 'ali@ump.ac.ma'),
('D130012347', 'BENALI', 'Sara', 'GI', 'G2', 'sara.benali@ump.ac.ma'),
('D130012348', 'KADIRI', 'Youssef', 'TM', 'G1', 'youssef.kadiri@ump.ac.ma'),
('D130012349', 'HAMDI', 'Salma', 'IDIA', 'G2', 'salma.hamdi@ump.ac.ma');

INSERT INTO employes (matricule, nom, prenom, service, poste, email) VALUES
('EMP001', 'ZERHOUNI', 'Karim', 'Scolarité', 'Agent administratif', 'k.zerhouni@ump.ac.ma'),
('EMP002', 'TAHIRI', 'Nadia', 'Bibliothèque', 'Bibliothécaire', 'n.tahiri@ump.ac.ma'),
('EMP003', 'OUAZZANI', 'Hicham', 'Informatique', 'Technicien', 'h.ouazzani@ump.ac.ma');

INSERT INTO absences (type_personne, personne_id, date_absence, duree_heures, motif, statut) VALUES
('etudiant', 3, '2026-10-05', 2, 'Maladie', 'Justifiée'),
('etudiant', 4, '2026-10-12', 4, '', 'Non justifiée'),
('etudiant', 4, '2026-11-03', 2, 'Retard transport', 'Non justifiée'),
('etudiant', 5, '2026-11-17', 2, 'Rendez-vous médical', 'En attente'),
('employe', 1, '2026-11-20', 8, 'Congé maladie', 'Justifiée'),
('employe', 3, '2026-12-01', 4, 'Raison familiale', 'Non justifiée'),
('etudiant', 3, '2026-12-02', 2, '', 'Non justifiée');

INSERT INTO justificatifs (absence_id, fichier, commentaire, statut) VALUES
(1, 'exemple_certificat.pdf', 'Certificat médical', 'Accepté'),
(4, 'exemple_rdv.pdf', 'Convocation rendez-vous', 'En attente');
