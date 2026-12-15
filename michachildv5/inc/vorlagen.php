<?php
// Vorlagen in die Divi Bibliothek legen

defined('ABSPATH') || exit;

function mc5_vorlagen(): array
{
    return [
        'header-schlicht' => __('MC5 – Header schlicht', 'michachildv5'),
        'header-mitte'    => __('MC5 – Header Mitte', 'michachildv5'),
        'header-knopf'    => __('MC5 – Header mit Knopf', 'michachildv5'),
        'block-hero'      => __('MC5 – Einstieg', 'michachildv5'),
        'block-karten'    => __('MC5 – Drei Karten', 'michachildv5'),
        'block-zeilen'    => __('MC5 – Zeilenliste', 'michachildv5'),
        'block-fragen'    => __('MC5 – Fragen und Antworten', 'michachildv5'),
        'block-zitat'     => __('MC5 – Zitat', 'michachildv5'),
        'block-team'      => __('MC5 – Team', 'michachildv5'),
        'footer-spalten'  => __('MC5 – Footer mit Spalten', 'michachildv5'),
        'footer-knopf'    => __('MC5 – Footer mit Schlussknopf', 'michachildv5'),
        'footer-minimal'  => __('MC5 – Footer minimal', 'michachildv5'),
    ];
}

// welche passen zur gewählten Seitenart (nur ein Tipp, angelegt werden alle)
function mc5_empfehlung(string $art): array
{
    $sets = [
        'website' => ['header-schlicht', 'block-hero', 'block-karten', 'block-team', 'footer-spalten'],
        'landing' => ['header-knopf', 'block-hero', 'block-zeilen', 'block-fragen', 'footer-knopf'],
        'shop'    => ['header-mitte', 'block-hero', 'block-karten', 'block-fragen', 'footer-spalten'],
    ];
    return $sets[$art] ?? $sets['website'];
}

// gibt zurück wie viele neu dazu kamen, vorhandene bleiben unangefasst
function mc5_vorlagen_anlegen(): int
{
    if (! post_type_exists('et_pb_layout')) {
        return 0;
    }
    $neu = 0;
    foreach (mc5_vorlagen() as $name => $titel) {
        $da     = get_posts(['post_type' => 'et_pb_layout', 'post_status' => 'any', 'meta_key' => '_mc5_vorlage', 'meta_value' => $name, 'fields' => 'ids', 'numberposts' => 1]);
        $inhalt = (string) file_get_contents(get_stylesheet_directory() . "/vorlagen/$name.html");
        if ($da || $inhalt === '') {
            continue;
        }
        // wp_slash sonst frisst WordPress die < im Block JSON
        $id = wp_insert_post(['post_type' => 'et_pb_layout', 'post_status' => 'publish', 'post_title' => $titel, 'post_content' => wp_slash($inhalt)]);
        if (! is_int($id) || $id < 1) {
            continue;
        }
        update_post_meta($id, '_mc5_vorlage', $name);
        update_post_meta($id, '_et_pb_use_builder', 'on');
        update_post_meta($id, '_et_pb_built_for_post_type', 'page');
        update_post_meta($id, '_et_pb_template_type', 'section'); // haben Divis eigene Einträge auch
        wp_set_object_terms($id, 'section', 'layout_type');
        wp_set_object_terms($id, 'non_global', 'scope');
        wp_set_object_terms($id, 'regular', 'module_width');
        $neu++;
    }
    return $neu;
}

function mc5_vorlagen_klick(): void
{
    if (! current_user_can(MC5_RECHT)) {
        wp_die(esc_html__('Keine Berechtigung.', 'michachildv5'), '', 403);
    }
    check_admin_referer('mc5_vorlagen');
    $neu = mc5_vorlagen_anlegen();
    wp_safe_redirect(admin_url('themes.php?page=michachildv5&mc5_neu=' . $neu));
    exit;
}
add_action('admin_post_mc5_vorlagen', 'mc5_vorlagen_klick');

function mc5_vorlagen_zeigen(): void
{
    echo '<h2>' . esc_html__('Vorlagen', 'michachildv5') . '</h2>';
    if (isset($_GET['mc5_neu'])) { // phpcs:ignore -- nur Anzeige
        $neu = (int) $_GET['mc5_neu'];
        echo '<div class="notice notice-success inline"><p>' . esc_html(sprintf(__('Neu in der Divi-Bibliothek: %d', 'michachildv5'), $neu)) . '</p></div>';
    }
    echo '<p>' . esc_html__('Drei Header, sechs Inhaltsblöcke und drei Footer. Sie liegen danach in der Divi-Bibliothek.', 'michachildv5') . '</p>';
    $namen = array_intersect_key(mc5_vorlagen(), array_flip(mc5_empfehlung(mc5_einstellungen()['art'])));
    echo '<p><strong>' . esc_html__('Passt zu deiner Wahl:', 'michachildv5') . '</strong> ' . esc_html(implode(', ', $namen)) . '</p>';
    echo '<form method="post" action="' . esc_attr(admin_url('admin-post.php')) . '">';
    echo '<input type="hidden" name="action" value="mc5_vorlagen">';
    wp_nonce_field('mc5_vorlagen');
    echo '<button type="submit" class="button">' . esc_html__('Vorlagen in die Divi-Bibliothek legen', 'michachildv5') . '</button></form>';
}

// Divi lädt die Bibliothek auf admin-post.php sonst nicht, dann passiert beim Klick nix
add_filter('et_builder_should_load_framework', function ($laden) {
    return ($_REQUEST['action'] ?? '') === 'mc5_vorlagen' ? true : $laden; // phpcs:ignore -- nur Vergleich, Nonce prüft der Klick
});
