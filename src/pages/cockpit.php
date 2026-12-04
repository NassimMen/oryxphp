<?php
declare(strict_types=1);

function page_cockpit(array $s): string
{
    $r = heat_risk($s['env']);
    $class = ['ok', 'warn', 'bad'][$r['level']];
    [$title, $advice] = [
        ['Conditions acceptables', 'Hydratation régulière, prochain contrôle dans 1 h.'],
        ['Prudence : forte chaleur', 'Buvez maintenant, limitez l’effort, restez à l’ombre entre 11 h et 16 h.'],
        ['Départ à reporter', 'Risque de coup de chaleur. Ombre, eau, repos et contact avec le QG.'],
    ][$r['level']];
    $h = "<div class=\"card verdict $class\"><strong>$title</strong><p>$advice</p></div><div class=\"grid\">";
    $env = $s['env'];
    $gauges = [
        'Air' => round($env['air']) . '°', 'Sol (estimé)' => round($env['air'] + 23) . '°', 'Humidité' => round($env['hum']) . '%',
        'Vent km/h' => round($env['wind']), 'Pouls bpm' => $env['hr'], 'Corps' => number_format($env['core'], 1) . '°',
        'WBGT estimé' => number_format($r['wbgt'], 1) . '°', 'Eau (L)' => number_format($s['camp']['water'], 1), 'Batterie' => $s['camp']['battery'] . '%',
    ];
    foreach ($gauges as $label => $value) {
        $h .= '<div class="g"><span>' . e($label) . '</span><b>' . e($value) . '</b></div>';
    }
    $h .= '</div><div class="card"><h2>Prévisions</h2><div class="fc">';
    foreach ($s['forecast'] as [$day, $max, $wind]) {
        $h .= '<div><small>' . e($day) . '</small><b>' . e($max) . '°</b><small>' . e($wind) . ' km/h</small></div>';
    }
    $h .= '</div><div class="row">' . button('Charger la météo réelle', 'weather') . '<small>Source : ' . e($s['weather_source']) . '</small></div></div>';
    $h .= '<div class="card"><h2>Camp : eau et énergie</h2>';
    $camp = ['Panneaux solaires' => $s['camp']['solar'], 'Éolienne' => $s['camp']['wind_turbine'], 'Batterie' => $s['camp']['battery'], 'Réserve d’eau (20 L)' => $s['camp']['water'] * 5];
    foreach ($camp as $label => $pct) {
        $h .= '<label>' . e($label) . ' <b>' . round($pct) . ' %</b><progress max="100" value="' . e($pct) . '"></progress></label>';
    }
    $h .= '</div><div class="card"><h2>Scénarios de démonstration</h2><div class="row">';
    foreach (['snake' => 'Serpent détecté', 'storm' => 'Orage imminent', 'heat' => 'Canicule', 'fall' => 'Chute', 'reset' => 'Réinitialiser'] as $key => $label) {
        $h .= button($label, 'scenario', $key);
    }
    return $h . '</div></div>';
}
