<?php
/**
 * Kleine Tests ohne Zusatzpakete:  php tests/run.php
 * WordPress wird hier nur nachgespielt (Attrappen).
 */

declare(strict_types=1);

define('ABSPATH', __DIR__ . '/');
define('WP_DEFAULT_THEME', 'twentytwentyfive');

// WP Attrappen
class WP_Theme
{
    public function __construct(private string $slug, private string $version = '1.0', private bool $da = true) {}
    public function get(string $k): string { return $k === 'Version' ? $this->version : ''; }
    public function get_stylesheet(): string { return $this->slug; }
    public function exists(): bool { return $this->da; }
}

$GLOBALS['wp'] = [];

function welt(array $anders = []): void
{
    $GLOBALS['wp'] = array_merge([
        'divi'       => '5.16.0',
        'da'         => ['michachildv5', 'Divi', 'vorher', 'twentytwentyfive'],
        'optionen'   => [],
        'gewechselt' => [],
        'actions'    => [],
        'darf'       => true,
        'ajax'       => false,
    ], $anders);
}

function add_action(string $hook, callable $fn, int $prio = 10, int $args = 1): void { $GLOBALS['wp']['actions'][$hook][] = $fn; }
function get_template(): string { return 'Divi'; }
function get_stylesheet(): string { return 'michachildv5'; }
function wp_get_theme(?string $slug = null): WP_Theme
{
    $slug ??= get_stylesheet();
    return new WP_Theme($slug, $slug === 'Divi' ? $GLOBALS['wp']['divi'] : '1.0', in_array($slug, $GLOBALS['wp']['da'], true));
}
function update_option(string $k, $v, $auto = null): bool { $GLOBALS['wp']['optionen'][$k] = $v; return true; }
function get_option(string $k, $sonst = false) { return $GLOBALS['wp']['optionen'][$k] ?? $sonst; }
function delete_option(string $k): bool { unset($GLOBALS['wp']['optionen'][$k]); return true; }
function switch_theme(string $slug): void { $GLOBALS['wp']['gewechselt'][] = $slug; }
function wp_doing_ajax(): bool { return $GLOBALS['wp']['ajax']; }
function current_user_can(string $c): bool { return $GLOBALS['wp']['darf']; }
function __(string $t, string $d = ''): string { return $t; }
function esc_html(string $t): string { return htmlspecialchars($t, ENT_QUOTES); }
function esc_html__(string $t, string $d = ''): string { return esc_html($t); }
function esc_url(string $t): string { return $t; }

welt();
require __DIR__ . '/../michachildv5/inc/version-check.php';
$hooks = $GLOBALS['wp']['actions'];

$fehler = 0;
$anzahl = 0;
function pruefe(string $was, bool $ok): void
{
    global $fehler, $anzahl;
    $anzahl++;
    if (! $ok) { $fehler++; }
    echo ($ok ? '  ok    ' : '  FEHLT ') . $was . PHP_EOL;
}

/* Versionsvergleich */
foreach ([
    ['4.27.4', false], ['4.9', false], ['3.0', false], ['', false], ['abc', false],
    ['5.0', true], ['5.0.0-public-beta.1', true], ['5.0.0-public-alpha', true], ['5.16.0', true], ['6.0', true], ['10.1', true],
] as [$v, $soll]) {
    pruefe('Divi "' . $v . '" => ' . ($soll ? 'neu genug' : 'zu alt'), mt_divi_ist_neu_genug($v) === $soll);
}
pruefe('false ist zu alt', mt_divi_ist_neu_genug(false) === false);

/* Hooks angemeldet */
pruefe('Hook after_switch_theme', isset($hooks['after_switch_theme']));
pruefe('Hook admin_init', isset($hooks['admin_init']));

// einmal aktivieren + erste Admin Seite
function aktivieren(?WP_Theme $alt): void
{
    mt_divi_merken('egal', $alt);
    mt_divi_pruefen();
}
function hinweis(): string
{
    ob_start();
    foreach ($GLOBALS['wp']['actions']['admin_notices'] ?? [] as $fn) { $fn(); }
    return (string) ob_get_clean();
}

welt();
aktivieren(new WP_Theme('vorher'));
pruefe('Divi 5: bleibt aktiv', $GLOBALS['wp']['gewechselt'] === []);
pruefe('Divi 5: kein Hinweis', hinweis() === '');

welt(['divi' => '4.27.4']);
aktivieren(new WP_Theme('vorher'));
pruefe('Divi 4: zurück aufs vorherige Theme', $GLOBALS['wp']['gewechselt'] === ['vorher']);
$text = hinweis();
pruefe('Divi 4: Hinweis nennt Version', str_contains($text, '4.27.4'));
pruefe('Divi 4: Link zu elegantthemes.com', str_contains($text, 'href="https://www.elegantthemes.com/"'));
pruefe('Divi 4: kein Partnerlink', ! str_contains($text, 'affiliate') && ! str_contains($text, 'elegantthemes.com/?'));

welt(['divi' => '4.27.4']);
aktivieren(null);
pruefe('Ohne vorheriges Theme: WordPress-Standard', $GLOBALS['wp']['gewechselt'] === ['twentytwentyfive']);

welt(['divi' => '4.27.4', 'da' => ['michachildv5', 'Divi', 'twentytwentyfive']]);
aktivieren(new WP_Theme('vorher'));
pruefe('Vorheriges gelöscht: WordPress-Standard', $GLOBALS['wp']['gewechselt'] === ['twentytwentyfive']);

welt(['divi' => '4.27.4', 'da' => ['michachildv5', 'Divi']]);
aktivieren(new WP_Theme('michachildv5'));
pruefe('Nie zurück auf sich selbst, dann Divi', $GLOBALS['wp']['gewechselt'] === ['Divi']);

welt(['divi' => '4.27.4']);
mt_divi_pruefen();
pruefe('Ohne Aktivierung passiert nichts (Divi Downgrade)', $GLOBALS['wp']['gewechselt'] === []);

welt(['divi' => '4.27.4']);
aktivieren(new WP_Theme('vorher'));
mt_divi_pruefen();
pruefe('Wechselt nur einmal', count($GLOBALS['wp']['gewechselt']) === 1);

welt(['divi' => '4.27.4', 'darf' => false]);
aktivieren(new WP_Theme('vorher'));
pruefe('Ohne Recht: kein Wechsel, Merker bleibt', $GLOBALS['wp']['gewechselt'] === [] && get_option(MT_DIVI_MERKER) !== false);

welt(['divi' => '4.27.4', 'ajax' => true]);
aktivieren(new WP_Theme('vorher'));
pruefe('Ajax: erstmal nichts', $GLOBALS['wp']['gewechselt'] === []);

require __DIR__ . '/test-einrichten.php';
require __DIR__ . '/test-vorlagen.php';

echo PHP_EOL . ($anzahl - $fehler) . '/' . $anzahl . ' Tests grün' . PHP_EOL;
exit($fehler === 0 ? 0 : 1);
