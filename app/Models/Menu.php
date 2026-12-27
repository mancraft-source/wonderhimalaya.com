<?php

namespace App\Models;

use App\Support\Navigation\MenuResolver;
use App\Support\Navigation\MenuTree;
use App\Support\Navigation\StarterHeaderMenu;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Menu extends Model
{
    public const HEADER = 'header';

    private const HEADER_CACHE_KEY = 'menu.header.links';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['items' => 'array'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::flushCache());
        static::deleted(fn () => self::flushCache());
    }

    /**
     * Resolved header links; the starter menu is used until a header menu is saved in the admin.
     *
     * @return array<int, array{label: string, url: ?string, meta: ?string, new_tab: bool, children: array<int, mixed>}>
     */
    public static function headerLinks(): array
    {
        return Cache::remember(self::HEADER_CACHE_KEY, now()->addMinutes(30), function (): array {
            $menu = self::where('location', self::HEADER)->first();

            return (new MenuResolver($menu ? MenuTree::normalize($menu->items) : StarterHeaderMenu::items()))->resolve();
        });
    }

    /** Also called when a record the menu can link to changes (see AppServiceProvider). */
    public static function flushCache(): void
    {
        Cache::forget(self::HEADER_CACHE_KEY);
    }
}
