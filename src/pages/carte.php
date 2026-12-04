<?php
declare(strict_types=1);

function page_carte(array $s): string
{
    // Coordinates are in km from camp. SVG y grows downwards, hence the sign flip.
    $px = fn(array $p) => [round(($p['x'] + 3.2) * 56, 1), round((3.8 - $p['y']) * 56, 1)];
    $svg = '<svg viewBox="0 0 520 340" role="img" aria-label="Carte du camp et de l’itinéraire">';
    for ($x = 11; $x < 520; $x += 56) {
        $svg .= "<line x1=\"$x\" y1=\"0\" x2=\"$x\" y2=\"340\" stroke=\"gray\" opacity=\".25\"/>";
    }
    for ($y = 45; $y < 340; $y += 56) {
        $svg .= "<line x1=\"0\" y1=\"$y\" x2=\"520\" y2=\"$y\" stroke=\"gray\" opacity=\".25\"/>";
    }
    $route = [['x' => 0, 'y' => 0], ['x' => 1.5, 'y' => 1.1], ['x' => 3.4, 'y' => 0.8], ['x' => 4.6, 'y' => 2.9]];
    $svg .= '<polyline fill="none" stroke="#4a76e8" stroke-width="3" stroke-dasharray="8 6" points="'
        . implode(' ', array_map(fn($p) => implode(',', $px($p)), $route)) . '"/>';
    $points = [
        ['Camp', ['x' => 0, 'y' => 0], '#888', 7, 22], ['Hélisurface', ['x' => -2.2, 'y' => -1.4], '#1c9c63', 7, -8],
        ['Objectif', $route[3], '#4a76e8', 7, -8], ['Moi', $s['me'], '#4a76e8', 10, -10], ['QrX16', $s['bot'], '#e69100', 6, 22],
    ];
    if ($s['snake']) {
        $points[] = ['Serpent', $s['snake'], '#d62839', 7, -8];
    }
    foreach ($points as [$name, $p, $color, $radius, $dy]) {
        [$x, $y] = $px($p);
        $svg .= "<circle cx=\"$x\" cy=\"$y\" r=\"$radius\" fill=\"$color\"/><text x=\"" . ($x + 8) . '" y="' . ($y + $dy) . "\">$name</text>";
    }
    $svg .= '</svg>';

    $lat = $s['origin']['lat'] + $s['me']['y'] / 111;
    $lon = $s['origin']['lon'] + $s['me']['x'] / (111 * cos(deg2rad($s['origin']['lat'])));
    $bearing = fmod(rad2deg(atan2(-$s['me']['x'], -$s['me']['y'])) + 360, 360);
    $h = '<div class="card"><h2>Position et itinéraire</h2>' . $svg . '<small>Grille : 1 km, nord en haut. Position simulée.</small><p>'
        . sprintf('%.5f, %.5f. Camp à %.2f km, cap %d°.', $lat, $lon, hypot($s['me']['x'], $s['me']['y']), $bearing)
        . '</p><form method="post" class="row">' . csrf_field('position')
        . '<input name="lat" inputmode="decimal" size="9" aria-label="Latitude du camp" value="' . e($s['origin']['lat']) . '">'
        . '<input name="lon" inputmode="decimal" size="9" aria-label="Longitude du camp" value="' . e($s['origin']['lon']) . '">'
        . '<button>Placer le camp</button></form></div>';

    $modes = ['suit' => 'Me suivre', 'stop' => 'Arrêter', 'camp' => 'Me ramener au camp', 'heli' => 'Vers l’hélisurface'];
    $h .= '<div class="card"><h2>Robot QrX16 (simulé)</h2><p>Ordre en cours : <b>' . e($modes[$s['bot_mode']]) . '</b></p><div class="row">';
    foreach ($modes as $key => $label) {
        $h .= button($label, 'robot', $key, $key === 'camp' ? 'p' : '');
    }
    $h .= '</div></div><div class="card"><h2>Photo de terrain</h2><form method="post" enctype="multipart/form-data" class="row">' . csrf_field('photo')
        . '<input type="file" name="photo" accept="image/jpeg,image/png" capture="environment" required><button>Enregistrer</button></form>';
    if ($s['photo']) {
        $h .= '<p><img src="?photo=1" alt="Dernière photo de terrain"><small>Ajoutée le ' . e($s['photo']['at']) . '</small></p>';
    }
    return $h . '</div>';
}
