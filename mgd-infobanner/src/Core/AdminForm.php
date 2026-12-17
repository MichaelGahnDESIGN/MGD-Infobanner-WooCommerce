<?php

declare(strict_types=1);

namespace Mgd\Infobanner\Core;

/**
 * Einstellungs Formular - WordPress und JTL nutzen das gleiche
 */
final class AdminForm
{
    public const LABELS = [
        'position' => ['above_footer' => 'Direkt über dem Footer', 'below_header' => 'Unter dem Header (Menü)', 'top' => 'Ganz oben auf der Seite', 'bottom_fixed' => 'Unten am Bildschirm festgeklebt', 'product_before_buy' => 'Artikelseite: vor dem Kaufbereich', 'product_after_buy' => 'Artikelseite: nach dem Kaufbereich', 'cart_before_items' => 'Warenkorb: oberhalb der Artikel', 'cart_after_items' => 'Warenkorb: unterhalb der Artikel', 'none' => 'Nicht automatisch (nur selbst platzieren)'],
        'pages' => ['home' => 'Startseite', 'product' => 'Artikel-Seiten', 'category' => 'Kategorie-Seiten', 'content' => 'Inhalts-Seiten (zum Beispiel Kontakt)', 'account' => 'Kundenkonto und Anmeldung', 'cart' => 'Warenkorbseite', 'checkout' => 'Warenkorb und Kasse'],
        'layout' => ['center' => 'Mittig: Text und Knopf nebeneinander', 'left' => 'Linksbündig', 'split' => 'Text links, Knopf rechts', 'stack' => 'Mittig: Knopf unter dem Text'],
        'gradient' => ['middle' => 'Verlauf: außen Farbe 1, Mitte Farbe 2', 'horizontal' => 'Verlauf von links nach rechts', 'diagonal' => 'Verlauf schräg', 'vertical' => 'Verlauf von oben nach unten', 'none' => 'Kein Verlauf (nur Farbe 1)'],
    ];

    private const STATES = ['running' => 'Aktiv', 'planned' => 'Geplant', 'expired' => 'Abgelaufen', 'invalid' => 'Zeitraum prüfen', 'off' => 'Aus'];

    private const COLORS = ['color1' => 'Hintergrundfarbe 1', 'color2' => 'Hintergrundfarbe 2 (für den Verlauf)', 'text_color' => 'Schriftfarbe', 'button_bg' => 'Knopf-Farbe', 'button_color' => 'Knopf-Schrift'];

    /**
     * Liste aus dem abgeschickten Formular: ändern, löschen, duplizieren, neu
     *
     * @param array<string,mixed> $post schon ohne Slashes
     * @return list<array<string,mixed>>
     */
    public static function fromPost(array $post): array
    {
        $rows = is_array($post['banner'] ?? null) ? array_values($post['banner']) : [];
        $keep = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            // Häkchen die fehlen sind aus
            $row += ['active' => false, 'button_new_tab' => false, 'closable' => false, 'show_on' => [], 'hide_on' => []];
            $preset = Config::presets()[is_string($row['preset'] ?? null) ? $row['preset'] : ''] ?? null;
            if ($preset !== null) {
                unset($preset['label']);
                $row = array_replace($row, $preset);
            }
            $keep[] = $row;
        }
        $list = Config::sanitizeList($keep);
        // neue IDs immer hinter der höchsten, sonst erbt ein neues Banner die Nummer vom gelöschten
        $next = (string) (1 + max([0, ...array_map(static fn (array $b): int => (int) $b['id'], $list)]));

        $copy = Config::id($post['dup'] ?? '');
        if ($copy !== '' && count($list) < Config::MAX_BANNERS) {
            foreach ($list as $i => $b) {
                if ($b['id'] === $copy) {
                    $twin = array_replace($b, ['id' => $next, 'active' => false, 'name' => Config::line(self::title($b) . ' (Kopie)', 60)]);
                    array_splice($list, $i + 1, 0, [$twin]);
                    break;
                }
            }
        }

        $del = Config::id($post['del'] ?? '');
        $bulk = is_string($post['bulk'] ?? null) ? $post['bulk'] : '';
        $picked = array_filter(array_map([Config::class, 'id'], is_array($post['sel'] ?? null) ? $post['sel'] : []));
        $out = [];
        foreach ($list as $b) {
            $hit = in_array($b['id'], $picked, true);
            if (($del !== '' && $b['id'] === $del) || ($hit && $bulk === 'delete')) {
                continue;
            }
            if ($hit && ($bulk === 'on' || $bulk === 'off')) {
                $b['active'] = $bulk === 'on';
            }
            $out[] = $b;
        }

        if (isset($post['add']) && count($out) < Config::MAX_BANNERS) {
            $out[] = array_replace(self::blank($out === []), ['id' => $next]);
        }

        return Config::sanitizeList($out);
    }

    /**
     * Kam das Formular ganz an? PHP schneidet bei zu vielen Feldern still ab
     *
     * @param array<string,mixed> $post
     */
    public static function complete(array $post): bool
    {
        return ($post['mgdib_end'] ?? '') === '1';
    }

    /**
     * Welches Banner nach dem Speichern offen bleibt
     *
     * @param array<string,mixed> $post
     * @param list<array<string,mixed>> $banners Ergebnis von fromPost
     */
    public static function openId(array $post, array $banners): string
    {
        if (isset($post['add'])) {
            return $banners === [] ? '' : $banners[count($banners) - 1]['id'];
        }
        $open = Config::id($post['open'] ?? '');

        return in_array($open, array_column($banners, 'id'), true) ? $open : '';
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
     * @param string $open ID vom Banner das gerade bearbeitet wird
     */
    public static function render(array $banners, string $action, string $hidden, callable $howto, string $extra = '', ?\DateTimeZone $zone = null, string $open = ''): string
    {
        $banners = Config::sanitizeList($banners);
        $target = $action !== '' ? ' action="' . self::esc($action) . '"' : '';
        $html = '<form method="post"' . $target . ' class="mgdib-form">' . $hidden;
        // Enter im Textfeld soll speichern und nicht aus Versehen was löschen
        $html .= '<button type="submit" name="save" value="1" class="mgdib-sr" tabindex="-1" aria-hidden="true">Speichern</button>';
        $html .= '<input type="hidden" name="open" value="' . self::esc(Config::id($open)) . '" data-mgdib-open>';
        $full = count($banners) >= Config::MAX_BANNERS;
        $html .= self::overview($banners, $full, $zone);
        $html .= '<div class="mgdib-editors">';
        foreach ($banners as $b) {
            $html .= self::card($b, $howto, $b['id'] === $open, $full, $zone);
        }
        $html .= '</div>' . $extra . '<div class="mgdib-actions"><button type="submit" name="save" value="1" class="mgd-ui-btn mgd-ui-btn--primary">Speichern</button>'
            . '<button type="button" class="mgd-ui-btn mgdib-back" data-mgdib-back>Zurück zur Übersicht</button>';

        // Wächter ganz am Ende
        return $html . '</div><input type="hidden" name="mgdib_end" value="1"></form>';
    }

    /** @param list<array<string,mixed>> $banners */
    private static function overview(array $banners, bool $full, ?\DateTimeZone $zone): string
    {
        $add = $full
            ? '<p class="mgdib-muted">Mehr als ' . Config::MAX_BANNERS . ' Banner gehen nicht.</p>'
            : '<button type="submit" name="add" value="1" class="mgd-ui-btn">Banner hinzufügen</button>';
        $h = '<section class="mgd-ui-card mgdib-overview"><div class="mgdib-overview__head"><h2>Deine Banner</h2>' . $add . '</div>';
        if ($banners === []) {
            return $h . '<p>Noch kein Banner. Mit „Banner hinzufügen“ legst du das erste an. Es ist schon wie die orangene Zeile über dem Footer vorbereitet.</p></section>';
        }
        // Suche + Filter haben keine Namen, werden nicht mitgeschickt
        $h .= '<div class="mgdib-tools" data-mgdib-tools><label><span>Suchen</span><input type="search" data-mgdib-search placeholder="Name oder Text"></label>'
            . '<label><span>Status</span><select data-mgdib-filter="state"><option value="">Alle</option>';
        foreach (self::STATES as $key => $label) {
            $h .= '<option value="' . $key . '">' . $label . '</option>';
        }
        $h .= '</select></label><label><span>Platz</span><select data-mgdib-filter="pos"><option value="">Alle</option>';
        foreach (self::LABELS['position'] as $key => $label) {
            $h .= '<option value="' . $key . '">' . self::esc($label) . '</option>';
        }
        $h .= '</select></label></div>';
        $h .= '<label class="mgdib-check mgdib-all"><input type="checkbox" data-mgdib-all><span>Alle angezeigten auswählen</span></label>';
        $h .= '<table class="mgdib-table"><thead><tr><th scope="col">Banner</th><th scope="col">Status</th><th scope="col">Wo</th><th scope="col">Zeitraum</th></tr></thead><tbody>';
        foreach ($banners as $b) {
            $h .= self::row($b, $full, $zone);
        }
        $h .= '</tbody></table><p class="mgdib-none" data-mgdib-none hidden>Kein Banner passt zu Suche und Filter.</p>';

        return $h . '<div class="mgdib-bulk"><span data-mgdib-count role="status">Ausgewählte Banner:</span>'
            . '<button type="submit" name="bulk" value="on" class="mgd-ui-btn" data-mgdib-bulk>Einschalten</button>'
            . '<button type="submit" name="bulk" value="off" class="mgd-ui-btn" data-mgdib-bulk>Ausschalten</button>'
            . '<button type="submit" name="bulk" value="delete" class="mgd-ui-btn mgdib-danger" data-mgdib-bulk data-mgdib-confirm="bulk">Ausgewählte löschen</button></div></section>';
    }

    /** @param array<string,mixed> $b */
    private static function row(array $b, bool $full, ?\DateTimeZone $zone): string
    {
        $id = self::esc($b['id']);
        $title = self::title($b);
        $state = self::state($b, $zone);
        $mini = Renderer::render(self::still($b));
        $search = mb_strtolower($title . ' ' . $b['prefix'] . ' ' . $b['text'] . ' ' . $b['button_label']);

        return '<tr data-mgdib-row data-state="' . $state . '" data-pos="' . $b['position'] . '" data-search="' . self::esc($search) . '">'
            . '<td class="mgdib-cell"><strong class="mgdib-name">' . self::esc($title) . '</strong>'
            . '<div class="mgdib-mini" inert>' . ($mini !== '' ? $mini : '<p class="mgdib-muted">Noch ohne Text</p>') . '</div>'
            . '<div class="mgdib-rowbtns"><label class="mgdib-check"><input type="checkbox" name="sel[]" value="' . $id . '" data-mgdib-pick><span>Auswählen<span class="mgdib-sr"> ' . self::esc($title) . '</span></span></label>'
            . '<button type="button" class="mgd-ui-btn" data-mgdib-edit="' . $id . '">Bearbeiten</button>'
            . ($full ? '' : '<button type="submit" name="dup" value="' . $id . '" class="mgd-ui-btn">Duplizieren</button>')
            . '<button type="submit" name="del" value="' . $id . '" class="mgd-ui-btn mgdib-danger" data-mgdib-confirm="' . self::esc($title) . '">Löschen</button></div></td>'
            . '<td data-label="Status">' . self::pill($state) . '</td>'
            . '<td data-label="Wo">' . self::esc(self::LABELS['position'][$b['position']]) . '<br><span class="mgdib-muted">' . self::esc(self::pagesText($b)) . '</span></td>'
            . '<td data-label="Zeitraum">' . self::esc(self::timeText($b)) . '</td></tr>';
    }

    /** @param array<string,mixed> $b */
    private static function title(array $b): string
    {
        return $b['name'] !== '' ? $b['name'] : 'Banner ' . $b['id'];
    }

    // Vorschau auch wenn zeitlich noch nicht dran
    /** @param array<string,mixed> $b @return array<string,mixed> */
    private static function still(array $b): array
    {
        return array_replace($b, ['closable' => false, 'start' => '', 'end' => '']);
    }

    /** @param array<string,mixed> $b */
    private static function state(array $b, ?\DateTimeZone $zone): string
    {
        if (!$b['active']) {
            return 'off';
        }

        return Config::schedule($b, null, $zone);
    }

    private static function pill(string $state): string
    {
        return '<span class="mgd-ui-pill' . ($state === 'running' ? ' mgd-ui-pill--ok' : '') . '">' . self::STATES[$state] . '</span>';
    }

    /** Kurztext für die Tabelle @param array<string,mixed> $b */
    public static function pagesText(array $b): string
    {
        $words = static function (array $types, string $paths): string {
            $out = array_map(static fn (string $t): string => preg_replace('/ \(.*$/', '', self::LABELS['pages'][$t]) ?? '', $types);
            $n = $paths === '' ? 0 : substr_count($paths, "\n") + 1;
            if ($n > 0) {
                $out[] = $n === 1 ? '1 bestimmte Seite' : $n . ' bestimmte Seiten';
            }

            return implode(', ', $out);
        };
        $show = in_array('all', $b['show_on'], true) ? 'Alle Seiten' : $words($b['show_on'], $b['show_paths']);
        $hide = $words($b['hide_on'], $b['hide_paths']);

        return $show . ($hide !== '' ? ' · ohne ' . $hide : '');
    }

    /** @param array<string,mixed> $b */
    private static function timeText(array $b): string
    {
        $nice = static fn (string $d): string => preg_replace('/^(\d{4})-(\d\d)-(\d\d)T(\d\d:\d\d).*$/', '$3.$2.$1 $4', $d) ?? $d;
        if ($b['start'] === '' && $b['end'] === '') {
            return 'dauerhaft';
        }

        return trim(($b['start'] !== '' ? 'ab ' . $nice($b['start']) : '') . ' ' . ($b['end'] !== '' ? 'bis ' . $nice($b['end']) : ''));
    }

    /** @param array<string,mixed> $b */
    private static function card(array $b, callable $howto, bool $open, bool $full, ?\DateTimeZone $zone): string
    {
        $id = self::esc($b['id']);
        $n = 'banner[' . $id . ']';
        $title = self::title($b);
        $state = self::state($b, $zone);
        $h = '<details class="mgd-ui-card mgdib-card mgdib-editor" id="mgdib-b-' . $id . '" data-mgdib-id="' . $id . '"' . ($open ? ' open' : '') . '><summary><span class="mgdib-title">' . self::esc($title) . '</span> ' . self::pill($state) . '</summary>';
        $h .= '<input type="hidden" name="' . $n . '[id]" value="' . $id . '">';

        // Vorschau klebt beim Scrollen oben
        $h .= '<div class="mgdib-stick"><span class="mgdib-stick__label">Live-Vorschau</span><div class="mgdib-preview" data-mgdib-preview inert>' . Renderer::render(self::still($b)) . '</div></div>';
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
        $h .= '</div><div class="mgdib-howto">' . $howto($b['id']) . '</div>';

        $h .= '<h3>Auf welchen Seiten?</h3><div class="mgdib-grid">';
        $h .= '<fieldset data-mgdib-show><legend>Hier zeigen</legend>' . self::box($n, 'show_on', 'all', 'Alle Seiten', in_array('all', $b['show_on'], true));
        foreach (self::LABELS['pages'] as $key => $label) {
            $h .= self::box($n, 'show_on', $key, $label, in_array($key, $b['show_on'], true));
        }
        $h .= self::area($n, 'show_paths', 'Zusätzlich auf bestimmten Seiten', $b['show_paths']) . '</fieldset>';
        $h .= '<fieldset><legend>Hier nie zeigen</legend>';
        foreach (self::LABELS['pages'] as $key => $label) {
            $h .= self::box($n, 'hide_on', $key, $label, in_array($key, $b['hide_on'], true));
        }
        $h .= self::area($n, 'hide_paths', 'Bestimmte Seiten ausschließen', $b['hide_paths']) . '</fieldset>';
        $h .= '</div><p>Bestimmte Seiten: eine Adresse pro Zeile, zum Beispiel <code>/kontakt</code>. Ein Stern am Ende wie <code>/sale/*</code> gilt für alles darunter.'
            . ' Für einzelne Seiten „Alle Seiten“ abhaken. Ist gar nichts gewählt, gilt „Alle Seiten“. Ausschließen gewinnt immer.</p>';

        $h .= '<h3>Aussehen</h3><div class="mgdib-grid">';
        $h .= '<label><span>Farbvorlage</span><select name="' . $n . '[preset]" data-mgdib-preset><option value="">Eigene Farben behalten</option>';
        foreach (Config::presets() as $key => $p) {
            $label = $p['label'];
            unset($p['label']);
            $h .= '<option value="' . $key . '" data-set="' . self::esc((string) json_encode($p)) . '">' . self::esc($label) . '</option>';
        }
        $h .= '</select></label>';
        $h .= self::select($n, 'layout', 'Anordnung', $b['layout']);
        $h .= self::select($n, 'gradient', 'Verlauf', $b['gradient']);
        foreach (self::COLORS as $key => $label) {
            $h .= '<label><span>' . self::esc($label) . '</span><input type="color" name="' . $n . '[' . $key . ']" value="' . self::esc($b[$key]) . '" data-mgdib-field="' . $key . '"></label>';
        }
        $h .= '</div>' . self::check($n, 'closable', 'Besucher dürfen das Banner schließen', $b['closable']);
        $h .= '<hr><div class="mgdib-actions">' . ($full ? '' : '<button type="submit" name="dup" value="' . $id . '" class="mgd-ui-btn">Duplizieren</button>')
            . '<button type="submit" name="del" value="' . $id . '" class="mgd-ui-btn mgdib-danger" data-mgdib-confirm="' . self::esc($title) . '">Dieses Banner löschen</button></div>';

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

    // Häkchen in einer Mehrfach Auswahl
    private static function box(string $n, string $key, string $value, string $label, bool $on): string
    {
        return '<label class="mgdib-check"><input type="checkbox" name="' . $n . '[' . $key . '][]" value="' . $value . '"' . ($on ? ' checked' : '') . '><span>' . self::esc($label) . '</span></label>';
    }

    private static function area(string $n, string $key, string $label, string $value): string
    {
        return '<label class="mgdib-area"><span>' . self::esc($label) . '</span><textarea name="' . $n . '[' . $key . ']" rows="3" placeholder="/kontakt&#10;/sale/*" spellcheck="false">' . self::esc($value) . '</textarea></label>';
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
