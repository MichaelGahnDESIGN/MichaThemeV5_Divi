<?php
// Farben, Einstellungen, Einrichtungsseite, Farbmodus
// wird aus run.php geladen (welt + pruefe von dort)

declare(strict_types=1);

// noch mehr WP Attrappen
function add_filter(string $hook, callable $fn, int $prio = 10, int $args = 1): void { $GLOBALS['filter'][$hook] = $fn; }
function add_theme_page(...$a): void { $GLOBALS['wp']['seite'] = $a; }
function register_setting(string $g, string $n, array $a = []): void { $GLOBALS['wp']['setting'] = [$g, $n, $a]; }
function settings_fields(string $g): void { echo '<input type="hidden" name="option_page" value="' . $g . '">'; }
function settings_errors(): void { echo '<!--meldung-->'; }
function submit_button(): void { echo '<button>Speichern</button>'; }
function esc_attr(string $t): string { return htmlspecialchars($t, ENT_QUOTES); }
function selected($a, $b): void { if ($a === $b) { echo ' selected'; } }
function disabled($a, $b = true): void { if ($a === $b) { echo ' disabled'; } }
function get_stylesheet_directory_uri(): string { return 'https://example.test/wp-content/themes/michachildv5'; }
function wp_enqueue_style(string $h, string $src = '', array $d = [], $v = false): void { $GLOBALS['wp']['css'][$h] = [$src, $v]; }
function wp_enqueue_script(string $h, string $src = '', array $d = [], $v = false, $fuss = false): void { $GLOBALS['wp']['js'][$h] = [$src, $v, $fuss]; }
function wp_add_inline_script(string $h, string $code, string $wo = 'after'): void { $GLOBALS['wp']['inline'][$h] = [$code, $wo]; }
function wp_json_encode($x): string { return json_encode($x); }
function et_core_is_fb_enabled(): bool { return $GLOBALS['wp']['builder'] ?? false; }

$theme = __DIR__ . '/../michachildv5';

/* Farben aus dem Konzept */
$css = (string) @file_get_contents($theme . '/assets/farben.css');
$block = static function (string $selektor) use ($css): string {
    return preg_match('/' . preg_quote($selektor, '/') . '\s*\{([^}]*)\}/', $css, $t) ? $t[1] : '';
};
foreach ([
    ':root' => ['bg' => '#f5f6f7', 'flaeche' => '#fff', 'linie' => '#d9dce0', 'text' => '#16181c', 'leise' => '#464c54', 'rot' => '#c8161a', 'rot-text' => '#c8161a', 'auf-rot' => '#fff'],
    ':root[data-mc5="dunkel"]' => ['bg' => '#1c1d20', 'flaeche' => '#242529', 'linie' => '#3b3d43', 'text' => '#ececee', 'leise' => '#b4b8be', 'rot' => '#c9282c', 'rot-text' => '#ff7f82'],
] as $selektor => $farben) {
    foreach ($farben as $name => $wert) {
        pruefe("Farbe $selektor --mc5-$name", str_contains($block($selektor), "--mc5-$name:$wert;"));
    }
}
pruefe('Theme färbt die Seite nicht um (Divi Flächen bleiben weiß)', ! preg_match('/\bbody\b[^{}]*\{/', $css));

function admin_url(string $p = ''): string { return 'https://example.test/wp-admin/' . $p; }
function wp_nonce_field(string $a): void { echo '<input name="_wpnonce" value="' . $a . '">'; }
foreach (['einstellungen', 'seite', 'farbmodus', 'vorlagen'] as $datei) {
    if (! is_file("$theme/inc/$datei.php")) {
        pruefe("inc/$datei.php fehlt", false);
        return;
    }
    require "$theme/inc/$datei.php";
}

/* Einstellungen */
$standard = ['art' => 'website', 'modus' => 'aus'];
foreach ([null, false, 'quatsch', 7, [], ['art' => 'x', 'modus' => 'y'], ['art' => ['shop'], 'modus' => 1]] as $i => $muell) {
    pruefe("Müll $i ergibt Standard", mc5_saeubern($muell) === $standard);
}
pruefe('Gültige Werte bleiben', mc5_saeubern(['art' => 'landing', 'modus' => 'auto', 'extra' => 1]) === ['art' => 'landing', 'modus' => 'auto']);
pruefe('Shop ohne WooCommerce => Website', mc5_saeubern(['art' => 'shop', 'modus' => 'aus'])['art'] === 'website');

/* Einrichtungsseite */
function seite(): string
{
    ob_start();
    mc5_seite_zeigen();
    return (string) ob_get_clean();
}
welt(['darf' => false]);
pruefe('Ohne Recht: Seite leer', seite() === '');
welt();
mc5_seite_anmelden();
pruefe('Seite unter Design mit edit_theme_options', ($GLOBALS['wp']['seite'][2] ?? '') === 'edit_theme_options');
mc5_option_anmelden();
pruefe('Option wird gesäubert', ($GLOBALS['wp']['setting'][2]['sanitize_callback'] ?? '') === 'mc5_saeubern');
pruefe('Speichern mit gleichem Recht', isset($GLOBALS['filter']['option_page_capability_michachildv5']) && $GLOBALS['filter']['option_page_capability_michachildv5']('manage_options') === 'edit_theme_options');
$html = seite();
pruefe('Formular geht an options.php', str_contains($html, 'action="options.php"') && str_contains($html, 'option_page'));
pruefe('Meldung nach dem Speichern', str_contains($html, '<!--meldung-->'));
pruefe('Shop ausgegraut ohne WooCommerce', (bool) preg_match('/<option value="shop"[^>]*disabled/', $html));
welt(['divi' => '<script>']);
pruefe('Ausgabe maskiert', ! str_contains(seite(), '<script>'));

/* Google Fonts, Option an echtem Divi 5.16 gemessen */
function fonts($wert): bool
{
    welt($wert === null ? [] : ['optionen' => ['et_google_api_settings' => ['use_google_fonts' => $wert]]]);
    foreach (mc5_pruefungen() as $p) {
        if ($p['name'] === 'Google Fonts') { return $p['ok']; }
    }
    return false;
}
pruefe('Google Fonts aus => in Ordnung', fonts('false') === true);
pruefe('Google Fonts an => bitte ändern', fonts('on') === false);
pruefe('Nie gespeichert => bitte ändern (Divi Standard ist an)', fonts(null) === false);

/* Farbmodus einbinden */
function geladen(array $welt): array
{
    welt($welt + ['css' => [], 'js' => [], 'inline' => []]);
    mc5_farbmodus_einbinden();
    return [array_keys($GLOBALS['wp']['css']), array_keys($GLOBALS['wp']['js'])];
}
pruefe('Aus: nur Variablen, kein Skript', geladen([]) === [['mc5-farben'], []]);
pruefe('Builder offen: Farbwerte ja, Schalter nein', geladen(['builder' => true, 'optionen' => ['michachildv5' => ['modus' => 'dunkel']]]) === [['mc5-farben'], []]);
pruefe('Dunkel: CSS und Skript', geladen(['optionen' => ['michachildv5' => ['modus' => 'dunkel']]]) === [['mc5-farben'], ['mc5-farbmodus']]);
pruefe('Skript im Kopf, mit Theme Version', $GLOBALS['wp']['js']['mc5-farbmodus'][1] === '1.0' && $GLOBALS['wp']['js']['mc5-farbmodus'][2] === false);
pruefe('Modus geht ans Skript', $GLOBALS['wp']['inline']['mc5-farbmodus'] === ['window.mc5Modus="dunkel";', 'before']);

/* mit WooCommerce, muss als letztes kommen */
eval('class WooCommerce {}');
welt();
pruefe('Shop mit WooCommerce wählbar', mc5_saeubern(['art' => 'shop'])['art'] === 'shop' && ! preg_match('/<option value="shop"[^>]*disabled/', seite()));
