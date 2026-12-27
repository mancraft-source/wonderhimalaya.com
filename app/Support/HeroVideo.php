<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/** Background video of the homepage banner (admin → Content → Homepage → Hero). */
final class HeroVideo
{
    /** Ships with the site: a silent, looping cut of the company's own YouTube film. */
    public const DEFAULT = 'videos/home-hero.mp4';

    private const DEFAULT_POSTER = 'videos/home-hero.webp';

    /** Upright, lighter versions of the shipped video for phones. */
    private const DEFAULT_SMALL = 'videos/home-hero-small.mp4';

    private const DEFAULT_SMALL_POSTER = 'videos/home-hero-small.webp';

    private const MAX_KB = 51200;

    /**
     * The video to play, or null when the banner shows photos. Without a poster of its own, an uploaded
     * video starts from the first banner photo.
     *
     * @param  array<string, mixed>  $home
     * @return array{src: string, small: ?string, type: string, poster: ?string, small_poster: ?string}|null
     */
    public static function fromHome(array $home): ?array
    {
        $path = is_array($home['hero_video'] ?? null) ? reset($home['hero_video']) : ($home['hero_video'] ?? null);

        if (($home['hero_background'] ?? 'video') !== 'video' || blank($path)) {
            return null;
        }

        $shipped = $path === self::DEFAULT;
        $poster = Content::image($home['hero_video_poster'] ?? null);

        return [
            'src' => self::url($path),
            'small' => $shipped ? asset(self::DEFAULT_SMALL) : null,
            'type' => str_ends_with(strtolower($path), '.webm') ? 'video/webm' : 'video/mp4',
            'poster' => $poster ?? ($shipped ? asset(self::DEFAULT_POSTER) : null),
            'small_poster' => $shipped && ! $poster ? asset(self::DEFAULT_SMALL_POSTER) : null,
        ];
    }

    public static function url(string $path): string
    {
        return $path === self::DEFAULT ? asset($path) : (string) Content::image($path);
    }

    /** Largest upload in KB: our own limit, or the server's when that is lower. */
    public static function maxUploadKb(): int
    {
        return (int) min(self::MAX_KB, floor(UploadedFile::getMaxFilesize() / 1024));
    }
}
