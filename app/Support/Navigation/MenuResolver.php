<?php

namespace App\Support\Navigation;

use App\Models\Activity;
use App\Models\Destination;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Trip;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Turns stored menu items into ready-to-print links: names, addresses, trip lengths and package
 * counts are read from the linked records, so the menu follows changes made elsewhere in the admin.
 */
final class MenuResolver
{
    public const TYPES = [
        'trip' => 'Trip',
        'destination' => 'Destination or region',
        'activity' => 'Activity',
        'page' => 'Page',
        'post_category' => 'Journal category',
        'latest_posts' => 'Latest journal posts (automatic)',
        'url' => 'Custom link',
        'heading' => 'Text only (no link)',
    ];

    /** @var array<string, class-string<Model>> Types that point at a record. */
    public const MODELS = [
        'trip' => Trip::class,
        'destination' => Destination::class,
        'activity' => Activity::class,
        'page' => Page::class,
        'post_category' => PostCategory::class,
    ];

    private const LATEST_POSTS = 4;

    /** @var array<string, Collection<int, Model>> */
    private array $records = [];

    /** @param  array<int, array<string, mixed>>  $items */
    public function __construct(private array $items)
    {
        $ids = [];
        $collect = function (array $items) use (&$collect, &$ids): void {
            foreach ($items as $item) {
                if ($item['ref'] && isset(self::MODELS[$item['type']])) {
                    $ids[$item['type']][] = $item['ref'];
                }
                $collect($item['children']);
            }
        };
        $collect($items);

        foreach ($ids as $type => $refs) {
            $this->records[$type] = self::MODELS[$type]::query()->whereKey(array_unique($refs))->get()->keyBy('id');
        }
    }

    /**
     * Visible items for the website. Links to missing or unpublished records are dropped;
     * if such an item still has children it stays as a plain heading.
     *
     * @return array<int, array{label: string, url: ?string, meta: ?string, new_tab: bool, children: array<int, mixed>}>
     */
    public function resolve(): array
    {
        return $this->resolveItems($this->items);
    }

    /** @return array<int, array<string, mixed>> */
    private function resolveItems(array $items): array
    {
        $links = [];

        foreach ($items as $item) {
            if ($item['hidden']) {
                continue;
            }

            if ($item['type'] === 'latest_posts') {
                array_push($links, ...$this->latestPosts());

                continue;
            }

            $children = $this->resolveItems($item['children']);
            $url = $this->url($item);
            $label = $this->label($item);

            if ($label === '' || ($url === null && $children === [] && $item['type'] !== 'heading')) {
                continue;
            }

            $links[] = [
                'label' => $label,
                'url' => $url,
                'meta' => $item['show_meta'] ? $this->meta($item) : null,
                'new_tab' => $item['open_new_tab'],
                'children' => $children,
            ];
        }

        return $links;
    }

    /** The item's own label, or the linked record's name. */
    public function label(array $item): string
    {
        if ($item['label'] !== '') {
            return $item['label'];
        }

        if ($item['type'] === 'latest_posts') {
            return 'Latest journal posts';
        }

        $record = $this->record($item);

        return (string) match (true) {
            $record instanceof Trip, $record instanceof Page => $record->title,
            $record !== null => $record->getAttribute('name'),
            default => '',
        };
    }

    public function url(array $item): ?string
    {
        if ($item['type'] === 'url') {
            return match (true) {
                ! preg_match(MenuTree::URL_PATTERN, $item['url']) => null,
                str_starts_with($item['url'], '/') => url($item['url']),
                default => $item['url'],
            };
        }

        $record = $this->record($item);

        return match (true) {
            $record === null, ! $this->isLive($record) => null,
            $record instanceof PostCategory => route('blog.category', $record->slug),
            default => url($record->publicPath()),
        };
    }

    /** Trip length, or the number of packages in a region or activity. */
    public function meta(array $item): ?string
    {
        $record = $this->record($item);

        if ($record instanceof Trip) {
            return $record->durationLabel();
        }

        if ($record instanceof Destination) {
            $count = Trip::published()->whereHas('destinations', fn ($query) => $query
                ->where('destinations.id', $record->id)
                ->orWhere('destinations.parent_id', $record->id))->count();
        } elseif ($record instanceof Activity) {
            $count = $record->trips()->published()->count();
        } else {
            return null;
        }

        return $count ? $count.' '.str('package')->plural($count) : 'Made to order';
    }

    /** Why an item does not show on the website, for the admin (null = it shows). */
    public function problem(array $item): ?string
    {
        if (isset(self::MODELS[$item['type']])) {
            $record = $this->record($item);

            return match (true) {
                $record === null => 'Linked item was deleted',
                ! $this->isLive($record) => 'Linked item is not published',
                default => null,
            };
        }

        return $item['type'] === 'url' && $this->url($item) === null ? 'Link address missing or not valid' : null;
    }

    private function record(array $item): ?Model
    {
        return ($this->records[$item['type']] ?? null)?->get($item['ref']);
    }

    private function isLive(Model $record): bool
    {
        return ! ($record instanceof Trip || $record instanceof Page) || $record->isPublished();
    }

    /** @return array<int, array<string, mixed>> */
    private function latestPosts(): array
    {
        return Post::published()->latest('published_at')->limit(self::LATEST_POSTS)->get()
            ->map(fn (Post $post): array => [
                'label' => $post->title,
                'url' => url($post->publicPath()),
                'meta' => $post->published_at?->format('j M Y'),
                'new_tab' => false,
                'children' => [],
            ])->all();
    }
}
