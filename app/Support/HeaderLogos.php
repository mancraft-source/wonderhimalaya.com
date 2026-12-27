<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

/** Certification and membership logos in the site header (admin → Settings → Site settings → Header). */
final class HeaderLogos
{
    public const MAX = 3;

    /** Shown until the settings are saved for the first time. Paths under images/ ship with the site; others are uploads. */
    public const DEFAULTS = [
        ['image' => 'images/brand/aff-travelife.webp', 'name' => 'Travelife – Sustainability in tourism', 'url' => null],
    ];

    /** @return array<int, array{src: string, name: string, url: ?string}> */
    public static function all(): array
    {
        return collect((array) Setting::get('header.logos', self::DEFAULTS))
            ->filter(fn (mixed $logo): bool => is_array($logo) && filled($logo['image'] ?? null))
            ->take(self::MAX)
            ->map(fn (array $logo): array => [
                'src' => self::src($logo['image']),
                'name' => (string) ($logo['name'] ?? ''),
                'url' => preg_match('~^https?://~i', (string) ($logo['url'] ?? '')) ? $logo['url'] : null,
            ])->values()->all();
    }

    public static function src(string $path): string
    {
        return self::shipsWithSite($path) ? asset($path) : Storage::disk('public')->url($path);
    }

    public static function shipsWithSite(string $path): bool
    {
        return str_starts_with($path, 'images/');
    }
}
