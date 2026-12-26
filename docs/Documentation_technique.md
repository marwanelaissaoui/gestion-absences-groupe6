# Documentation technique – Gestionnaire des absences

## 1. Architecture
Application web **PHP 8 / MySQL** en architecture 3 tiers :

- **Présentation** : pages PHP générant du HTML + `assets/style.css` (aucune bibliothèque externe).
- **Traitement** : chaque page gère ses actions (`?action=ajouter|modifier|supprimer|...`), validations côté serveur dans `includes/fonctions.php`.
- **Données** : MySQL via **PDO** (`includes/db.php`), requêtes préparées uniquement.

Environnement : XAMPP (Apache + PHP + MySQL), développement dans VS Code, versionnement avec Git/GitHub, documents partagés sur Google Drive.

## 2. Base de données (`sql/gestion_absences.sql`)
| Table | Champs principaux | Rôle |
|---|---|---|
| `utilisateurs` | id, login (unique), mot_de_passe (haché), role | comptes de connexion |
| `etudiants` | id, **cne** (unique), nom, prenom, filiere, groupe, email | étudiants |
| `employes` | id, **matricule** (unique), nom, prenom, service, poste, email | employés |
| `absences` | id, type_personne ('etudiant'/'employe'), personne_id, date_absence, duree_heures, motif, statut | absences des deux populations |
| `justificatifs` | id, absence_id → absences(id) ON DELETE CASCADE, fichier, commentaire, statut, date_depot | pièces justificatives |

Relations : une personne (étudiant ou employé) a 0..n absences ; une absence a 0..n justificatifs.
`absences` est **polymorphe** (type_personne + personne_id) pour gérer étudiants et employés dans une seule table ; index sur (type_personne, personne_id) et date_absence.

Statuts : absence = Non justifiée / En attente / Justifiée ; justificatif = En attente / Accepté / Refusé.
Règle métier : dépôt → absence « En attente » ; accepté → « Justifiée » ; refusé → « Non justifiée ».

## 3. Fichiers
| Fichier | Contenu |
|---|---|
| `config.php` | constantes BD, dossier et taille max des uploads |
| `includes/db.php` | connexion PDO unique (fonction `db()`), mode exception |
| `includes/fonctions.php` | session, `e()` (échappement HTML), messages flash, CSRF, validations, `sql_absences()` |
| `includes/personnes.php` | CRUD générique réutilisé par `etudiants.php` et `employes.php` (paramétré par `$cfg`) |
| `includes/filtres_absences.php` | construction du WHERE commun à la liste et aux exports |
| `index.php` | calcul des indicateurs (KPI, heures par mois, top 5, répartition) |
| `export.php` | Excel au format SpreadsheetML (.xls, sans bibliothèque) ; PDF via page d'impression du navigateur |

## 4. Sécurité
- Mots de passe : `password_hash` / `password_verify`, `session_regenerate_id` à la connexion.
- Pages protégées par `exiger_connexion()`.
- **Injection SQL** : requêtes préparées PDO partout.
- **XSS** : toutes les sorties passent par `e()` (`htmlspecialchars`).
- **CSRF** : jeton de session vérifié sur chaque formulaire POST ; les suppressions se font en POST.
- **Uploads** : extension + type MIME réel (`finfo`) vérifiés, 2 Mo max, nom de fichier aléatoire, `.htaccess` interdisant l'exécution de PHP dans `uploads/`.

## 5. Validations
Champs obligatoires et longueurs max, e-mail valide, CNE / matricule uniques (mis en majuscules), date valide et non future, durée 0,5–12 h, personne existante, pas de doublon personne + date.

## 6. Déploiement dans le cloud (E01 – piste)
L'application peut être hébergée sur un hébergeur PHP/MySQL (ex. InfinityFree, Railway, Azure App Service) :
importer `gestion_absences.sql` dans la base distante et adapter `config.php` (hôte, nom, utilisateur, mot de passe).
