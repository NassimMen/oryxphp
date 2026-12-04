<?php
declare(strict_types=1);
require __DIR__ . '/src/store.php';
require __DIR__ . '/src/domain.php';
$failed = 0;
function check(string $name, bool $ok): void { global $failed; $failed += $ok ? 0 : 1; echo ($ok ? 'OK   ' : 'FAIL ') . $name . PHP_EOL; }
$s = default_state();
check('conditions de base sans danger', heat_risk($s['env'])['level'] < 2);
$hot = array_replace($s['env'], ['air' => 47, 'core' => 38.7, 'hr' => 118]);
check('canicule = départ à reporter', heat_risk($hot)['level'] === 2);
check('eau pour 4 jours = 32 L', water_need(96) === 32);
check('paquetage vide refusé', count(sortie_issues($s)) >= count(KIT));
$s['kit'] = ['present' => array_fill(0, count(KIT), true), 'charge' => array_fill(0, 5, 100)];
check('paquetage complet accepté', sortie_issues($s) === []);
$s['mode'] = 'pied';
check('4 jours à pied refusés', sortie_issues($s) !== []);
$now = (float) time(); $s['last_activity'] = (int) $now - 400;
tick($s, $now);
check('inactivité => contrôle', $s['check'] !== null && $s['sos'] === null);
tick($s, $now + 60);
check('sans réponse => SOS', $s['sos'] !== null && $s['bot_mode'] === 'camp');
exit($failed ? 1 : 0);
