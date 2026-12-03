<?php

declare(strict_types=1);

namespace Mgd\Infobanner\Core;

/**
 * Einstellungs Formular - WordPress und JTL nutzen das gleiche
 */
final class AdminForm
{
    public const LABELS = [
        'position' => ['above_footer' => 'Direkt über dem Footer', 'below_header' => 'Unter dem Header (Menü)', 'top' => 'Ganz oben auf der Seite', 'bottom_fixed' => 'Unten am Bildschirm festgeklebt', 'none' => 'Nicht automatisch (nur selbst platzieren)'],
        'visibility' => ['all' => 'Auf allen Seiten', 'home' => 'Nur auf der Startseite', 'no_checkout' => 'Überall außer Warenkorb und Kasse'],
        'layout' => ['center' => 'Mittig: Text und Knopf nebeneinander', 'left' => 'Linksbündig', 'split' => 'Text links, Knopf rechts', 'stack' => 'Mittig: Knopf unter dem Text'],
        'gradient' => ['middle' => 'Verlauf: außen Farbe 1, Mitte Farbe 2', 'horizontal' => 'Verlauf von links nach rechts', 'diagonal' => 'Verlauf schräg', 'vertical' => 'Verlauf von oben nach unten', 'none' => 'Kein Verlauf (nur Farbe 1)'],
    ];

    private const COLORS = ['color1' => 'Hintergrundfarbe 1', 'color2' => 'Hintergrundfarbe 2 (für den Verlauf)', 'text_color' => 'Schriftfarbe', 'button_bg' => 'Knopf-Farbe', 'button_color' => 'Knopf-Schrift'];

    /**
     * Liste aus dem abgeschickten Formular: ändern, löschen, neu
     *
     * @param array<string,mixed> $post schon ohne Slashes
     * @return list<array<string,mixed>>
     */
    public static function fromPost(array $post): array
    {
        $rows = is_array($post['banner'] ?? null) ? array_values($post['banner']) : [];
        $keep = [];
        foreach ($rows as $row) {
            if (!is_array($row) || Config::bool($row['delete'] ?? false)) {
                continue;
            }
            // Häkchen die fehlen sind aus
            $row += ['active' => false, 'button_new_tab' => false, 'closable' => false];
            $preset = Config::presets()[is_string($row['preset'] ?? null) ? $row['preset'] : ''] ?? null;
            if ($preset !== null) {
                unset($preset['label']);
                $row = array_replace($row, $preset);
            }
            $keep[] = $row;
        }
        if (isset($post['add'])) {
            $keep[] = self::blank(count($keep) === 0);
        }

        return Config::sanitizeList($keep);
    }

    /** Block für die eigene Stelle (spezielle Themes/Templates) */
    public static function selectorCard(string $header, string $footer): string
    {
        return '<details class="mgd-ui-card mgdib-card"><summary><span class="mgdib-title">Nur falls die Stelle nicht passt</span></summary>'
            . '<p>Manche Designs bauen Kopf oder Footer anders. Dann kannst du hier den CSS-Namen (Selektor) eintragen. Normal bleibt alles leer.</p><div class="mgdib-grid">'
            . '<label><span>Selektor für den Header (Banner kommt danach)</span><input type="text" name="sel_header" maxlength="120" value="' . self::esc(Config::selector($header)) . '" placeholder="#header"></label>'
            . '<label><span>Selektor für den Footer (Banner kommt davor)</span><input type="text" name="sel_footer" maxlength="120" value="' . self::esc(Config::selector($footer)) . '" placeholder="#footer"></label>'
            . '</div></details>';
    }

    /** neues Banner, das erste ist das Beispiel mit der orangenen Zeile @return array<string,mixed> */
    public static function blank(bool $example): array
    {
        $b = Config::defaults();
        if ($example) {
            $b = array_replace($b, ['name' => 'Hinweis über dem Footer', 'prefix' => 'Neues System:', 'text' => 'Da können noch Fehler passieren. Ist dir etwas aufgefallen, sag uns kurz Bescheid.', 'button_label' => 'Support', 'button_url' => '/kontakt']);
        } else {
            $b = array_replace($b, ['name' => 'Neues Banner', 'text' => 'Dein Text']);
        }

        return $b;
    }

    /**
     * @param list<array<string,mixed>> $banners
     * @param string $hidden fertige versteckte Felder (Nonce / Token), kommt vom System
     * @param callable(string):string $howto Anleitung zum selber platzieren, bekommt die ID, liefert HTML
     */
    public static function render(array $banners, string $action, string $hidden, callable $howto, string $extra = '', ?\DateTimeZone $zone = null): string
    {
        $banners = Config::sanitizeList($banners);
        $target = $action !== '' ? ' action="' . self::esc($action) . '"' : '';
        $html = '<form method="post"' . $target . ' class="mgdib-form">' . $hidden;
        // Enter im Textfeld soll speichern und nicht aus Versehen was anderes
        $html .= '<button type="submit" name="save" value="1" class="mgdib-sr" tabindex="-1" aria-hidden="true">Speichern</button>';
        if ($banners === []) {
            $html .= '<div class="mgd-ui-card"><h2>Noch kein Banner</h2><p>Mit „Banner hinzufügen“ legst du das erste an. Es ist schon wie die orangene Zeile über dem Footer vorbereitet.</p></div>';
        }
        foreach ($banners as $i => $b) {
            $html .= self::card($i, $b, $howto, $i === 0 || !$b['active'], $zone);
        }
        $html .= $extra . '<div class="mgdib-actions"><button type="submit" name="save" value="1" class="mgd-ui-btn mgd-ui-btn--primary">Speichern</button>';
        if (count($banners) < Config::MAX_BANNERS) {
            $html .= '<button type="submit" name="add" value="1" class="mgd-ui-btn">Banner hinzufügen</button>';
        }

        return $html . '</div></form>';
    }

    /** @param array<string,mixed> $b */
    private static function card(int $i, array $b, callable $howto, bool $open, ?\DateTimeZone $zone): string
    {
        $n = "banner[$i]";
        $title = $b['name'] !== '' ? $b['name'] : 'Banner ' . $b['id'];
        $state = Config::schedule($b, null, $zone);
        $pill = match (true) {
            !$b['active'] => '<span class="mgd-ui-pill">Aus</span>',
            $state === 'planned' => '<span class="mgd-ui-pill">Geplant</span>',
            $state === 'expired' => '<span class="mgd-ui-pill">Abgelaufen</span>',
            $state === 'invalid' => '<span class="mgd-ui-pill">Zeitraum prüfen</span>',
            default => '<span class="mgd-ui-pill mgd-ui-pill--ok">Aktiv</span>',
        };
        $h = '<details class="mgd-ui-card mgdib-card"' . ($open ? ' open' : '') . '><summary><span class="mgdib-title">' . self::esc($title) . '</span> ' . $pill . '</summary>';
        $h .= '<input type="hidden" name="' . $n . '[id]" value="' . self::esc($b['id']) . '">';

        $preview = $b;
        $preview['closable'] = false;
        // Vorschau auch wenn zeitlich noch nicht dran
        $preview['start'] = $preview['end'] = '';
        $h .= '<div class="mgdib-preview" data-mgdib-preview inert>' . Renderer::render($preview) . '</div>';
        foreach (Config::contrastWarnings($b) as $w) {
            $h .= '<p class="mgd-ui-wait" role="status">' . self::esc($w) . '</p>';
        }

        $h .= self::check($n, 'active', 'Banner anzeigen', $b['active']);
        $h .= '<h3>Inhalt</h3><div class="mgdib-grid">';
        $h .= self::input($n, 'name', 'Interner Name (sieht kein Besucher)', $b['name'], 60);
        $h .= self::input($n, 'prefix', 'Fetter Anfang', $b['prefix'], 80);
        $h .= '<label class="mgdib-wide"><span>Text</span><textarea name="' . $n . '[text]" rows="2" maxlength="500" data-mgdib-field="text">' . self::esc($b['text']) . '</textarea></label>';
        $h .= self::input($n, 'button_label', 'Knopf-Beschriftung (leer = kein Knopf)', $b['button_label'], 40);
        $h .= self::input($n, 'button_url', 'Knopf-Link (https://…, /seite, mailto: oder tel:)', $b['button_url'], 500);
        $h .= '</div>';
        if ($b['button_label'] !== '' && $b['button_url'] === '') {
            $h .= '<p class="mgd-ui-wait" role="status">Der Knopf wird noch nicht angezeigt: Es fehlt ein gültiger Link.</p>';
        }
        $h .= self::check($n, 'button_new_tab', 'Link in neuem Tab öffnen', $b['button_new_tab']);

        $h .= '<h3>Zeitraum</h3><div class="mgdib-grid">';
        $h .= self::when($n, 'start', 'Zeigen ab (leer = sofort)', $b['start']);
        $h .= self::when($n, 'end', 'Zeigen bis (leer = dauerhaft)', $b['end']);
        $h .= '</div><p>Beide Felder leer lassen: Das Banner bleibt dauerhaft. Es gilt die Uhrzeit vom Shop'
            . ' (Zeitzone ' . self::esc($zone?->getName() ?? date_default_timezone_get()) . ').</p>';
        if ($state === 'invalid') {
            $h .= '<p class="mgd-ui-wait" role="status">Das Ende liegt vor dem Anfang, deshalb wird das Banner nicht angezeigt.</p>';
        }

        $h .= '<h3>Platz</h3><div class="mgdib-grid">';
        $h .= self::select($n, 'position', 'Wo soll das Banner erscheinen?', $b['position']);
        $h .= self::select($n, 'visibility', 'Auf welchen Seiten?', $b['visibility']);
        $h .= '</div><div class="mgdib-howto">' . $howto($b['id']) . '</div>';

        $h .= '<h3>Aussehen</h3><div class="mgdib-grid">';
        $h .= '<label><span>Farbvorlage übernehmen (beim Speichern)</span><select name="' . $n . '[preset]"><option value="">Eigene Farben behalten</option>';
        foreach (Config::presets() as $key => $p) {
            $h .= '<option value="' . $key . '">' . self::esc($p['label']) . '</option>';
        }
        $h .= '</select></label>';
        $h .= self::select($n, 'layout', 'Anordnung', $b['layout']);
        $h .= self::select($n, 'gradient', 'Verlauf', $b['gradient']);
        foreach (self::COLORS as $key => $label) {
            $h .= '<label><span>' . self::esc($label) . '</span><input type="color" name="' . $n . '[' . $key . ']" value="' . self::esc($b[$key]) . '" data-mgdib-field="' . $key . '"></label>';
        }
        $h .= '</div>' . self::check($n, 'closable', 'Besucher dürfen das Banner schließen', $b['closable']);
        $h .= '<hr>' . self::check($n, 'delete', 'Dieses Banner beim Speichern löschen', false);

        return $h . '</details>';
    }

    private static function input(string $n, string $key, string $label, string $value, int $max): string
    {
        return '<label><span>' . self::esc($label) . '</span><input type="text" name="' . $n . '[' . $key . ']" value="' . self::esc($value) . '" maxlength="' . $max . '" data-mgdib-field="' . $key . '"></label>';
    }

    // Datum + Uhrzeit Feld
    private static function when(string $n, string $key, string $label, string $value): string
    {
        return '<label><span>' . self::esc($label) . '</span><input type="datetime-local" name="' . $n . '[' . $key . ']" value="' . self::esc(substr($value, 0, 16)) . '" min="2000-01-01T00:00" max="2100-12-31T23:59"></label>';
    }

    private static function select(string $n, string $key, string $label, string $value): string
    {
        $h = '<label><span>' . self::esc($label) . '</span><select name="' . $n . '[' . $key . ']" data-mgdib-field="' . $key . '">';
        foreach (self::LABELS[$key] as $v => $text) {
            $h .= '<option value="' . $v . '"' . ($v === $value ? ' selected' : '') . '>' . self::esc($text) . '</option>';
        }

        return $h . '</select></label>';
    }

    private static function check(string $n, string $key, string $label, bool $on): string
    {
        return '<label class="mgdib-check"><input type="checkbox" name="' . $n . '[' . $key . ']" value="1"' . ($on ? ' checked' : '') . ' data-mgdib-field="' . $key . '"><span>' . self::esc($label) . '</span></label>';
    }

    private static function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
