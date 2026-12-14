<?php
// Einstellungen vom Theme

defined('ABSPATH') || exit;

// was man wählen kann
function mc5_wahl(): array
{
    return [
        'art' => [
            'website' => __('Website', 'michachildv5'),
            'landing' => __('Landingpage', 'michachildv5'),
            'shop'    => __('Shop (mit WooCommerce)', 'michachildv5'),
        ],
        'modus' => [
            'aus'    => __('Aus, Farben wie in Divi', 'michachildv5'),
            'auto'   => __('Wie das Gerät', 'michachildv5'),
            'hell'   => __('Hell', 'michachildv5'),
            'dunkel' => __('Dunkel', 'michachildv5'),
        ],
    ];
}

function mc5_hat_shop(): bool
{
    return class_exists('WooCommerce');
}

/* alles Komische fliegt raus */
function mc5_saeubern($roh): array
{
    $roh    = is_array($roh) ? $roh : [];
    $wahl   = mc5_wahl();
    $sauber = [];
    foreach (['art' => 'website', 'modus' => 'aus'] as $feld => $standard) {
        $wert           = $roh[$feld] ?? '';
        $sauber[$feld] = is_string($wert) && isset($wahl[$feld][$wert]) ? $wert : $standard;
    }
    if ($sauber['art'] === 'shop' && ! mc5_hat_shop()) {
        $sauber['art'] = 'website';
    }
    return $sauber;
}

function mc5_einstellungen(): array
{
    return mc5_saeubern(get_option('michachildv5'));
}
