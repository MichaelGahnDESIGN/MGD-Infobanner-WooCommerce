<?php

declare(strict_types=1);

namespace Mgd\Infobanner;

use Mgd\Infobanner\Core\Config;

/**
 * Speicher: alles in einer Option
 */
final class Banners
{
    public const OPTION = 'mgd_infobanner';

    /** @return array{banners:list<array<string,mixed>>,sel_header:string,sel_footer:string} */
    public static function load(): array
    {
        $raw = get_option(self::OPTION, []);
        $raw = is_array($raw) ? $raw : [];

        return [
            'banners' => Config::sanitizeList($raw['banners'] ?? []),
            'sel_header' => Config::selector($raw['sel_header'] ?? ''),
            'sel_footer' => Config::selector($raw['sel_footer'] ?? ''),
        ];
    }

    /** @param array<string,mixed> $data */
    public static function save(array $data): void
    {
        update_option(self::OPTION, [
            'banners' => Config::sanitizeList($data['banners'] ?? []),
            'sel_header' => Config::selector($data['sel_header'] ?? ''),
            'sel_footer' => Config::selector($data['sel_footer'] ?? ''),
        ], true);
    }

    /** @return array<string,mixed>|null */
    public static function find(string $id): ?array
    {
        foreach (self::load()['banners'] as $b) {
            if ($b['id'] === $id) {
                return $b;
            }
        }

        return null;
    }
}
