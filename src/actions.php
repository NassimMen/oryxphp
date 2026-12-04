<?php
declare(strict_types=1);

/** Handles one POST action and returns the page to redirect to. */
function handle_action(array &$s, array $post, array $files): string
{
    $do = (string) ($post['do'] ?? '');
    $arg = (string) ($post['arg'] ?? '');
    switch ($do) {
        case 'ack':
            if (isset($s['alerts'][$arg])) {
                note($s, 'Alerte acquittée : ' . $s['alerts'][$arg]['title']);
                unset($s['alerts'][$arg]);
                $s['acked'][] = $arg;
            }
            return (string) ($post['back'] ?? 'cockpit');
        case 'scenario':
            scenario($s, $arg);
            return 'cockpit';
        case 'weather':
            $_SESSION['flash'] = fetch_weather($s) ? 'Météo réelle chargée.' : 'Météo réelle inaccessible, valeurs conservées.';
            return 'cockpit';
        case 'position':
            $lat = filter_var($post['lat'] ?? null, FILTER_VALIDATE_FLOAT);
            $lon = filter_var($post['lon'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($lat === false || $lon === false || abs($lat) > 89 || abs($lon) > 180) {
                $_SESSION['flash'] = 'Coordonnées invalides. Exemple : -24.73 et 15.30.';
            } else {
                $s['origin'] = ['lat' => $lat, 'lon' => $lon];
                note($s, 'Position du camp mise à jour');
            }
            return 'carte';
        case 'robot':
            if (in_array($arg, ['suit', 'stop', 'camp', 'heli'], true)) {
                $s['bot_mode'] = $arg;
                note($s, 'Nouvel ordre pour QrX16 : ' . $arg);
            }
            return 'carte';
        case 'photo':
            $_SESSION['flash'] = save_photo($s, $files['photo'] ?? null);
            return 'carte';
        case 'task':
            $i = (int) $arg;
            if (isset(TASKS[$i])) {
                if (isset($s['tasks']['done'][$i])) {
                    unset($s['tasks']['done'][$i]);
                    note($s, 'Validation annulée : ' . TASKS[$i][1]);
                } else {
                    $s['tasks']['done'][$i] = date('H:i');
                    note($s, 'Tâche validée : ' . TASKS[$i][1]);
                }
            }
            return 'taches';
        case 'plan':
            $hours = (int) ($post['hours'] ?? 0);
            if (in_array($hours, [4, 12, 48, 96], true)) {
                $s['hours'] = $hours;
            }
            $s['mode'] = ($post['mode'] ?? '') === 'pied' ? 'pied' : 'mule';
            return 'sortie';
        case 'item':
            if (isset(KIT[(int) $arg])) {
                $s['kit']['present'][(int) $arg] = empty($s['kit']['present'][(int) $arg]);
            }
            return 'sortie';
        case 'charge':
            if (isset(KIT[(int) $arg])) {
                $s['kit']['charge'][(int) $arg] = 100;
                note($s, KIT[(int) $arg][0] . ' rechargé');
            }
            return 'sortie';
        case 'scan':
            foreach (array_keys(KIT) as $i) {
                $s['kit']['present'][$i] = true;
            }
            note($s, 'Paquetage vérifié (lecture RFID simulée)');
            return 'sortie';
        case 'idle':
            if (in_array((int) $arg, [20, 300, 900], true)) {
                $s['idle'] = (int) $arg;
            }
            return 'vigilance';
        case 'test':
            start_check($s, 'test lancé par vous', microtime(true));
            return 'vigilance';
        case 'present':
            if ($s['check'] !== null && $s['check']['shown'] !== null) {
                $ms = (int) round((microtime(true) - $s['check']['shown']) * 1000);
                $s['reactions'] = array_slice([...$s['reactions'], $ms], -10);
                $s['check'] = null;
                note($s, "Vigilance confirmée, réaction $ms ms");
            }
            return 'vigilance';
        case 'sos':
            trigger_sos($s, 'déclenché manuellement');
            return 'cockpit';
        case 'cancel_sos':
            $s['sos'] = null;
            $s['bot_mode'] = 'suit';
            note($s, 'SOS annulé');
            return 'cockpit';
        case 'report':
            make_report($s, 'rapport demandé');
            return 'vigilance';
    }
    return 'cockpit';
}

function scenario(array &$s, string $name): void
{
    // A new scenario must be able to raise its alert again.
    $s['acked'] = array_values(array_diff($s['acked'], [$name]));
    switch ($name) {
        case 'snake':
            $s['snake'] = ['x' => 0.15, 'y' => 0.2];
            raise_alert($s, 'snake', 'bad', 'Serpent près du camp', 'CH2019 signale un serpent à 250 m au nord-est. N’approchez pas.');
            break;
        case 'storm':
            $s['env']['wind'] = 64.0;
            raise_alert($s, 'storm', 'warn', 'Orage imminent', 'Rafales à 64 km/h. Arrimez les panneaux et sécurisez l’éolienne.');
            break;
        case 'heat':
            $s['env'] = array_replace($s['env'], ['air' => 47.0, 'core' => 38.7, 'hr' => 118]);
            break;
        case 'fall':
            start_check($s, 'choc violent signalé, possible chute (simulation)', microtime(true));
            break;
        case 'reset':
            $s = default_state();
            break;
    }
}

function save_photo(array &$s, ?array $file): string
{
    if ($file === null || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2_000_000) {
        return 'Envoi impossible. Choisissez une image de moins de 2 Mo.';
    }
    $info = @getimagesize($file['tmp_name']);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'][$info[2] ?? 0] ?? null;
    if ($ext === null) {
        return 'Format refusé : seuls JPEG et PNG sont acceptés.';
    }
    if (!move_uploaded_file($file['tmp_name'], DATA_DIR . "/photo.$ext")) {
        return 'La photo n’a pas pu être enregistrée.';
    }
    $s['photo'] = ['ext' => $ext, 'at' => date('d/m H:i')];
    note($s, 'Photo de terrain ajoutée');
    return 'Photo enregistrée.';
}
