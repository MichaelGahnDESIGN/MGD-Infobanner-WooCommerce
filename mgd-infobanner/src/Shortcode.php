<?php

declare(strict_types=1);

namespace Mgd\Infobanner;

use Mgd\Infobanner\Core\Config;
use Mgd\Infobanner\Core\Renderer;

/**
 * [mgd_infobanner id="1"] oder komplett per Angaben
 */
final class Shortcode
{
    // deutsch im Shortcode > Feld im Banner
    private const MAP = [
        'titel' => 'prefix', 'text' => 'text', 'button' => 'button_label', 'link' => 'button_url', 'neuertab' => 'button_new_tab',
        'schliessbar' => 'closable', 'layout' => 'layout', 'verlauf' => 'gradient', 'farbe' => 'color1', 'farbe2' => 'color2',
        'schrift' => 'text_color', 'knopf' => 'button_bg', 'knopfschrift' => 'button_color', 'von' => 'start', 'bis' => 'end',
    ];
    private const LAYOUTS = ['mittig' => 'center', 'links' => 'left', 'geteilt' => 'split', 'untereinander' => 'stack'];
    private const GRADIENTS = ['kein' => 'none', 'mitte' => 'middle', 'quer' => 'horizontal', 'schraeg' => 'diagonal', 'hoch' => 'vertical'];

    public static function render(mixed $atts): string
    {
        $atts = is_array($atts) ? $atts : [];
        $banner = Config::defaults();
        if (isset($atts['id'])) {
            $stored = Banners::find(Config::id($atts['id']));
            // aus oder unbekannt > nix ausgeben
            if ($stored === null || !$stored['active']) {
                return '';
            }
            $banner = $stored;
        }
        $preset = Config::presets()[is_string($atts['vorlage'] ?? null) ? strtolower($atts['vorlage']) : ''] ?? null;
        if ($preset !== null) {
            unset($preset['label']);
            $banner = array_replace($banner, $preset);
        }
        foreach (self::MAP as $att => $field) {
            if (!isset($atts[$att]) || !is_string($atts[$att])) {
                continue;
            }
            $value = html_entity_decode($atts[$att], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($att === 'layout') {
                $value = self::LAYOUTS[strtolower($value)] ?? $value;
            } elseif ($att === 'verlauf') {
                $value = self::GRADIENTS[strtolower($value)] ?? $value;
            }
            $banner[$field] = $value;
        }
        // eine Farbe angegeben aber keine zweite > einfarbig
        if (isset($atts['farbe']) && !isset($atts['farbe2']) && !isset($atts['verlauf'])) {
            $banner['gradient'] = 'none';
        }
        // Datum falsch geschrieben > lieber nix zeigen als für immer
        foreach (['von' => false, 'bis' => true] as $att => $isEnd) {
            if (isset($atts[$att]) && $atts[$att] !== '' && Config::date($banner[$att === 'von' ? 'start' : 'end'], $isEnd) === '') {
                return '';
            }
        }
        $html = Renderer::render($banner, false, time(), wp_timezone());
        if ($html !== '') {
            wp_enqueue_style('mgd-infobanner');
            if (Config::bool($banner['closable']) || str_contains($html, 'data-mgdib-')) {
                wp_enqueue_script('mgd-infobanner');
            }
        }

        return $html;
    }
}
