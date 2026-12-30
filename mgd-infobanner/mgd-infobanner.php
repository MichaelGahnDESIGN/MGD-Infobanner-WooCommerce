<?php
/**
 * Plugin Name: MGD Infobanner
 * Plugin URI: https://theme.michael-gahn.de/plugins/mgd-infobanner
 * Description: Info-Banner mit Text und Knopf, automatisch auf der Seite oder per Shortcode.
 * Version: 1.3.8
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Author: Michael Gahn DESIGN
 * Author URI: https://michael-gahn.de
 * License: GPL-2.0-or-later
 * Update URI: https://theme.michael-gahn.de/plugin-updates/mgd-infobanner-woocommerce.json
 * Text Domain: mgd-infobanner
 */

declare(strict_types=1);

namespace Mgd\Infobanner;

use Mgd\Infobanner\Kit\Platform\WordPress\{Setup, Tools};

defined('ABSPATH') || exit;

// Version - muss gleich sein wie oben im Kopf + CHANGELOG
const VERSION = '1.3.8';
const MAIN_FILE = __FILE__;

require_once __DIR__ . '/src/autoload.php';

// in Closure, damit nix im globalen Scope rumliegt
(static function (): void {
    // Updater + Install-Client (Schalter Automatische Updates) aus dem Kit, Hinweise landen in MGD Tools
    $updater = Setup::updater(__FILE__, 'mgd-infobanner-woocommerce', 'wordpress', VERSION, 'MGD Infobanner', Tools::url());

    // ins gemeinsame Menü MGD Tools: Übersicht+Updates, Lizenz, Weitere Plugins, eigene Seite Infobanner
    Setup::tools(__FILE__, 'mgd-infobanner-woocommerce', 'wordpress', VERSION, 'MGD Infobanner', $updater, [
        'slug' => 'plugin-infobanner-woocommerce', // Katalog Kennung
        'repo' => 'MGD-Infobanner-WooCommerce',
        'settings' => ['page' => Admin::PAGE, 'title' => 'Infobanner', 'cap' => 'manage_options', 'render' => [Admin::class, 'page'],
            // Seiten-Kopf baut der Kit
            'frame' => true, 'intro' => 'Hier stellst du MGD Infobanner ein.'],
        // Lizenz bleibt AUS bis es Pro gibt, dann license auf an + pro mit Berechtigung > Name der Pro-Funktion
        'license' => false,
    ]);

    // Konfig sichern (Export/Import/Snapshots) unter MGD Tools > config/optionen.json
    Setup::config('mgd-infobanner-woocommerce', 'MGD Infobanner', 'wordpress', VERSION, __DIR__ . '/config/optionen.json', Banners::OPTION, null,
        static fn (array $werte): ?array => Banners::clean($werte));
})();

// Banner Funktion
Admin::register();
Frontend::register();
