<?php
// T09 – Export des absences (Excel .xls et PDF) avec les mêmes filtres que la liste
require_once 'includes/fonctions.php';
require_once 'includes/filtres_absences.php';
exiger_connexion();
$lignes = filtres_absences($_GET);
$format = $_GET['format'] ?? 'excel';
$entetes = ['Date', 'Nom', 'Prénom', 'Type', 'Filière / service', 'Durée (h)', 'Motif', 'Statut'];
$donnees = array_map(fn($l) => [
    date('d/m/Y', strtotime($l['date_absence'])), $l['nom'], $l['prenom'],
    $l['type_personne'] === 'etudiant' ? 'Étudiant' : 'Employé', $l['rattachement'],
    (float)$l['duree_heures'], $l['motif'], $l['statut'],
], $lignes);

if ($format === 'excel') {
    // Format XML Excel 2003 (SpreadsheetML) : s'ouvre directement dans Excel, sans bibliothèque
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="absences_' . date('Y-m-d') . '.xls"');
    $x = fn($v) => htmlspecialchars((string)$v, ENT_XML1, 'UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">';
    echo '<Styles><Style ss:ID="h"><Font ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#2F5597" ss:Pattern="Solid"/></Style></Styles>';
    echo '<Worksheet ss:Name="Absences"><Table>';
    echo '<Row>' . implode('', array_map(fn($h) => '<Cell ss:StyleID="h"><Data ss:Type="String">' . $x($h) . '</Data></Cell>', $entetes)) . '</Row>';
    foreach ($donnees as $d) {
        echo '<Row>';
        foreach ($d as $v) echo '<Cell><Data ss:Type="' . (is_float($v) ? 'Number' : 'String') . '">' . $x($v) . '</Data></Cell>';
        echo '</Row>';
    }
    echo '<Row><Cell ss:Index="5"><Data ss:Type="String">Total</Data></Cell><Cell><Data ss:Type="Number">' . array_sum(array_column($donnees, 5)) . '</Data></Cell></Row>';
    echo '</Table></Worksheet></Workbook>';
    exit;
}
// PDF : page d'impression mise en forme, ouverte avec la boîte « Enregistrer au format PDF » du navigateur
?>
<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><title>Rapport des absences – <?= date('d-m-Y') ?></title>
<link rel="stylesheet" href="assets/style.css?v=<?= @filemtime(__DIR__ . '/assets/style.css') ?: 2 ?>">
<style>body{background:#fff} .imprimer{max-width:none;padding:20px} @media print{.non-imprime{display:none}}</style></head>
<body onload="window.print()">
<div class="imprimer">
  <p class="non-imprime"><button class="btn" onclick="window.print()">🖨 Enregistrer en PDF</button></p>
  <h1>Rapport des absences</h1>
  <p class="muted"><?= e(APP_NOM) ?> – généré le <?= date('d/m/Y à H:i') ?> – <?= count($donnees) ?> absence(s), <?= array_sum(array_column($donnees, 5)) ?> heure(s)</p>
  <table class="tableau">
    <thead><tr><?php foreach ($entetes as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead>
    <tbody><?php foreach ($donnees as $d): ?><tr><?php foreach ($d as $v): ?><td><?= e($v) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
  </table>
</div>
</body></html>
