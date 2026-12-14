<?php
// Hell / Dunkel

defined('ABSPATH') || exit;

function mc5_farbmodus_einbinden(): void
{
    // Visual Builder in Ruhe lassen
    if (function_exists('et_core_is_fb_enabled') && et_core_is_fb_enabled()) {
        return;
    }
    $uri     = get_stylesheet_directory_uri() . '/assets/';
    $version = (string) wp_get_theme(get_stylesheet())->get('Version');

    wp_enqueue_style('mc5-farben', $uri . 'farben.css', [], $version);

    $modus = mc5_einstellungen()['modus'];
    if ($modus === 'aus') {
        return;
    }
    // im Kopf damit nix aufblitzt
    wp_enqueue_script('mc5-farbmodus', $uri . 'farbmodus.js', [], $version, false);
    wp_add_inline_script('mc5-farbmodus', 'window.mc5Modus=' . wp_json_encode($modus) . ';', 'before');
}
add_action('wp_enqueue_scripts', 'mc5_farbmodus_einbinden', 30);
