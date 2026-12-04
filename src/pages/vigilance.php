<?php
declare(strict_types=1);

function page_vigilance(array $s): string
{
    $last = $s['reactions'] ? $s['reactions'][count($s['reactions']) - 1] : null;
    $score = (int) max(0, min(100, 100 - ($last ? max(0, $last - 1500) / 40 : 0) - heat_risk($s['env'])['level'] * 12));
    $class = $score < 50 ? 'bad' : ($score < 75 ? 'warn' : 'ok');
    $h = "<div class=\"card verdict $class\"><strong>Vigilance $score / 100</strong><p>" . ($last ? "Dernière réaction : $last ms." : 'Aucun test de réflexe pour le moment.')
        . ' Indice indicatif, sans valeur médicale.</p></div>';
    $h .= '<div class="card"><h2>Surveillance automatique</h2>' . button('Tester mes réflexes', 'test', '', 'p')
        . '<p>Sans activité pendant ' . ($s['idle'] < 60 ? $s['idle'] . ' s' : $s['idle'] / 60 . ' min') . ', un contrôle se lance. Sans réponse en ' . CHECK_SECONDS . ' s, le SOS se déclenche.</p><div class="row">';
    foreach ([20 => '20 s (démo)', 300 => '5 min', 900 => '15 min'] as $v => $label) {
        $h .= button($label, 'idle', $v, $s['idle'] === $v ? 'p' : '');
    }
    $h .= '</div></div><div class="card"><h2>Rapport au QG « Star Command »</h2><p>' . count($s['reports'])
        . ' rapport(s) en file. La liaison satellite n’est pas branchée dans ce prototype.</p>' . button('Préparer un rapport', 'report');
    if ($s['reports']) {
        $h .= '<pre>' . e((string) json_encode($s['reports'][count($s['reports']) - 1], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) . '</pre>';
    }
    return $h . '</div>';
}
