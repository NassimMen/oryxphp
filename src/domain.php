<?php
declare(strict_types=1);

const TASKS = [
    ['07:00', 'Bilan de santé du matin', 'Santé'],
    ['08:00', 'Nettoyage des panneaux solaires', 'Énergie'],
    ['09:00', 'Contrôle de l’éolienne', 'Énergie'],
    ['10:00', 'Inventaire de l’eau', 'Survie'],
    ['12:00', 'Prise de température et pouls', 'Santé'],
    ['15:00', 'Maintenance du système de survie', 'Survie'],
    ['16:00', 'Diagnostic du robot QrX16', 'Robot'],
    ['17:00', 'Protocole scientifique : prélèvements', 'Science'],
    ['18:00', 'Diagnostic CH2019 et ronde du camp', 'Sécurité'],
    ['21:00', 'Bilan de santé du soir', 'Santé'],
];

/* name, initial charge in % (null = not electric), drain per hour, connector */
const KIT = [
    ['Téléphone cockpit', 82, 0.6, 'USB-C'], ['Radio VHF', 45, 1.5, 'USB-C'],
    ['Balise de détresse', 96, 0.2, ''], ['GPS de secours', 70, 0.9, 'Micro-USB'],
    ['Lampe frontale', 100, 0.8, 'USB-C'], ['Panneau solaire pliable', null, 0, ''],
    ['Câbles USB-C et Micro-USB', null, 0, ''], ['Trousse de secours', null, 0, ''],
    ['Couverture de survie', null, 0, ''], ['Eau', null, 0, ''],
    ['Rations', null, 0, ''], ['Matériel scientifique', null, 0, ''],
];

const CHECK_SECONDS = 20;

function note(array &$s, string $text): void
{
    array_unshift($s['log'], date('d/m H:i') . ' · ' . $text);
    $s['log'] = array_slice($s['log'], 0, 30);
}

function raise_alert(array &$s, string $id, string $level, string $title, string $text): void
{
    if (isset($s['alerts'][$id]) || in_array($id, $s['acked'], true)) {
        return;
    }
    $s['alerts'][$id] = compact('level', 'title', 'text');
    note($s, 'ALERTE : ' . $title);
}

/** Wet-bulb temperature, Stull approximation. */
function wet_bulb(float $t, float $h): float
{
    return $t * atan(0.151977 * sqrt($h + 8.313659)) + atan($t + $h) - atan($h - 1.676331)
        + 0.00391838 * $h ** 1.5 * atan(0.023101 * $h) - 4.686035;
}

/** Indicative heat risk. Outdoor WBGT estimate with globe temperature = air + 12. */
function heat_risk(array $env): array
{
    $wbgt = 0.7 * wet_bulb($env['air'], $env['hum']) + 0.2 * ($env['air'] + 12) + 0.1 * $env['air'];
    $points = (int) ($wbgt >= 28) + (int) ($wbgt >= 31) + (int) ($env['core'] >= 38)
        + 2 * (int) ($env['core'] >= 38.5) + (int) ($env['hr'] >= 110);
    return ['wbgt' => $wbgt, 'level' => $points >= 4 ? 2 : ($points >= 2 ? 1 : 0)];
}

function water_need(int $hours): int
{
    return (int) ceil($hours <= 12 ? $hours * 0.75 : ceil($hours / 24) * 8);
}

function charge_need(float $drain, int $hours): int
{
    // After the first day, devices are duty-cycled and solar-assisted.
    $use = $drain * min($hours, 24) + $drain * max(0, $hours - 24) * 0.25;
    return (int) min(100, ceil($use + 20));
}

/** @return string[] reasons that forbid leaving camp */
function sortie_issues(array $s): array
{
    $issues = heat_risk($s['env'])['level'] === 2 ? ['Conditions thermiques dangereuses'] : [];
    $capacity = $s['mode'] === 'mule' ? 60 : 18;
    if (water_need($s['hours']) > $capacity) {
        $issues[] = water_need($s['hours']) . " L d’eau dépassent la charge possible ($capacity L)";
    }
    foreach (KIT as $i => [$name, $initial, $drain]) {
        if (empty($s['kit']['present'][$i])) {
            $issues[] = "$name : absent";
            continue;
        }
        if ($initial !== null) {
            $charge = $s['kit']['charge'][$i] ?? $initial;
            $min = charge_need($drain, $s['hours']);
            if ($charge < $min) {
                $issues[] = "$name : $charge % pour $min % requis";
            }
        }
    }
    return $issues;
}

function make_report(array &$s, string $reason): void
{
    $s['reports'][] = [
        'date' => date(DATE_ATOM), 'motif' => $reason,
        'position_km' => ['est' => round($s['me']['x'], 2), 'nord' => round($s['me']['y'], 2)],
        'environnement' => $s['env'], 'source_meteo' => $s['weather_source'],
        'reactions_ms' => array_slice($s['reactions'], -3),
        'inactif_s' => time() - $s['last_activity'],
        'taches_validees' => count($s['tasks']['done']),
    ];
    $s['reports'] = array_slice($s['reports'], -20);
}

function start_check(array &$s, string $reason, float $now): void
{
    if ($s['check'] !== null || $s['sos'] !== null) {
        return;
    }
    $show = $now + random_int(2, 4);
    $s['check'] = ['reason' => $reason, 'show_at' => $show, 'deadline' => $show + CHECK_SECONDS, 'shown' => null];
    note($s, 'Contrôle de vigilance : ' . $reason);
}

function trigger_sos(array &$s, string $reason): void
{
    $s['check'] = null;
    $s['sos'] = $reason;
    $s['bot_mode'] = 'camp';
    note($s, 'SOS : ' . $reason);
    make_report($s, 'SOS : ' . $reason);
}

function move_towards(array &$p, array $target, float $step): void
{
    $dx = $target['x'] - $p['x'];
    $dy = $target['y'] - $p['y'];
    $d = hypot($dx, $dy);
    if ($d <= $step) {
        $p = $target;
        return;
    }
    $p['x'] += $dx / $d * $step;
    $p['y'] += $dy / $d * $step;
}

/** Applies everything that happens with the passage of time. Called by web requests and by watchdog.php. */
function tick(array &$s, float $now): void
{
    if ($s['tasks']['day'] !== date('Y-m-d', (int) $now)) {
        $s['tasks'] = ['day' => date('Y-m-d', (int) $now), 'done' => []];
        $s['acked'] = [];
    }
    $step = min(600, max(0, $now - $s['moved_at'])) * 0.04;
    $s['moved_at'] = (int) $now;
    if ($step > 0 && in_array($s['bot_mode'], ['camp', 'heli'], true)) {
        move_towards($s['me'], $s['bot_mode'] === 'camp' ? ['x' => 0, 'y' => 0] : ['x' => -2.2, 'y' => -1.4], $step);
        $s['bot'] = $s['me'];
    }
    if ($s['check'] !== null && $now > $s['check']['deadline']) {
        trigger_sos($s, 'aucune réponse au contrôle de vigilance');
    } elseif ($now - $s['last_activity'] >= $s['idle']) {
        start_check($s, 'aucune activité détectée', $now);
    }
    if (heat_risk($s['env'])['level'] === 2) {
        raise_alert($s, 'heat', 'bad', 'Risque de coup de chaleur', 'Reportez la sortie. Mettez-vous à l’ombre et buvez.');
    }
    if ($s['camp']['water'] < 8) {
        raise_alert($s, 'water', 'warn', 'Réserve d’eau basse', 'Moins de 8 L au camp.');
    }
}

/** Real weather from Open-Meteo. Returns false when the service cannot be reached. */
function fetch_weather(array &$s): bool
{
    $url = 'https://api.open-meteo.com/v1/forecast?' . http_build_query([
        'latitude' => $s['origin']['lat'], 'longitude' => $s['origin']['lon'],
        'current' => 'temperature_2m,relative_humidity_2m,wind_speed_10m',
        'daily' => 'temperature_2m_max,wind_speed_10m_max', 'forecast_days' => 4, 'timezone' => 'auto',
    ]);
    $body = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 4]]));
    $j = $body === false ? null : json_decode($body, true);
    if (!isset($j['current']['temperature_2m'], $j['daily']['temperature_2m_max'])) {
        return false;
    }
    $s['env']['air'] = (float) $j['current']['temperature_2m'];
    $s['env']['hum'] = (float) $j['current']['relative_humidity_2m'];
    $s['env']['wind'] = (float) $j['current']['wind_speed_10m'];
    $s['forecast'] = [];
    foreach ($j['daily']['temperature_2m_max'] as $i => $max) {
        $s['forecast'][] = [$i ? "J+$i" : 'Auj.', (int) round($max), (int) round($j['daily']['wind_speed_10m_max'][$i])];
    }
    $s['weather_source'] = 'Open-Meteo, ' . date('H:i');
    return true;
}
