<?php
declare(strict_types=1);

function page_sortie(array $s): string
{
    $option = fn($value, $label, $current) => '<option value="' . $value . '"' . ($value === $current ? ' selected' : '') . ">$label</option>";
    $h = '<div class="card"><h2>Préparer la sortie</h2><form method="post" class="row">' . csrf_field('plan') . '<select name="hours" aria-label="Durée">';
    foreach ([4 => '4 heures', 12 => '12 heures', 48 => '2 jours', 96 => '4 jours'] as $v => $label) {
        $h .= $option($v, $label, $s['hours']);
    }
    $h .= '</select><select name="mode" aria-label="Mode">' . $option('mule', 'Avec QrX16', $s['mode']) . $option('pied', 'À pied seul', $s['mode'])
        . '</select><button>Calculer</button></form><p>Besoin : ' . water_need($s['hours']) . ' L d’eau, ' . (int) ceil($s['hours'] / 24) * 3 . ' rations.</p>'
        . button('Vérifier tout le paquetage (RFID simulé)', 'scan', '', 'p') . '</div>';

    $issues = sortie_issues($s);
    $h .= $issues
        ? '<div class="card verdict bad"><strong>Ne pas partir</strong><p>' . count($issues) . ' point(s) à régler. ' . e(implode(' ; ', array_slice($issues, 0, 3))) . (count($issues) > 3 ? '…' : '') . '</p></div>'
        : '<div class="card verdict ok"><strong>Prêt à partir</strong><p>Paquetage complet, chargé et adapté à la durée.</p></div>';

    $h .= '<div class="card">';
    foreach (KIT as $i => [$name, $initial, $drain, $connector]) {
        $present = !empty($s['kit']['present'][$i]);
        $info = '';
        $low = false;
        if ($initial !== null) {
            $charge = $s['kit']['charge'][$i] ?? $initial;
            $min = charge_need($drain, $s['hours']);
            $low = $charge < $min;
            $info = "$charge % (minimum $min %)" . ($connector ? " · $connector" : '');
        }
        [$class, $status] = !$present ? ['', 'Absent'] : ($low ? ['bad', 'À charger'] : ['ok', 'Prêt']);
        $h .= '<div class="item"><div>' . e($name) . '<br><small>' . e($info) . "</small> <b class=\"$class\">$status</b></div>"
            . ($low && $present ? button('Rechargé', 'charge', $i) : '')
            . button($present ? 'Retirer' : 'Ajouter', 'item', $i) . '</div>';
    }
    return $h . '</div>';
}
