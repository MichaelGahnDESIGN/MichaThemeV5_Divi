<?php
// Divi Versionsprüfung beim Aktivieren

defined('ABSPATH') || exit;

const MT_DIVI_MIN_MAJOR = 5;
const MT_DIVI_MERKER    = 'mt_divi_vorher';

// nur die erste Zahl zählt, so gehen auch 5.0.0-public-beta durch
function mt_divi_ist_neu_genug($version): bool
{
    return is_string($version)
        && preg_match('/^\s*(\d+)/', $version, $treffer) === 1
        && (int) $treffer[1] >= MT_DIVI_MIN_MAJOR;
}

/* gerade aktiviert -> vorheriges Theme merken */
function mt_divi_merken($alterName = '', $altesTheme = null): void
{
    $vorher = $altesTheme instanceof WP_Theme ? $altesTheme->get_stylesheet() : '';
    update_option(MT_DIVI_MERKER, ['theme' => $vorher], false);
}
add_action('after_switch_theme', 'mt_divi_merken', 10, 2);

// wohin zurück? vorheriges, sonst WP Standard, sonst Divi selbst
function mt_divi_ausweich_theme(string $vorher): string
{
    $kandidaten = [$vorher, defined('WP_DEFAULT_THEME') ? WP_DEFAULT_THEME : '', get_template()];
    foreach ($kandidaten as $slug) {
        if ($slug !== '' && $slug !== get_stylesheet() && wp_get_theme($slug)->exists()) {
            return $slug;
        }
    }
    return '';
}

/* prüft einmalig beim ersten Aufruf im Adminbereich */
function mt_divi_pruefen(): void
{
    if (wp_doing_ajax() || ! current_user_can('switch_themes')) {
        return;
    }
    $merker = get_option(MT_DIVI_MERKER);
    if (! is_array($merker)) {
        return;
    }
    delete_option(MT_DIVI_MERKER);

    $version = (string) wp_get_theme(get_template())->get('Version');
    if (mt_divi_ist_neu_genug($version)) {
        return;
    }

    $ziel = mt_divi_ausweich_theme((string) ($merker['theme'] ?? ''));
    if ($ziel !== '') {
        switch_theme($ziel);
        unset($_GET['activated']); // sonst steht da noch "Theme aktiviert"
    }
    add_action('admin_notices', static function () use ($version, $ziel): void {
        mt_divi_hinweis($version, $ziel !== '');
    });
}
add_action('admin_init', 'mt_divi_pruefen');

/* Hinweis Divi zu alt */
function mt_divi_hinweis(string $version, bool $zurueckgewechselt): void
{
    $text = sprintf(
        __('MichaChildV5 braucht Divi 5 oder neuer. Installiert ist Version %s.', 'michatheme-v5-divi'),
        $version !== '' ? $version : __('unbekannt', 'michatheme-v5-divi')
    );
    $danach = $zurueckgewechselt
        ? __('Dein vorheriges Theme ist wieder aktiv. Bitte aktualisiere zuerst Divi und aktiviere das Child-Theme dann noch einmal.', 'michatheme-v5-divi')
        : __('Bitte aktiviere ein anderes Theme und aktualisiere Divi.', 'michatheme-v5-divi');

    printf(
        '<div class="notice notice-error"><p><strong>%s</strong> %s</p><p><a href="%s" target="_blank" rel="noopener noreferrer">%s</a></p></div>',
        esc_html($text),
        esc_html($danach),
        esc_url('https://www.elegantthemes.com/'),
        esc_html__('Divi bei Elegant Themes', 'michatheme-v5-divi')
    );
}
