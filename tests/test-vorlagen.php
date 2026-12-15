<?php
// Vorlagen Dateien prüfen: gültiges Block Markup, nur Theme Farben, nix Externes

$namen = ['header-schlicht', 'footer-spalten', 'block-hero', 'block-karten'];
foreach ($namen as $name) {
    $inhalt = (string) @file_get_contents(__DIR__ . "/../michachildv5/vorlagen/$name.html");
    preg_match_all('~<!-- (/)?wp:divi/([a-z-]+)(?: (\{.*?\}))? (/)?-->~s', $inhalt, $m, PREG_SET_ORDER);
    $stapel = [];
    $json   = count($m) > 3;
    foreach ($m as $b) {
        if (($b[3] ?? '') !== '') { $json = $json && is_array(json_decode($b[3], true)); }
        if ($b[1] === '/') { $json = $json && array_pop($stapel) === $b[2]; }
        elseif (($b[4] ?? '') !== '/') { $stapel[] = $b[2]; }
    }
    pruefe("$name: Blöcke gültig und geschlossen", $json && $stapel === []);
    pruefe("$name: Abschnitt mit MC5 Namen", str_contains($inhalt, 'MC5 '));
    pruefe("$name: keine festen Farben", ! preg_match('/#[0-9a-fA-F]{3,8}\b|rgba?\(/', $inhalt));
    pruefe("$name: nix von außen", ! preg_match('~https?:|//[a-z]~i', $inhalt));
}
$kopf = (string) @file_get_contents(__DIR__ . '/../michachildv5/vorlagen/header-schlicht.html');
pruefe('Header hat den Hell/Dunkel Knopf', str_contains($kopf, '"class":"mc5-modus"'));

/* Vorlagen in die Divi Bibliothek legen */
function get_posts(array $a): array { return isset($GLOBALS['bib'][$a['meta_value']]) ? [1] : []; }
function wp_slash($x) { return $x; }
function wp_insert_post(array $p) { $GLOBALS['neu'] = $p; return ++$GLOBALS['id']; }
function update_post_meta($id, string $k, $v): void { $GLOBALS['meta'][$k] = $v; if ($k === '_mc5_vorlage') { $GLOBALS['bib'][$v] = $id; } }
function wp_set_object_terms($id, $slug, string $tax): void { $GLOBALS['terms'][$tax] = $slug; }
function post_type_exists(string $t): bool { return $GLOBALS['typ'] ?? true; }
function get_stylesheet_directory(): string { return __DIR__ . '/../michachildv5'; }

$GLOBALS['bib'] = [];
$GLOBALS['id']  = 0;
pruefe('Vier Vorlagen neu angelegt', mc5_vorlagen_anlegen() === 4);
pruefe('Zweiter Klick legt nix doppelt an', mc5_vorlagen_anlegen() === 0);
pruefe('Als Divi Bibliothek Abschnitt', $GLOBALS['neu']['post_type'] === 'et_pb_layout' && str_starts_with($GLOBALS['neu']['post_title'], 'MC5 ') && $GLOBALS['terms'] === ['layout_type' => 'section', 'scope' => 'non_global', 'module_width' => 'regular']);
pruefe('Typ wie bei Divis eigenen Bibliothek Einträgen', ($GLOBALS['meta']['_et_pb_template_type'] ?? '') === 'section');
$GLOBALS['bib'] = [];
$GLOBALS['typ'] = false;
pruefe('Ohne Divi Bibliothek passiert nix', mc5_vorlagen_anlegen() === 0);
$GLOBALS['typ'] = true;
welt();
ob_start();
mc5_vorlagen_zeigen();
$html = (string) ob_get_clean();
pruefe('Knopf mit Nonce', str_contains($html, 'admin-post.php') && str_contains($html, 'value="mc5_vorlagen"') && str_contains($html, '_wpnonce'));

/* Divi lädt die Bibliothek im Admin nur auf eigenen Seiten */
$lade = $GLOBALS['filter']['et_builder_should_load_framework'] ?? null;
$_REQUEST = ['action' => 'mc5_vorlagen'];
pruefe('Divi lädt für unseren Knopf', $lade && $lade(false) === true);
$_REQUEST = ['action' => 'was-anderes'];
pruefe('Sonst bleibt Divis Entscheidung', $lade && $lade(false) === false && $lade(true) === true);
$_REQUEST = [];
