<?php
declare(strict_types=1);

foreach (['store', 'domain', 'actions', 'view', 'pages/cockpit', 'pages/carte', 'pages/taches', 'pages/sortie', 'pages/vigilance'] as $file) {
    require __DIR__ . "/../src/$file.php";
}
date_default_timezone_set('Africa/Tunis');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self'; form-action 'self'");

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($isPost && !hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
    http_response_code(403);
    exit('Session expirée. Rechargez la page puis recommencez.');
}

echo with_state(function (array &$s) use ($isPost): string {
    if (isset($_GET['photo']) && $s['photo']) {
        header('Content-Type: image/' . ($s['photo']['ext'] === 'png' ? 'png' : 'jpeg'));
        return (string) file_get_contents(DATA_DIR . '/photo.' . $s['photo']['ext']);
    }
    tick($s, microtime(true));
    if ($isPost) {
        // A human acted. Handle it first, then count it as activity.
        $next = handle_action($s, $_POST, $_FILES);
        $s['last_activity'] = time();
        tick($s, microtime(true));
        header('Location: ?p=' . (isset(PAGES[$next]) ? $next : 'cockpit'), true, 303);
        return '';
    }
    $page = (string) ($_GET['p'] ?? 'cockpit');
    $page = isset(PAGES[$page]) ? $page : 'cockpit';
    // Automatic refreshes must not count as signs of life.
    if (!isset($_GET['auto']) && $s['check'] === null) {
        $s['last_activity'] = time();
    }
    if ($s['sos'] !== null) {
        return document(sos_screen($s), 10, $page);
    }
    if ($s['check'] !== null) {
        [$body, $refresh] = check_screen($s);
        return document($body, $refresh, $page);
    }
    $untilCheck = max(1, $s['idle'] - (time() - $s['last_activity']) + 1);
    $refresh = $page === 'cockpit' ? min(15, $untilCheck) : $untilCheck;
    return document(layout($s, $page, ('page_' . $page)($s)), $refresh, $page);
});
