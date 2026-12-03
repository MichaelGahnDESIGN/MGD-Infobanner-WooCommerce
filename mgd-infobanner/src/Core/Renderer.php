<?php

declare(strict_types=1);

namespace Mgd\Infobanner\Core;

/**
 * Banner HTML - gleich für WordPress, JTL und Shopware
 */
final class Renderer
{
    // so lange vorher liegt ein geplantes Banner schon versteckt in der Seite (wegen Cache)
    private const LEAD = 86400;

    /**
     * @param array<string,mixed> $banner
     * @param bool $global Banner aus dem Backend (bekommt Positions-Merkmal)
     * @param int|null $now Unix Zeit, leer = jetzt
     * @param \DateTimeZone|null $zone Zeitzone vom Shop
     */
    public static function render(array $banner, bool $global = false, ?int $now = null, ?\DateTimeZone $zone = null): string
    {
        $b = Config::sanitize($banner);
        if ($b['prefix'] === '' && $b['text'] === '') {
            return '';
        }
        $now ??= time();
        $state = Config::schedule($b, $now, $zone);
        if ($state === 'expired' || $state === 'invalid') {
            return '';
        }
        $from = Config::timestamp($b['start'], $zone);
        if ($state === 'planned' && $from - $now > self::LEAD) {
            return '';
        }
        $classes = 'mgdib mgdib--' . $b['layout'];
        $attr = '';
        if ($global) {
            $classes .= ' mgdib--global';
            $attr .= ' data-mgdib-pos="' . self::esc($b['position']) . '"';
            if ($b['position'] === 'bottom_fixed') {
                $classes .= ' mgdib--fixed';
            }
        }
        if ($b['closable']) {
            $classes .= ' mgdib--closable';
            // Merker hängt am Inhalt, neuer Text = Banner wieder da
            $attr .= ' data-mgdib-key="' . substr(hash('sha256', $b['prefix'] . '|' . $b['text'] . '|' . $b['button_label'] . '|' . $b['button_url']), 0, 16) . '"';
        }
        /* Zeitraum für das JS */
        if ($state === 'planned') {
            $attr .= ' data-mgdib-from="' . $from . '" hidden';
        }
        $until = Config::timestamp($b['end'], $zone);
        if ($until !== null) {
            $attr .= ' data-mgdib-until="' . $until . '"';
        }
        $label = rtrim($b['prefix'], ': ');
        $label = $label !== '' ? $label : 'Hinweis';

        $html = '<div class="' . $classes . '" role="region" aria-label="' . self::esc($label) . '"' . $attr
            . ' style="' . self::style($b) . '"><div class="mgdib__in"><p class="mgdib__text">';
        if ($b['prefix'] !== '') {
            $html .= '<strong class="mgdib__prefix">' . self::esc($b['prefix']) . '</strong> ';
        }
        $html .= self::esc($b['text']) . '</p>';

        if ($b['button_label'] !== '' && $b['button_url'] !== '') {
            $target = $b['button_new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '';
            $html .= '<a class="mgdib__btn" href="' . self::esc($b['button_url']) . '"' . $target . '>' . self::esc($b['button_label']);
            if ($b['button_new_tab']) {
                $html .= '<span class="mgdib__sr"> (öffnet in neuem Tab)</span>';
            }
            $html .= '</a>';
        }
        $html .= '</div>';
        if ($b['closable']) {
            $html .= '<button type="button" class="mgdib__close" aria-label="Hinweis schließen"><span aria-hidden="true">&times;</span></button>';
        }

        return $html . '</div>';
    }

    /**
     * Farben als CSS Variablen, alles vorher geprüft (nur #rrggbb)
     *
     * @param array<string,mixed> $b
     */
    private static function style(array $b): string
    {
        $c1 = $b['color1'];
        $c2 = $b['color2'];
        $image = match ($b['gradient']) {
            'middle' => "linear-gradient(90deg,{$c1} 0%,{$c2} 50%,{$c1} 100%)",
            'horizontal' => "linear-gradient(90deg,{$c1},{$c2})",
            'diagonal' => "linear-gradient(135deg,{$c1},{$c2})",
            'vertical' => "linear-gradient(180deg,{$c1},{$c2})",
            default => 'none',
        };

        return "--mgdib-bg:{$c1};--mgdib-img:{$image};--mgdib-fg:{$b['text_color']};"
            . "--mgdib-btn-bg:{$b['button_bg']};--mgdib-btn-fg:{$b['button_color']}";
    }

    private static function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
