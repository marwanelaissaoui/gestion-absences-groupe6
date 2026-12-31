<?php
/** Construit le WHERE des absences à partir des filtres GET (utilisé par la liste et les exports). */
function filtres_absences(array $g): array {
    [$cond, $params] = portee_absences();
    $where = [$cond];
    if (in_array($g['type'] ?? '', ['etudiant', 'employe'])) { $where[] = 'a.type_personne = ?'; $params[] = $g['type']; }
    if (!empty($g['personne'])) { $where[] = 'a.personne_id = ?'; $params[] = (int)$g['personne']; }
    if (in_array($g['statut'] ?? '', STATUTS_ABSENCE)) { $where[] = 'a.statut = ?'; $params[] = $g['statut']; }
    if (!empty($g['du']))  { $where[] = 'a.date_absence >= ?'; $params[] = $g['du']; }
    if (!empty($g['au']))  { $where[] = 'a.date_absence <= ?'; $params[] = $g['au']; }
    if (!empty($g['q']))   { $where[] = "(et.nom LIKE ? OR et.prenom LIKE ? OR em.nom LIKE ? OR em.prenom LIKE ?)"; array_push($params, ...array_fill(0, 4, '%' . $g['q'] . '%')); }
    $sql = sql_absences() . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY a.date_absence DESC, a.id DESC';
    $st = db()->prepare($sql); $st->execute($params);
    return $st->fetchAll();
}
