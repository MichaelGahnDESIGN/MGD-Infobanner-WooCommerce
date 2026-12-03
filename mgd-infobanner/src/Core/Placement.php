<?php

declare(strict_types=1);

namespace Mgd\Infobanner\Core;

/**
 * Welche globalen Banner kommen auf die aktuelle Seite
 */
final class Placement
{
    /**
     * @param list<array<string,mixed>> $banners
     * @param array{types?:list<string>,path?:string} $page was ist das für eine Seite
     * @return array<string,string> Position => fertiges HTML
     */
    public static function collect(array $banners, array $page, ?int $now = null, ?\DateTimeZone $zone = null): array
    {
        $out = [];
        foreach (Config::sanitizeList($banners) as $b) {
            if (!$b['active'] || $b['position'] === 'none') {
                continue;
            }
            if (!Config::onPage($b, $page)) {
                continue;
            }
            $html = Renderer::render($b, true, $now, $zone);
            if ($html !== '') {
                $out[$b['position']] = ($out[$b['position']] ?? '') . $html;
            }
        }
        // mehrere unten festgeklebte in eine Box, sonst liegen sie übereinander
        if (isset($out['bottom_fixed'])) {
            $out['bottom_fixed'] = '<div class="mgdib-dock">' . $out['bottom_fixed'] . '</div>';
        }

        return $out;
    }
}
