<?php

declare(strict_types=1);

namespace Mgd\Infobanner\Core;

/**
 * Banner Einstellungen - alles was reinkommt geht hier durch
 */
final class Config
{
    public const MAX_BANNERS = 10;

    public const POSITIONS = ['above_footer', 'below_header', 'top', 'bottom_fixed', 'none'];
    public const VISIBILITY = ['all', 'home', 'no_checkout'];
    public const LAYOUTS = ['center', 'left', 'split', 'stack'];
    public const GRADIENTS = ['none', 'middle', 'horizontal', 'diagonal', 'vertical'];

    /* Längen Limits */
    private const LENGTHS = ['name' => 60, 'prefix' => 80, 'text' => 500, 'button_label' => 40];
    private const URL_LENGTH = 500;

    /** @return array<string,mixed> */
    public static function defaults(): array
    {
        // Standard = die orangene Zeile über dem Footer
        return [
            'id' => '',
            'name' => '',
            'active' => false,
            'position' => 'above_footer',
            'visibility' => 'all',
            'layout' => 'center',
            'prefix' => '',
            'text' => '',
            'button_label' => '',
            'button_url' => '',
            'button_new_tab' => false,
            'closable' => false,
            'start' => '',
            'end' => '',
            'gradient' => 'middle',
            'color1' => '#ff9d24',
            'color2' => '#ff7a00',
            'text_color' => '#1a1a2b',
            'button_bg' => '#1a1a2b',
            'button_color' => '#ffffff',
        ];
    }

    /** Farbvorlagen @return array<string,array<string,string>> */
    public static function presets(): array
    {
        return [
            'orange' => ['label' => 'Orange', 'gradient' => 'middle', 'color1' => '#ff9d24', 'color2' => '#ff7a00', 'text_color' => '#1a1a2b', 'button_bg' => '#1a1a2b', 'button_color' => '#ffffff'],
            'anthrazit' => ['label' => 'Anthrazit', 'gradient' => 'horizontal', 'color1' => '#25262a', 'color2' => '#3b2629', 'text_color' => '#ffffff', 'button_bg' => '#d6c49a', 'button_color' => '#25262a'],
            'blau' => ['label' => 'Blau', 'gradient' => 'horizontal', 'color1' => '#101c3f', 'color2' => '#2a48b8', 'text_color' => '#ffffff', 'button_bg' => '#ffffff', 'button_color' => '#101c3f'],
            'gruen' => ['label' => 'Grün', 'gradient' => 'none', 'color1' => '#14603a', 'color2' => '#14603a', 'text_color' => '#ffffff', 'button_bg' => '#ffffff', 'button_color' => '#14603a'],
            'rot' => ['label' => 'Rot', 'gradient' => 'none', 'color1' => '#b01214', 'color2' => '#b01214', 'text_color' => '#ffffff', 'button_bg' => '#ffffff', 'button_color' => '#8c0e10'],
            'hell' => ['label' => 'Hell', 'gradient' => 'none', 'color1' => '#fff4d6', 'color2' => '#fff4d6', 'text_color' => '#2b2b2b', 'button_bg' => '#2b2b2b', 'button_color' => '#ffffff'],
        ];
    }

    /**
     * @param array<string,mixed> $in
     * @return array<string,mixed>
     */
    public static function sanitize(array $in): array
    {
        $d = self::defaults();
        $out = $d;
        $out['id'] = self::id($in['id'] ?? '');
        foreach (self::LENGTHS as $key => $max) {
            $out[$key] = self::line($in[$key] ?? '', $max);
        }
        foreach (['active', 'button_new_tab', 'closable'] as $key) {
            $out[$key] = self::bool($in[$key] ?? $d[$key]);
        }
        $out['position'] = self::choice($in['position'] ?? '', self::POSITIONS, $d['position']);
        $out['visibility'] = self::choice($in['visibility'] ?? '', self::VISIBILITY, $d['visibility']);
        $out['layout'] = self::choice($in['layout'] ?? '', self::LAYOUTS, $d['layout']);
        $out['gradient'] = self::choice($in['gradient'] ?? '', self::GRADIENTS, $d['gradient']);
        foreach (['color1', 'color2', 'text_color', 'button_bg', 'button_color'] as $key) {
            $out[$key] = self::color($in[$key] ?? '', $d[$key]);
        }
        $out['button_url'] = self::url($in['button_url'] ?? '');
        $out['start'] = self::date($in['start'] ?? '');
        $out['end'] = self::date($in['end'] ?? '', true);

        return $out;
    }

    /**
     * Liste säubern, jede ID nur einmal
     *
     * @param mixed $list
     * @return list<array<string,mixed>>
     */
    public static function sanitizeList(mixed $list): array
    {
        if (!is_array($list)) {
            return [];
        }
        $out = [];
        $used = [];
        foreach (array_values($list) as $row) {
            if (!is_array($row) || count($out) >= self::MAX_BANNERS) {
                continue;
            }
            $banner = self::sanitize($row);
            $id = $banner['id'];
            for ($n = 1; $id === '' || isset($used[$id]); $n++) {
                $id = (string) $n;
            }
            $banner['id'] = $id;
            $used[$id] = true;
            $out[] = $banner;
        }

        return $out;
    }

    public static function id(mixed $value): string
    {
        $v = is_scalar($value) ? strtolower(trim((string) $value)) : '';

        return preg_match('/^[a-z0-9][a-z0-9_-]{0,31}$/', $v) === 1 ? $v : '';
    }

    // eine Zeile Klartext, keine Steuerzeichen
    public static function line(mixed $value, int $max): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $v = (string) $value;
        if (!mb_check_encoding($v, 'UTF-8')) {
            return '';
        }
        $v = (string) preg_replace('/[\p{Cc}\x{2028}\x{2029}\x{202A}-\x{202E}\x{2066}-\x{2069}]+/u', ' ', $v);

        return trim(mb_substr(trim($v), 0, $max, 'UTF-8'));
    }

    public static function color(mixed $value, string $fallback): string
    {
        $v = is_scalar($value) ? strtolower(trim((string) $value)) : '';
        // OPC Farbwähler liefert rgb() / rgba(), Deckkraft fliegt raus
        if (preg_match('/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*(?:,\s*[\d.]+\s*)?\)$/D', $v, $m) === 1) {
            return max($m[1], $m[2], $m[3]) <= 255 ? sprintf('#%02x%02x%02x', $m[1], $m[2], $m[3]) : $fallback;
        }
        if (preg_match('/^#[0-9a-f]{8}$/D', $v) === 1) {
            $v = substr($v, 0, 7);
        }
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/D', $v, $m) === 1) {
            return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
        }

        return preg_match('/^#[0-9a-f]{6}$/D', $v) === 1 ? $v : $fallback;
    }

    /**
     * Link Prüfung: nur http(s), mailto, tel oder Pfad im Shop. Alles andere fliegt raus.
     */
    public static function url(mixed $value): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $v = trim((string) $value);
        if ($v === '' || strlen($v) > self::URL_LENGTH || !mb_check_encoding($v, 'UTF-8')) {
            return '';
        }
        // keine Leerzeichen, Steuerzeichen, Backslash (Browser machen daraus //)
        if (preg_match('/[\s\p{Cc}\\\\"<>`]/u', $v) === 1) {
            return '';
        }
        if (stripos($v, 'www.') === 0) {
            $v = 'https://' . $v;
        }
        if (preg_match('~^https?://[^/?#@]+(?:[/?#]|$)~i', $v) === 1) {
            return $v;
        }
        if (preg_match('~^mailto:[^/?#:]+@[^/:]+$~i', $v) === 1 || preg_match('~^mailto:[^/:]+@[^/:?]+\?~i', $v) === 1) {
            return $v;
        }
        if (preg_match('~^tel:\+?[0-9().\-/]+$~i', $v) === 1) {
            return $v;
        }
        if ($v[0] === '#' || $v[0] === '?') {
            return $v;
        }
        if ($v[0] === '/' && !str_starts_with($v, '//')) {
            return $v;
        }

        return '';
    }

    // einfacher CSS Selektor für "eigene Stelle", mehr nicht
    public static function selector(mixed $value): string
    {
        $v = is_string($value) ? trim($value) : '';

        return preg_match('/^[A-Za-z0-9#.\-_ >\[\]="\']{1,120}$/D', $v) === 1 ? $v : '';
    }

    /**
     * Zeitpunkt für "Zeigen ab / bis": 2026-12-05T10:00, 05.12.2026 10:00 oder nur Datum
     * Rückgabe '' = leer oder Quatsch
     */
    public static function date(mixed $value, bool $isEnd = false): string
    {
        $v = is_scalar($value) ? trim((string) $value) : '';
        if (preg_match('/^(\d{4})-(\d\d)-(\d\d)(?:[T ](\d\d):(\d\d)(?::\d\d(?:\.\d+)?)?(Z|[+-]\d\d:?\d\d)?)?$/D', $v, $m) === 1) {
            [$y, $mon, $day, $h, $min, $zone] = [(int) $m[1], (int) $m[2], (int) $m[3], $m[4] ?? '', $m[5] ?? '', $m[6] ?? ''];
        } elseif (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})(?:,?\s+(\d{1,2}):(\d\d))?(?:\s*Uhr)?$/D', $v, $m) === 1) {
            [$y, $mon, $day, $h, $min, $zone] = [(int) $m[3], (int) $m[2], (int) $m[1], $m[4] ?? '', $m[5] ?? '', ''];
        } else {
            return '';
        }
        // nur Datum: Anfang = Tagesbeginn, Ende = Tagesende
        $h = $h === '' ? ($isEnd ? 23 : 0) : (int) $h;
        $min = $min === '' ? ($isEnd ? 59 : 0) : (int) $min;
        if ($y < 2000 || $y > 2100 || !checkdate($mon, $day, $y) || $h > 23 || $min > 59) {
            return '';
        }

        return sprintf('%04d-%02d-%02dT%02d:%02d', $y, $mon, $day, $h, $min) . $zone;
    }

    // Unix Zeit, ohne Zeitzone im Wert gilt die vom Shop
    public static function timestamp(string $date, ?\DateTimeZone $zone = null): ?int
    {
        if ($date === '') {
            return null;
        }
        try {
            return (new \DateTimeImmutable($date, $zone))->getTimestamp();
        } catch (\Exception) {
            return null;
        }
    }

    /**
     * Wo steht das Banner zeitlich: running, planned, expired oder invalid (Ende vor Anfang)
     *
     * @param array<string,mixed> $banner
     */
    public static function schedule(array $banner, ?int $now = null, ?\DateTimeZone $zone = null): string
    {
        $now ??= time();
        $start = self::timestamp(self::date($banner['start'] ?? ''), $zone);
        $end = self::timestamp(self::date($banner['end'] ?? '', true), $zone);
        if ($start !== null && $end !== null && $end <= $start) {
            return 'invalid';
        }
        if ($end !== null && $now >= $end) {
            return 'expired';
        }

        return $start !== null && $now < $start ? 'planned' : 'running';
    }

    public static function bool(mixed $value): bool
    {
        return in_array($value, [true, 1, '1', 'true', 'on', 'yes', 'ja'], true);
    }

    /** @param list<string> $allowed */
    private static function choice(mixed $value, array $allowed, string $fallback): string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : $fallback;
    }

    /* Kontrast nach WCAG */
    public static function contrast(string $a, string $b): float
    {
        $la = self::luminance(self::color($a, '#000000'));
        $lb = self::luminance(self::color($b, '#000000'));

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    private static function luminance(string $hex): float
    {
        $sum = 0.0;
        foreach ([[1, 0.2126], [3, 0.7152], [5, 0.0722]] as [$pos, $weight]) {
            $c = hexdec(substr($hex, $pos, 2)) / 255;
            $c = $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
            $sum += $weight * $c;
        }

        return $sum;
    }

    /**
     * Hinweise für schlecht lesbare Farben
     *
     * @param array<string,mixed> $banner
     * @return list<string>
     */
    public static function contrastWarnings(array $banner): array
    {
        $b = self::sanitize($banner);
        $backs = $b['gradient'] === 'none' ? [$b['color1']] : [$b['color1'], $b['color2']];
        $warn = [];
        $worst = min(array_map(static fn (string $c): float => self::contrast($b['text_color'], $c), $backs));
        if ($worst < 4.5) {
            $warn[] = sprintf('Die Schrift ist auf dem Hintergrund schwer lesbar (Kontrast %s : 1, empfohlen sind 4,5 : 1).', number_format($worst, 1, ',', ''));
        }
        $btn = self::contrast($b['button_color'], $b['button_bg']);
        if ($b['button_label'] !== '' && $btn < 4.5) {
            $warn[] = sprintf('Die Schrift auf dem Knopf ist schwer lesbar (Kontrast %s : 1, empfohlen sind 4,5 : 1).', number_format($btn, 1, ',', ''));
        }

        return $warn;
    }
}
