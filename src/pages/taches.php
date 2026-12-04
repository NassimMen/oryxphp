<?php
declare(strict_types=1);

function page_taches(array $s): string
{
    $done = $s['tasks']['done'];
    $h = '<div class="card"><h2>Protocoles du jour</h2><progress max="' . count(TASKS) . '" value="' . count($done) . '"></progress>'
        . '<small>' . count($done) . ' sur ' . count(TASKS) . ' validés. Remise à zéro chaque jour.</small></div><div class="card">';
    foreach (TASKS as $i => [$at, $name, $category]) {
        $ok = isset($done[$i]);
        $late = !$ok && $at < date('H:i');
        $status = $ok ? 'Fait à ' . $done[$i] : ($late ? 'En retard' : 'À venir');
        $h .= '<div class="item"><div>' . e($name) . "<br><small>$at · " . e($category) . '</small> <b class="' . ($ok ? 'ok' : ($late ? 'bad' : '')) . '">'
            . e($status) . '</b></div>' . button($ok ? 'Annuler' : 'Valider', 'task', $i, $ok ? '' : 'p') . '</div>';
    }
    $h .= '</div><div class="card"><h2>Journal de mission</h2>';
    foreach ($s['log'] ?: ['Aucune entrée.'] as $line) {
        $h .= '<div class="item">' . e($line) . '</div>';
    }
    return $h . '</div>';
}
