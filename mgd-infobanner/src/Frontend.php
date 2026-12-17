<?php

declare(strict_types=1);

namespace Mgd\Infobanner;

use Mgd\Infobanner\Core\Config;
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
        // Die klassischen Templates und die Block-Templates liefern eigene Einbaupunkte.
        add_action('woocommerce_before_add_to_cart_form', [self::class, 'beforeBuy']);
        add_action('woocommerce_after_add_to_cart_form', [self::class, 'afterBuy']);
        add_action('woocommerce_before_cart', [self::class, 'beforeCart']);
        add_action('woocommerce_after_cart', [self::class, 'afterCart']);
        add_filter('render_block_woocommerce/add-to-cart-form', [self::class, 'productBlock'], 10, 3);
        add_filter('render_block_woocommerce/add-to-cart-with-options', [self::class, 'productBlock'], 10, 3);
        add_filter('render_block_woocommerce/cart', [self::class, 'cartBlock']);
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
            self::$parts = Placement::collect(Banners::load()['banners'], self::page(), time(), wp_timezone());
        }

        return self::$parts;
    }

    /** was ist das für eine Seite, geht auch ohne WooCommerce @return array{types:list<string>,path:string} */
    private static function page(): array
    {
        $woo = static fn (string $f): bool => function_exists($f) && $f();
        $cart = $woo('is_cart');
        $checkout = $cart || $woo('is_checkout');
        $account = $woo('is_account_page');
        $types = array_keys(array_filter([
            'home' => is_front_page(),
            'product' => is_singular('product'),
            'category' => $woo('is_shop') || $woo('is_product_taxonomy') || is_category() || is_tag(),
            'content' => is_page() && !is_front_page() && !$checkout && !$account,
            'account' => $account,
            'cart' => $cart,
            'checkout' => $checkout,
        ]));
        $uri = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '/'; // phpcs:ignore -- nur Vergleich

        return ['types' => $types, 'path' => Config::relativePath($uri, (string) wp_parse_url(home_url('/'), PHP_URL_PATH))];
    }

    public static function beforeBuy(): void
    {
        if (is_singular('product') && (int) get_the_ID() === (int) get_queried_object_id()) {
            echo self::take('product_before_buy'); // phpcs:ignore -- Renderer maskiert alles
        }
    }

    public static function afterBuy(): void
    {
        if (is_singular('product') && (int) get_the_ID() === (int) get_queried_object_id()) {
            echo self::take('product_after_buy'); // phpcs:ignore -- Renderer maskiert alles
        }
    }

    public static function beforeCart(): void
    {
        echo self::take('cart_before_items'); // phpcs:ignore -- Renderer maskiert alles
    }

    public static function afterCart(): void
    {
        echo self::take('cart_after_items'); // phpcs:ignore -- Renderer maskiert alles
    }

    public static function productBlock(string $html, array $block, \WP_Block $instance): string
    {
        // Andere Produkt-Blöcke auf derselben Seite dürfen die Box nicht übernehmen.
        $productId = (int) ($instance->context['postId'] ?? get_the_ID());
        if ($html === '' || !is_singular('product') || $productId !== (int) get_queried_object_id()) {
            return $html;
        }

        return self::take('product_before_buy') . $html . self::take('product_after_buy');
    }

    public static function cartBlock(string $html): string
    {
        return $html === '' ? $html : self::take('cart_before_items') . $html . self::take('cart_after_items');
    }

    private static function take(string $position): string
    {
        $html = self::parts()[$position] ?? '';
        unset(self::$parts[$position]);

        return $html;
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
            if (!array_key_exists($pos, $selectors)) {
                continue;
            }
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
