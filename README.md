# SIJILI – Gestion des Absences – Projet Cloud Computing & Outils Collaboratifs

**Groupe 6 :** EL AISSAOUI Marouane & EL ALAMY Ali – IDIA2, EST Oujda 2026/2027
**Technologies :** PHP 8 (PDO) · MySQL (XAMPP) · HTML/CSS

Application web qui centralise la gestion des absences des **étudiants** et des **employés** :
CRUD des personnes, enregistrement des absences, dépôt et validation des justificatifs,
tableau de bord statistique et exports Excel / PDF.

## Installation (XAMPP)
1. Démarrer **Apache** et **MySQL** dans le panneau XAMPP.
2. Ouvrir http://localhost/phpmyadmin → onglet **Importer** → choisir `sql/gestion_absences.sql` → **Exécuter**.
3. Le dossier du projet est déjà dans `C:\xampp\htdocs\TPs PHP\gestion_absences`.
4. Ouvrir http://localhost/TPs%20PHP/gestion_absences/
5. Se connecter avec le compte de démonstration (identifiants communiqués à l'enseignante).

> Si votre MySQL a un mot de passe, modifiez `DB_PASS` dans `config.php`.

## Espaces par rôle (version SIJILI)
| Rôle | Accès |
|---|---|
| **Directeur** (`admin`) | tableau de bord global, gestion des utilisateurs, étudiants, employés, absences, justificatifs, rapports |
| **Parent** | ses enfants, leurs absences, dépôt de justificatifs |

Le Directeur crée les comptes et rattache les enfants à un parent dans **Gestion des utilisateurs**.
Sur une base existante, `includes/db.php` ajoute automatiquement les colonnes `utilisateurs.nom_complet`
et `etudiants.parent_id`, puis crée un compte de démonstration parent (mot de passe haché,
identifiants communiqués à l'enseignante).

## Structure
```
gestion_absences/
├── config.php                 paramètres BD + uploads
├── login.php / logout.php     authentification (password_hash, session)
├── index.php                  T08 tableau de bord (Directeur / Parent)
├── utilisateurs.php           gestion des comptes et des rôles (Directeur)
├── enfants.php                espace parents : mes enfants
├── rapports.php               bilan et exports filtrés
├── etudiants.php              T04 CRUD étudiants
├── employes.php               T05 CRUD employés
├── absences.php               T06 gestion des absences (+ filtres)
├── justificatifs.php          T07 dépôt / validation des justificatifs
├── export.php                 T09 export Excel (.xls) et PDF
├── includes/                  db.php (+ migration), fonctions.php (rôles, CSRF), ui.php (icônes, graphiques SVG), personnes.php, header/footer
├── assets/style.css
├── uploads/                   fichiers justificatifs (protégé par .htaccess)
├── sql/gestion_absences.sql   T10 base MySQL + données de démonstration
└── docs/                      guide utilisateur, documentation technique, cahier de tests, captures
```

## Correspondance avec le planning (Gestion_projet)
| Tâche | Réalisation |
|---|---|
| T04 / T05 | `etudiants.php`, `employes.php` (module commun `includes/personnes.php`) |
| T06 | `absences.php` |
| T07 | `justificatifs.php` |
| T08 | `index.php` |
| T09 | `export.php` |
| T10 | `sql/gestion_absences.sql`, PDO + requêtes préparées, validations serveur |
| T11 → T14 | `docs/Cahier_de_tests.md` (24 tests, 24 OK) |
| T15 | `docs/Guide_utilisateur.md` |
| T16 | `docs/Documentation_technique.md` |
| T17 / T18 | planning mis à jour, modules intégrés dans une seule application |
EL ALAMY ALI : Documentation fonctionnelle et cahier de tests
