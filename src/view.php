<?php
declare(strict_types=1);

const PAGES = ['cockpit' => 'Cockpit', 'carte' => 'Carte', 'taches' => 'Tâches', 'sortie' => 'Sortie', 'vigilance' => 'Vigilance'];

function e(string|int|float $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

/** A form holding a single button: how every action works without JavaScript. */
function button(string $label, string $do, string|int $arg = '', string $class = '', string $back = ''): string
{
    return '<form method="post"><input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'
        . '<input type="hidden" name="do" value="' . e($do) . '"><input type="hidden" name="arg" value="' . e($arg) . '">'
        . '<input type="hidden" name="back" value="' . e($back) . '">'
        . '<button class="' . e($class) . '">' . e($label) . '</button></form>';
}

function csrf_field(string $do): string
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '"><input type="hidden" name="do" value="' . e($do) . '">';
}

function document(string $body, int $refresh, string $page): string
{
    $meta = $refresh > 0 ? '<meta http-equiv="refresh" content="' . $refresh . ';url=?p=' . e($page) . '&amp;auto=1">' : '';
    $css = file_get_contents(__DIR__ . '/style.css');
    return '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . $meta . '<title>Oryx, cockpit d’exploration</title><style>' . $css . '</style></head><body>' . $body . '</body></html>';
}

function layout(array $s, string $page, string $content): string
{
    $html = '<main><header><div><h1>Oryx</h1><small>' . e(date('d/m/Y H:i')) . '</small></div>' . button('SOS', 'sos', '', 'd') . '</header>';
    if (!empty($_SESSION['flash'])) {
        $html .= '<p class="card">' . e($_SESSION['flash']) . '</p>';
        unset($_SESSION['flash']);
    }
    foreach ($s['alerts'] as $id => $a) {
        $html .= '<div class="card verdict alert ' . e($a['level']) . '"><strong>' . e($a['title']) . '</strong><p>' . e($a['text']) . '</p>'
            . button('J’ai compris', 'ack', $id, '', $page) . '</div>';
    }
    $html .= $content . '</main><nav>';
    foreach (PAGES as $key => $label) {
        $html .= '<a href="?p=' . $key . '"' . ($key === $page ? ' aria-current="page"' : '') . '>' . $label . '</a>';
    }
    return $html . '</nav>';
}

function check_screen(array &$s): array
{
    $now = microtime(true);
    $c = &$s['check'];
    $html = '<div class="full"><strong>Contrôle de vigilance</strong><p>' . e(ucfirst($c['reason'])) . '.</p>';
    if ($now < $c['show_at']) {
        return [$html . '<p>Préparez-vous. Un bouton va apparaître.</p></div>', max(1, (int) ceil($c['show_at'] - $now))];
    }
    $c['shown'] ??= $now;
    $html .= button('JE SUIS LÀ', 'present', '', 'p huge')
        . '<p>Répondez avant ' . e(date('H:i:s', (int) $c['deadline'])) . ', sinon le SOS se déclenche.</p></div>';
    return [$html, max(1, (int) ceil($c['deadline'] - $now) + 1)];
}

function sos_screen(array $s): string
{
    return '<div class="full"><strong class="bad">SOS activé</strong><p>' . e(ucfirst($s['sos'])) . '.</p>'
        . '<p>QrX16 est rappelé (simulation). Aucun message réel n’est transmis : contactez les secours par radio ou balise.</p>'
        . button('Je vais bien, annuler le SOS', 'cancel_sos', '', 'huge') . '</div>';
}
