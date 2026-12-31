<?php
/**
 * Composants d'interface SIJILI : icônes, logo, bannière, cartes KPI et graphiques en SVG
 * (aucune bibliothèque externe, tout est généré côté serveur).
 */

/** Icône SVG (trait). */
function icone(string $nom, string $classe = 'ico'): string {
    $p = [
        'accueil'     => '<path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 10v10h13V10"/><path d="M10 20v-5h4v5"/>',
        'utilisateurs'=> '<circle cx="9" cy="8" r="3.2"/><path d="M3 19c.6-3.3 3-5 6-5s5.4 1.7 6 5"/><circle cx="17" cy="9" r="2.6"/><path d="M16 14.2c2.6 0 4.4 1.5 5 4.3"/>',
        'etudiant'    => '<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v4.5c0 1.5 2.7 3 6 3s6-1.5 6-3V11"/><path d="M22 9v5"/>',
        'employe'     => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5h6v2"/><path d="M3 12h18"/>',
        'calendrier'  => '<rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M3.5 9.5h17M8 3v4M16 3v4"/><path d="M8 13h2M12 13h2M16 13h1M8 16.5h2M12 16.5h2"/>',
        'cal_plus'    => '<rect x="3.5" y="5" width="13" height="15.5" rx="2"/><path d="M3.5 9.5h13M7.5 3v4M12.5 3v4"/><path d="M19 13v6M16 16h6"/>',
        'fichier'     => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4"/><path d="M9 12h6M9 15.5h6M9 9h3"/>',
        'stats'       => '<path d="M4 20V11M10 20V6M16 20v-7M21 20H3"/>',
        'export'      => '<path d="M12 4v11M7.5 10.5 12 15l4.5-4.5"/><path d="M4 19.5h16"/>',
        'sortie'      => '<path d="M14 4H5v16h9"/><path d="M10 12h10M16.5 8.5 20 12l-3.5 3.5"/>',
        'check'       => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'alerte'      => '<path d="M12 4 2.8 20h18.4z"/><path d="M12 10v4.5M12 17.4v.1"/>',
        'sablier'     => '<path d="M7 3h10M7 21h10"/><path d="M8 3c0 5 8 5 8 9s-8 4-8 9M16 3c0 5-8 5-8 9s8 4 8 9"/>',
        'historique'  => '<path d="M4 12a8 8 0 1 0 2.4-5.7"/><path d="M4 4v4h4"/><path d="M12 8v4.5l3 2"/>',
        'eclair'      => '<path d="M13 2 4.5 13.5H11L10 22l8.5-11.5H12z"/>',
        'cloche'      => '<path d="M6 16.5V11a6 6 0 0 1 12 0v5.5l1.5 1.5h-15z"/><path d="M10 20.5a2 2 0 0 0 4 0"/>',
        'enfants'     => '<circle cx="8" cy="8.5" r="2.8"/><path d="M3.5 18.5c.5-2.8 2.2-4.3 4.5-4.3s4 1.5 4.5 4.3"/><circle cx="16.5" cy="10" r="2.3"/><path d="M13.6 18.5c.4-2.2 1.5-3.4 2.9-3.4s2.6 1.2 3 3.4"/>',
        'oeil'        => '<path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'idee'        => '<path d="M9 18h6M10 21h4"/><path d="M8.5 14.5A6 6 0 1 1 15.5 14.5c-.8.7-1.5 1.6-1.5 2.5h-4c0-.9-.7-1.8-1.5-2.5z"/>',
        'plus'        => '<path d="M12 5v14M5 12h14"/>',
        'cadenas'     => '<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/>',
    ][$nom] ?? '';
    return '<svg class="' . $classe . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/** Étoile décorative (pentagramme). */
function etoile(string $couleur = '#c1272d', int $taille = 30): string {
    return '<svg width="' . $taille . '" height="' . $taille . '" viewBox="0 0 100 100" aria-hidden="true"><path d="M50 8 61 42H96L67.5 63 78.5 97 50 76 21.5 97 32.5 63 4 42H39z" fill="none" stroke="' . $couleur . '" stroke-width="7" stroke-linejoin="round"/></svg>';
}

/** Logo SIJILI : arc vert, étudiant diplômé, calendrier et horloge. */
function logo_sijili(int $largeur = 150): string {
    return '<svg class="logo-svg" width="' . $largeur . '" viewBox="0 0 160 112" aria-label="SIJILI">
      <path d="M30 70V44c0-20 22-30 50-30s50 10 50 30v26" fill="none" stroke="#0b6b3a" stroke-width="7" stroke-linecap="round"/>
      <path d="M80 2l3.2 6.6 7.2.9-5.3 5 1.4 7.1L80 18.2l-6.5 3.4 1.4-7.1-5.3-5 7.2-.9z" fill="none" stroke="#0b6b3a" stroke-width="2.4" stroke-linejoin="round"/>
      <path d="M44 40l22-9 22 9-22 9z" fill="#0b6b3a"/><path d="M84 41v9" stroke="#0b6b3a" stroke-width="2.5"/>
      <circle cx="66" cy="56" r="10" fill="#0b6b3a"/><path d="M48 84c2-12 9-17 18-17s16 5 18 17z" fill="#0b6b3a"/>
      <rect x="90" y="44" width="28" height="26" rx="4" fill="#fff" stroke="#0b6b3a" stroke-width="3"/><path d="M90 52h28M97 40v7M111 40v7" stroke="#0b6b3a" stroke-width="3"/>
      <path d="M96 58h4M104 58h4M112 58h2M96 64h4M104 64h4" stroke="#0b6b3a" stroke-width="2.6"/>
      <circle cx="120" cy="74" r="11" fill="#fff" stroke="#0b6b3a" stroke-width="3"/><path d="M120 68v6.5l4 2.5" stroke="#0b6b3a" stroke-width="2.6" fill="none" stroke-linecap="round"/>
      <path d="M22 92c30-14 86-14 116 0" fill="none" stroke="#c1272d" stroke-width="6" stroke-linecap="round"/>
    </svg>';
}

/** Silhouette décorative (minaret, porte, palmiers) en bas de la barre latérale. */
function silhouette_ville(): string {
    return '<svg class="silhouette" viewBox="0 0 260 120" preserveAspectRatio="xMidYMax meet" aria-hidden="true"><g fill="rgba(255,255,255,.10)">
      <rect x="96" y="22" width="24" height="98"/><rect x="100" y="8" width="16" height="16"/><path d="M104 0h8v8h-8z"/>
      <path d="M136 120V78a16 16 0 0 1 32 0v42z"/><rect x="128" y="70" width="48" height="50" fill="none"/>
      <path d="M128 120V72h48v48h-8V82a12 12 0 0 0-32 0v38z"/>
      <path d="M30 120c2-30 6-44 12-52M42 68c-10-6-22-4-30 2M42 68c-4-10-14-16-26-16M42 68c8-8 20-10 30-6M42 68c2-10 10-18 22-20"/>
      <path d="M216 120c2-28 5-40 10-48M226 72c-9-5-19-3-26 2M226 72c-3-9-12-14-22-14M226 72c7-7 17-8 26-5M226 72c2-9 9-16 19-17"/>
      <path d="M0 120c40-18 90-22 130-16s90 4 130-6v22z"/></g>
      <g stroke="rgba(255,255,255,.10)" stroke-width="5" fill="none" stroke-linecap="round">
      <path d="M42 120c1-26 4-40 10-50M42 70c-9-6-21-5-29 1M42 70c-4-10-14-15-25-15M42 70c8-8 19-9 29-5M42 70c2-10 10-17 21-19"/></g></svg>';
}

/** Bannière d'accueil : vagues vert/rouge et façade d'établissement dessinée. */
function banniere(string $titre, string $sous_titre): string {
    return '<section class="banniere">
      <svg class="vagues" viewBox="0 0 1200 220" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 0h70C40 70 60 150 150 220H0z" fill="#0b6b3a"/><path d="M0 70c30 40 60 100 118 150H92C50 180 20 130 0 110z" fill="#c1272d"/>
        <path d="M1200 120c-70 40-140 75-230 100h230z" fill="#0b6b3a"/><path d="M1200 150c-80 32-150 55-250 70h40c80-10 150-28 210-50z" fill="#c1272d"/>
      </svg>
      <div class="banniere-texte"><h1>' . e($titre) . '</h1><p>' . e($sous_titre) . '</p><div class="soulignement"><span></span><span></span></div></div>
      <svg class="facade" viewBox="0 0 420 200" aria-hidden="true">
        <defs><linearGradient id="ciel" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#e8f3ff"/><stop offset="1" stop-color="#fff"/></linearGradient></defs>
        
        <rect x="70" y="70" width="290" height="110" rx="4" fill="#ecd7bd"/><rect x="70" y="62" width="290" height="12" fill="#e2c7a6"/>
        <rect x="170" y="40" width="90" height="140" rx="3" fill="#e9cfae"/><rect x="170" y="32" width="90" height="10" fill="#dcbc96"/>
        <path d="M200 180v-34a15 15 0 0 1 30 0v34z" fill="#0b6b3a" opacity=".85"/>
        <g fill="#7ba7c9" opacity=".9">' . implode('', array_map(fn($x) => '<rect x="' . $x . '" y="90" width="18" height="24" rx="2"/><rect x="' . $x . '" y="132" width="18" height="24" rx="2"/>', [84, 110, 136, 274, 300, 326])) . '
          <rect x="184" y="58" width="16" height="22" rx="2"/><rect x="207" y="58" width="16" height="22" rx="2"/><rect x="230" y="58" width="16" height="22" rx="2"/>
          <rect x="184" y="96" width="16" height="22" rx="2"/><rect x="230" y="96" width="16" height="22" rx="2"/></g>
        <path d="M262 32V2" stroke="#8a8a8a" stroke-width="2"/><path d="M262 3h26v16h-26z" fill="#c1272d"/><path d="m275 7 1.6 4.8h5l-4 2.9 1.5 4.7-4.1-2.9-4.1 2.9 1.5-4.7-4-2.9h5z" fill="none" stroke="#0b6b3a" stroke-width="1"/>
        <g fill="#2f7d3b">' . implode('', array_map(fn($x) => '<ellipse cx="' . ($x + 6) . '" cy="134" rx="20" ry="7" transform="rotate(-18 ' . ($x + 6) . ' 134)"/><ellipse cx="' . ($x + 6) . '" cy="134" rx="20" ry="7" transform="rotate(22 ' . ($x + 6) . ' 134)"/><ellipse cx="' . ($x + 6) . '" cy="130" rx="6" ry="16"/>', [30, 386])) . '</g>
        <g stroke="#6b4f2a" stroke-width="4" fill="none">' . implode('', array_map(fn($x) => '<path d="M' . ($x + 6) . ' 182c-1-22 0-36 0-48"/>', [30, 386])) . '</g>
        <rect x="0" y="178" width="420" height="22" fill="#cfe6c8"/>
        <ellipse cx="120" cy="180" rx="40" ry="10" fill="#3f8f4e"/><ellipse cx="320" cy="180" rx="44" ry="11" fill="#3f8f4e"/>
      </svg>
    </section>';
}

/** Carte indicateur (KPI). */
function carte_kpi(string $icone, string $couleur, string $libelle, $valeur, string $note = ''): string {
    return '<div class="kpi-carte kpi-' . $couleur . '"><div class="kpi-icone">' . icone($icone) . '</div>
      <div class="kpi-corps"><div class="kpi-libelle">' . e($libelle) . '</div><div class="kpi-valeur">' . e((string)$valeur) . '</div>'
      . ($note !== '' ? '<div class="kpi-note">' . e($note) . '</div>' : '') . '</div>
      <div class="kpi-filigrane">' . icone($icone) . '</div></div>';
}

/**
 * Anneau (donut) : $parts = [[libellé, valeur, couleur], ...].
 * $centre = [grand texte, petit texte].
 */
function donut(array $parts, array $centre, int $taille = 180): string {
    $total = array_sum(array_column($parts, 1));
    $r = 15.9155; $off = 25; $arcs = '';
    foreach ($parts as [$lib, $v, $c]) {
        if ($total <= 0 || $v <= 0) continue;
        $pct = $v * 100 / $total;
        $arcs .= '<circle cx="21" cy="21" r="' . $r . '" fill="none" stroke="' . $c . '" stroke-width="5.2" stroke-dasharray="' . round($pct, 3) . ' ' . round(100 - $pct, 3) . '" stroke-dashoffset="' . round($off, 3) . '"><title>' . e($lib) . ' : ' . e((string)$v) . '</title></circle>';
        $off -= $pct;
    }
    if ($arcs === '') $arcs = '<circle cx="21" cy="21" r="' . $r . '" fill="none" stroke="#e5e7eb" stroke-width="5.2"/>';
    return '<svg class="donut" width="' . $taille . '" height="' . $taille . '" viewBox="0 0 42 42" role="img" aria-label="' . e($centre[0] . ' ' . $centre[1]) . '">'
        . '<circle cx="21" cy="21" r="' . $r . '" fill="none" stroke="#f1f3f5" stroke-width="5.2"/>' . $arcs
        . '<text x="21" y="21" text-anchor="middle" class="donut-grand">' . e($centre[0]) . '</text><text x="21" y="26.5" text-anchor="middle" class="donut-petit">' . e($centre[1]) . '</text></svg>';
}

/** Légende d'un donut, avec valeur et pourcentage. */
function legende(array $parts, bool $avec_valeur = false): string {
    $total = array_sum(array_column($parts, 1)) ?: 1;
    $h = '<ul class="legende">';
    foreach ($parts as [$lib, $v, $c]) {
        $pct = round($v * 100 / $total);
        $h .= '<li><span class="puce" style="background:' . $c . '"></span><span class="leg-lib">' . e($lib) . '</span><b>' . ($avec_valeur ? e((string)$v) . ' (' . $pct . ' %)' : $pct . ' %') . '</b></li>';
    }
    return $h . '</ul>';
}

/** Histogramme groupé : $series = [nom => [couleur, [valeurs]]], $etiquettes = libellés de l'axe X. */
function histogramme(array $etiquettes, array $series): string {
    $max = 1;
    foreach ($series as [, $vals]) $max = max($max, ...array_map('floatval', $vals ?: [0]));
    $pas = $max <= 5 ? 1 : ($max <= 10 ? 2 : ($max <= 25 ? 5 : ($max <= 50 ? 10 : 20)));
    $haut = (int)(ceil($max / $pas) * $pas);
    $W = 520; $H = 230; $g = 40; $b = 30; $zone = $H - $b - 14; $n = count($etiquettes); $larg = ($W - $g - 10) / max(1, $n);
    $ns = count($series); $bw = min(26, ($larg - 16) / max(1, $ns));
    $s = '<svg class="histo" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="Absences par mois">';
    for ($v = 0; $v <= $haut; $v += $pas) {
        $y = 14 + $zone - $v / $haut * $zone;
        $s .= '<line x1="' . $g . '" x2="' . ($W - 6) . '" y1="' . $y . '" y2="' . $y . '" class="grille-l"/><text x="' . ($g - 8) . '" y="' . ($y + 4) . '" text-anchor="end" class="axe">' . $v . '</text>';
    }
    foreach ($etiquettes as $i => $lab) {
        $x0 = $g + $i * $larg + ($larg - $bw * $ns - 4 * ($ns - 1)) / 2; $j = 0;
        foreach ($series as $nom => [$c, $vals]) {
            $v = (float)($vals[$i] ?? 0); $h = $v / $haut * $zone;
            $s .= '<rect x="' . round($x0 + $j * ($bw + 4), 1) . '" y="' . round(14 + $zone - $h, 1) . '" width="' . round($bw, 1) . '" height="' . round(max($h, 0), 1) . '" rx="3" fill="' . $c . '"><title>' . e($nom) . ' – ' . e($lab) . ' : ' . $v . '</title></rect>';
            $j++;
        }
        $s .= '<text x="' . round($g + $i * $larg + $larg / 2, 1) . '" y="' . ($H - 8) . '" text-anchor="middle" class="axe-x">' . e($lab) . '</text>';
    }
    return $s . '<line x1="' . $g . '" x2="' . ($W - 6) . '" y1="' . (14 + $zone) . '" y2="' . (14 + $zone) . '" class="axe-l"/></svg>';
}

/** Tuile d'action rapide. */
function action_rapide(string $href, string $icone, string $texte, string $couleur): string {
    return '<a class="action-tuile tuile-' . $couleur . '" href="' . e($href) . '">' . icone($icone) . '<span>' . e($texte) . '</span></a>';
}

/** Mois en français abrégés. */
const MOIS_FR = ['01' => 'Jan', '02' => 'Fév', '03' => 'Mar', '04' => 'Avr', '05' => 'Mai', '06' => 'Juin', '07' => 'Juil', '08' => 'Août', '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Déc'];
