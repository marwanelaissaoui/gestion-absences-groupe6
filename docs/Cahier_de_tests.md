# Cahier de tests – Gestionnaire des absences

Tests fonctionnels exécutés le 07/12/2026 sur l'application (base de démonstration réinitialisée),
par requêtes HTTP automatisées (connexion admin, formulaires, envois de fichiers) et vérification du contenu de la base (exécution sur une copie SQLite de la base, même schéma et mêmes requêtes PDO).

**Résultat : 24 / 24 tests réussis.**

| ID | Module | Scénario | Résultat |
|---|---|---|---|
| TE01 | Étudiants (T11) | Ajout étudiant valide | ✅ OK |
| TE02 | Étudiants (T11) | CNE en double refusé | ✅ OK |
| TE03 | Étudiants (T11) | Champs obligatoires + e-mail invalide refusés | ✅ OK |
| TE04 | Étudiants (T11) | Modification étudiant | ✅ OK |
| TE05 | Étudiants (T11) | Recherche étudiant | ✅ OK |
| TE06 | Étudiants (T11) | Suppression sans jeton CSRF refusée | ✅ OK |
| TM01 | Employés (T11) | Ajout employé (matricule en majuscules) | ✅ OK |
| TA01 | Absences (T12) | Enregistrer une absence | ✅ OK |
| TA02 | Absences (T12) | Doublon même personne/même date refusé | ✅ OK |
| TA03 | Absences (T12) | Date future et durée > 12 h refusées | ✅ OK |
| TA04 | Absences (T12) | Personne inexistante refusée | ✅ OK |
| TA05 | Absences (T12) | Filtre type + statut | ✅ OK |
| TJ01 | Justificatifs (T12) | Faux PDF (type MIME) refusé | ✅ OK |
| TJ02 | Justificatifs (T12) | Dépôt PDF → absence « En attente » | ✅ OK |
| TJ03 | Justificatifs (T12) | Accepter → absence « Justifiée » | ✅ OK |
| TJ04 | Justificatifs (T12) | Téléchargement du justificatif | ✅ OK |
| TD01 | Tableau de bord (T13) | Tableau de bord : KPI + Top 5 | ✅ OK |
| TX01 | Exports (T13) | Export Excel (.xls) filtré | ✅ OK |
| TX02 | Exports (T13) | Export PDF (page d’impression) | ✅ OK |
| TE07 | Étudiants (T11) | Suppression étudiant + ses absences | ✅ OK |
| TS01 | Sécurité | Accès sans connexion → page de connexion | ✅ OK |
| TS02 | Sécurité | Protection XSS (balises échappées) | ✅ OK |
| TS03 | Sécurité | Injection SQL dans la recherche sans effet | ✅ OK |
| TS04 | Sécurité | Mauvais mot de passe refusé | ✅ OK |

## Anomalies détectées et corrigées (T14)
| N° | Anomalie | Correction |
|---|---|---|
| A1 | Dans les tableaux, la colonne d'actions (Justificatif / Modifier / Supprimer) perdait sa bordure : la cellule `<td>` était en `display:flex`. | Les actions sont placées dans un `<div class="actions-ligne">` à l'intérieur de la cellule. |
| A2 | La suppression d'un étudiant/employé supprimait ses absences mais pouvait laisser des justificatifs orphelins si la base n'applique pas la clé étrangère. | Suppression explicite des justificatifs avant les absences (transaction). |
| A3 | Premier lancement sous XAMPP : erreur fatale « Unknown database 'gestion_absences' » si la base n'avait pas été importée. | Création automatique de la base à partir du script SQL dans `includes/db.php`. |

## Scénarios d'intégration
1. **Scénario 1** : ajouter un étudiant → enregistrer une absence → la voir dans la liste et le tableau de bord. ✅
2. **Scénario 2** : déposer un justificatif PDF → absence « En attente » → accepter → absence « Justifiée », taux de justification mis à jour. ✅
3. **Scénario 3** : filtrer les absences (type + statut) → exporter en Excel et PDF avec les mêmes filtres. ✅
4. **Scénario 4** : supprimer une personne → ses absences et justificatifs disparaissent. ✅
