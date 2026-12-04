<?php
declare(strict_types=1);

const DATA_DIR = __DIR__ . '/../data';

function default_state(): array
{
    return [
        'env' => ['air' => 41.0, 'hum' => 12.0, 'wind' => 18.0, 'hr' => 92, 'core' => 37.6],
        'camp' => ['water' => 14.0, 'solar' => 76, 'wind_turbine' => 34, 'battery' => 68],
        'weather_source' => 'simulation',
        'forecast' => [['Auj.', 43, 22], ['J+1', 45, 31], ['J+2', 41, 48], ['J+3', 38, 19]],
        'origin' => ['lat' => -24.73, 'lon' => 15.30],
        'me' => ['x' => 1.5, 'y' => 1.1], 'bot' => ['x' => 1.3, 'y' => 0.9],
        'bot_mode' => 'suit', 'moved_at' => time(), 'snake' => null,
        'alerts' => [], 'acked' => [], 'log' => [],
        'tasks' => ['day' => date('Y-m-d'), 'done' => []],
        'kit' => ['present' => [], 'charge' => []], 'hours' => 96, 'mode' => 'mule',
        'last_activity' => time(), 'idle' => 300, 'check' => null, 'sos' => null,
        'reactions' => [], 'reports' => [], 'photo' => null,
    ];
}

/** Runs $work on the state while holding an exclusive lock, then saves it. */
function with_state(callable $work): mixed
{
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0770, true);
    }
    $file = fopen(DATA_DIR . '/state.json', 'c+');
    if ($file === false || !flock($file, LOCK_EX)) {
        throw new RuntimeException('Impossible d’ouvrir le fichier de données.');
    }
    try {
        $saved = json_decode((string) stream_get_contents($file), true);
        $state = array_replace(default_state(), is_array($saved) ? $saved : []);
        $result = $work($state);
        $json = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        ftruncate($file, 0);
        rewind($file);
        fwrite($file, (string) $json);
        return $result;
    } finally {
        flock($file, LOCK_UN);
        fclose($file);
    }
}
