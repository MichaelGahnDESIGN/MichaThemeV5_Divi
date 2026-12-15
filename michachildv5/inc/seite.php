<?php
// Einrichtungsseite unter Design > MichaChildV5

defined('ABSPATH') || exit;

const MC5_RECHT = 'edit_theme_options';

function mc5_seite_anmelden(): void
{
    add_theme_page('MichaChildV5', 'MichaChildV5', MC5_RECHT, 'michachildv5', 'mc5_seite_zeigen');
}
add_action('admin_menu', 'mc5_seite_anmelden');

/* Settings API, Nonce macht WP selbst */
function mc5_option_anmelden(): void
{
    register_setting('michachildv5', 'michachildv5', [
        'type'              => 'array',
        'sanitize_callback' => 'mc5_saeubern',
    ]);
}
add_action('admin_init', 'mc5_option_anmelden');

// options.php will sonst manage_options
add_filter('option_page_capability_michachildv5', static fn (): string => MC5_RECHT);

function mc5_pruefungen(): array
{
    $divi = (string) wp_get_theme(get_template())->get('Version');
    $shop = mc5_hat_shop();
    // Google Fonts in Divi, ohne Eintrag sind sie an
    $google = get_option('et_google_api_settings');
    $aus    = is_array($google) && ($google['use_google_fonts'] ?? '') === 'false';

    return [
        [
            'name' => __('Divi-Version', 'michachildv5'),
            'ok'   => mt_divi_ist_neu_genug($divi),
            'text' => $divi,
        ],
        [
            'name' => 'Google Fonts',
            'ok'   => $aus,
            'text' => $aus ? __('in Divi ausgeschaltet', 'michachildv5') : __('in den Divi-Optionen ausschalten', 'michachildv5'),
        ],
        [
            'name' => 'WooCommerce',
            'ok'   => true,
            'text' => $shop ? __('aktiv, Shop wählbar', 'michachildv5') : __('nicht aktiv, Shop ausgeblendet', 'michachildv5'),
        ],
    ];
}

function mc5_seite_zeigen(): void
{
    if (! current_user_can(MC5_RECHT)) {
        return;
    }
    $jetzt  = mc5_einstellungen();
    $felder = [
        'art'   => __('Was baust du?', 'michachildv5'),
        'modus' => __('Hell und dunkel', 'michachildv5'),
    ];

    echo '<div class="wrap"><h1>MichaChildV5</h1>';
    settings_errors(); // unter Design kommt die Meldung nicht von alleine
    echo '<form method="post" action="options.php">';
    settings_fields('michachildv5');
    echo '<table class="form-table" role="presentation">';
    foreach ($felder as $feld => $titel) {
        printf('<tr><th scope="row"><label for="mc5-%1$s">%2$s</label></th><td><select id="mc5-%1$s" name="michachildv5[%1$s]">', esc_attr($feld), esc_html($titel));
        foreach (mc5_wahl()[$feld] as $wert => $name) {
            echo '<option value="' . esc_attr($wert) . '"';
            selected($jetzt[$feld], $wert);
            disabled($wert === 'shop' && ! mc5_hat_shop());
            echo '>' . esc_html($name) . '</option>';
        }
        echo '</select></td></tr>';
    }
    echo '</table>';
    echo '<p>' . esc_html__('Zum Umschalten für Besucher: gib einem Divi-Button die CSS-Klasse mc5-modus. Er wirkt nur, wenn hier nicht „Aus“ steht, und ändert nur, was die Theme-Farben --mc5-… benutzt (zum Beispiel die Vorlagen).', 'michachildv5') . '</p>';
    submit_button();
    echo '</form>';

    echo '<h2>' . esc_html__('Prüfungen', 'michachildv5') . '</h2><table class="widefat striped" style="max-width:40rem"><tbody>';
    foreach (mc5_pruefungen() as $p) {
        printf(
            '<tr><th scope="row">%s</th><td>%s</td><td>%s</td></tr>',
            esc_html($p['name']),
            esc_html($p['text']),
            esc_html($p['ok'] ? __('In Ordnung', 'michachildv5') : __('Bitte ändern', 'michachildv5'))
        );
    }
    echo '</tbody></table>';
    mc5_vorlagen_zeigen();
    echo '</div>';
}
