<?php

declare(strict_types=1);

namespace Mgd\Infobanner;

use Mgd\Infobanner\Core\Placement;

/**
 * Banner im Frontend ausgeben
 */
final class Frontend
{
    /** @var array<string,string>|null */
    private static ?array $parts = null;
    private static bool $topDone = false;

    public static function register(): void
    {
        add_action('wp_enqueue_scripts', [self::class, 'assets']);
        add_action('wp_body_open', [self::class, 'top'], 5);
        // vor den Footer Skripten (prio 20), sonst fehlt das JS
        add_action('wp_footer', [self::class, 'footer'], 5);
        add_shortcode('mgd_infobanner', [Shortcode::class, 'render']);
    }

    public static function assets(): void
    {
        wp_register_style('mgd-infobanner', plugins_url('assets/infobanner.css', MAIN_FILE), [], VERSION);
        wp_register_script('mgd-infobanner', plugins_url('assets/infobanner.js', MAIN_FILE), [], VERSION, true);
        wp_enqueue_style('mgd-infobanner');
        if (self::parts() !== []) {
            wp_enqueue_script('mgd-infobanner');
        }
    }

    /** @return array<string,string> */
    private static function parts(): array
    {
        if (self::$parts === null) {
            $checkout = (function_exists('is_checkout') && is_checkout()) || (function_exists('is_cart') && is_cart());
            self::$parts = Placement::collect(Banners::load()['banners'], is_front_page(), $checkout, time(), wp_timezone());
        }

        return self::$parts;
    }

    public static function top(): void
    {
        if (isset(self::parts()['top'])) {
            self::$topDone = true;
            echo self::parts()['top']; // phpcs:ignore -- Renderer maskiert alles
        }
    }

    /* Rest kommt unten raus, JS schiebt an die richtige Stelle */
    public static function footer(): void
    {
        $data = Banners::load();
        $selectors = ['above_footer' => $data['sel_footer'], 'below_header' => $data['sel_header'], 'top' => '', 'bottom_fixed' => ''];
        foreach (self::parts() as $pos => $html) {
            if ($pos === 'top' && self::$topDone) {
                continue;
            }
            if ($pos === 'bottom_fixed') {
                echo $html; // phpcs:ignore
                continue;
            }
            echo '<div class="mgdib-slot" data-mgdib-slot="' . esc_attr($pos) . '"'
                . ($selectors[$pos] !== '' ? ' data-mgdib-selector="' . esc_attr($selectors[$pos]) . '"' : '')
                . '>' . $html . '</div>'; // phpcs:ignore
        }
    }
}
