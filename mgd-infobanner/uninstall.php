<?php

declare(strict_types=1);

// Löschen in WP > bei theme.michael-gahn.de abmelden + Kit Optionen weg
defined('WP_UNINSTALL_PLUGIN') || exit;

require_once __DIR__ . '/src/autoload.php';

\Mgd\Infobanner\Kit\Platform\WordPress\Setup::uninstall('mgd-infobanner-woocommerce', 'wordpress');

// eigene Einstellungen weg
delete_option('mgd_infobanner');
