<?php
/**
 * MichaChildV5 – Child-Theme für Divi 5
 */

defined('ABSPATH') || exit;

require_once get_stylesheet_directory() . '/inc/version-check.php';
require_once get_stylesheet_directory() . '/inc/einstellungen.php';
require_once get_stylesheet_directory() . '/inc/seite.php';
require_once get_stylesheet_directory() . '/inc/farbmodus.php';
require_once get_stylesheet_directory() . '/inc/vorlagen.php';

/* style.css mit eigener Versionsnummer, damit der Browser nix altes zeigt */
function mt_divi_styles(): void
{
    $version = (string) wp_get_theme(get_stylesheet())->get('Version');
    $styles  = wp_styles();

    // Divi hängt die style.css selbst ein (divi-style-child), dann nur Version tauschen
    if (isset($styles->registered['divi-style-child'])) {
        $styles->registered['divi-style-child']->ver = $version;
        return;
    }
    wp_enqueue_style('michachildv5', get_stylesheet_uri(), [], $version);
}
add_action('wp_enqueue_scripts', 'mt_divi_styles', 20);
