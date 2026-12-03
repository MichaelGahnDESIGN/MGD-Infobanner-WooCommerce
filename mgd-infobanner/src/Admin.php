<?php

declare(strict_types=1);

namespace Mgd\Infobanner;

use Mgd\Infobanner\Core\AdminForm;
use Mgd\Infobanner\Kit\Ui\Look;

/**
 * Einstellungsseite unter MGD Tools
 */
final class Admin
{
    public const PAGE = 'mgd-infobanner';
    private const ACTION = 'mgd_infobanner_save';

    public static function register(): void
    {
        add_action('admin_post_' . self::ACTION, [self::class, 'save']);
    }

    public static function save(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('Keine Berechtigung.', '', ['response' => 403]);
        }
        check_admin_referer(self::ACTION);
        $post = wp_unslash($_POST);
        $post = is_array($post) ? $post : [];
        $args = ['page' => self::PAGE, 'mgdib' => 'cut'];
        if (AdminForm::complete($post)) {
            $banners = AdminForm::fromPost($post);
            Banners::save([
                'banners' => $banners,
                'sel_header' => $post['sel_header'] ?? '',
                'sel_footer' => $post['sel_footer'] ?? '',
            ]);
            $args = ['page' => self::PAGE, 'mgdib' => 'ok', 'banner' => AdminForm::openId($post, $banners)];
        }
        wp_safe_redirect(add_query_arg(array_filter($args), admin_url('admin.php')));
        exit;
    }

    public static function page(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $data = Banners::load();
        echo Look::inline((string) file_get_contents(dirname(__DIR__) . '/assets/infobanner-admin.css')); // phpcs:ignore
        echo '<link rel="stylesheet" href="' . esc_url(plugins_url('assets/infobanner.css', MAIN_FILE) . '?v=' . VERSION) . '">';
        echo '<div class="wrap mgd-ui"><div class="mgd-ui-head"><div><h1>Infobanner</h1><p>Hinweis-Zeilen mit Text und Knopf, überall auf deiner Seite.</p></div>'
            . Look::modeSwitch() . '</div><hr class="wp-header-end">'; // fremde WP Hinweise landen hier drunter
        $msg = isset($_GET['mgdib']) ? sanitize_key(wp_unslash($_GET['mgdib'])) : ''; // phpcs:ignore -- nur Anzeige
        if ($msg === 'ok') {
            echo '<p class="mgd-ui-hint" role="status">Gespeichert. Tipp: Nutzt du ein Cache-Plugin, leere einmal den Cache.</p>';
        } elseif ($msg === 'cut') {
            echo '<p class="mgd-ui-wait" role="alert">Nicht gespeichert: Der Server hat nicht alle Felder bekommen (PHP-Einstellung max_input_vars). Deine Banner sind unverändert.</p>';
        }

        $hidden = '<input type="hidden" name="action" value="' . esc_attr(self::ACTION) . '">'
            . wp_nonce_field(self::ACTION, '_wpnonce', true, false);
        echo AdminForm::render( // phpcs:ignore
            $data['banners'],
            admin_url('admin-post.php'),
            $hidden,
            static fn (string $id): string => 'Selbst platzieren: Shortcode <code>[mgd_infobanner id="' . esc_html($id) . '"]</code> in eine Seite oder ein Modul einfügen.',
            AdminForm::selectorCard($data['sel_header'], $data['sel_footer']),
            wp_timezone(),
            isset($_GET['banner']) ? sanitize_key(wp_unslash($_GET['banner'])) : '' // phpcs:ignore -- nur Anzeige
        );
        echo '</div><script src="' . esc_url(plugins_url('assets/infobanner-admin.js', MAIN_FILE) . '?v=' . VERSION) . '" defer></script>'; // phpcs:ignore
    }
}
