<?php
// Keeps the vigilance watch running even when the browser is closed.
// Usage: php watchdog.php   (loops every 5 seconds)
declare(strict_types=1);
require __DIR__ . '/src/store.php';
require __DIR__ . '/src/domain.php';
date_default_timezone_set('Africa/Tunis');
while (true) {
    echo with_state(function (array &$s): string {
        tick($s, microtime(true));
        return date('H:i:s') . ($s['sos'] ? ' SOS : ' . $s['sos'] : ($s['check'] ? ' contrôle en cours' : ' ok')) . PHP_EOL;
    });
    sleep(5);
}
