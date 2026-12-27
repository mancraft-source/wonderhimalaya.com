<?php

namespace App\Support\Navigation;

use App\Models\Activity;
use App\Models\Destination;
use App\Models\Page;
use App\Models\PostCategory;
use App\Models\Trip;
use Illuminate\Support\Collection;

/**
 * The recommended header menu, built from the catalogue: Destinations, Trekking in Nepal, Travel Advice,
 * Company and Journal. Used until a Header menu is saved in the admin, and as the starting point for one.
 */
final class StarterHeaderMenu
{
    private const TREKS_PER_REGION = 7;

    /** @var array<string, string> activity slug => column heading */
    private const NEPAL_COLUMNS = [
        'city-tour' => 'Cultural Tours',
        'heli-tour' => 'Helicopter Tours',
        'peak-climbing' => 'Peak Climbing in Nepal',
        'jungle-safari' => 'Jungle Safaris',
    ];

    private const DAY_ACTIVITIES = ['paragliding', 'camping'];

    /** @var Collection<int, Trip> */
    private Collection $trips;

    /** @var Collection<int, Destination> */
    private Collection $destinations;

    /** @var Collection<string, Activity> */
    private Collection $activities;

    /** @var Collection<string, Page> */
    private Collection $pages;

    /** @return array<int, array<string, mixed>> */
    public static function items(): array
    {
        return (new self)->build();
    }

    private function build(): array
    {
        $this->trips = Trip::published()->with(['destinations', 'activities'])->orderBy('sort')->orderBy('title')->orderBy('duration_days')->get();
        $this->destinations = Destination::orderBy('sort')->orderBy('name')->get();
        $this->activities = Activity::all()->keyBy('slug');
        $this->pages = Page::published()->get()->keyBy('path');

        return MenuTree::normalize([
            $this->link('Destinations', '/trips', $this->countryTabs()),
            $this->activity('guided-trek', 'Trekking in Nepal', $this->regionColumns()) ?? $this->link('Trekking in Nepal', '/trips', $this->regionColumns()),
            $this->link('Travel Advice', '/travel-guide', [
                $this->heading('Plan your trip', $this->pageLinks(['travel-guide', 'travel-guide/nepal-at-glance', 'travel-guide/best-trekking-seasons', 'travel-guide/trip-grade', 'travel-guide/recommended-flights'])),
                $this->heading('Before you go', $this->pageLinks(['travel-guide/nepal-visa', 'travel-guide/travel-insurance', 'travel-guide/insurance', 'travel-guide/equipment-checklist', 'travel-guide/recommended-medical-kit', 'travel-guide/flight-delayed-or-cancellation'])),
                $this->heading('Booking with us', $this->pageLinks(['how-to-book-a-trip-with-wonder-himalaya' => 'How to book a trip', 'risk-free-booking', 'regarding-payment', 'alerts'])),
            ]),
            $this->link('Company', '/about-us', [
                $this->heading('Our story', [
                    $this->link('About us', '/about-us'),
                    $this->link('Meet the team', '/our-team'),
                    $this->link('Why travel with us', '/why-wonder-himalaya'),
                    $this->link('Sustainable tourism', '/sustainable-tourism'),
                ]),
                $this->heading('Get in touch', [
                    $this->link('Contact us', '/contact'),
                    $this->link('Traveller reviews', '/reviews'),
                    $this->link('For travel partners (B2B)', '/b2b'),
                ]),
            ]),
            $this->link('Journal', '/blog', [
                $this->heading('Latest stories', [['type' => 'latest_posts']]),
                $this->heading('Topics', PostCategory::whereHas('posts')->orderBy('name')->get()
                    ->map(fn (PostCategory $category): array => ['type' => 'post_category', 'ref' => $category->id])->all()),
            ]),
        ]);
    }

    /** One tab per country that has trips; the country with regions (Nepal) comes first. */
    private function countryTabs(): array
    {
        return $this->destinations->whereNull('parent_id')
            ->map(fn (Destination $country): array => [
                'country' => $country,
                'regions' => $this->destinations->where('parent_id', $country->id),
                'trips' => $this->trips->filter(fn (Trip $trip): bool => $trip->destinations->contains(fn (Destination $d): bool => $d->id === $country->id || $d->parent_id === $country->id)),
            ])
            ->filter(fn (array $row): bool => $row['trips']->isNotEmpty())
            ->sortBy(fn (array $row): int => $row['regions']->isEmpty() ? 1 : 0)
            ->map(fn (array $row): array => $this->destination($row['country'], $row['regions']->isNotEmpty()
                ? $this->nepalColumns($row['regions'])
                : [$this->heading($row['country']->name.' Tours', $this->tripLinks($row['trips']))]))
            ->values()->all();
    }

    /** @param  Collection<int, Destination>  $regions */
    private function nepalColumns(Collection $regions): array
    {
        $regionLinks = $regions->map(fn (Destination $region): array => $this->destination($region))->values()->all();
        $columns = [$this->activity('guided-trek', 'Trekking in Nepal', $regionLinks) ?? $this->heading('Trekking in Nepal', $regionLinks)];

        foreach (self::NEPAL_COLUMNS as $slug => $heading) {
            $columns[] = $this->activity($slug, $heading, $this->tripLinks($this->withActivity($slug)));
        }

        $columns[] = $this->heading('Day Trips & Adventure', $this->tripLinks(collect(self::DAY_ACTIVITIES)->flatMap(fn (string $slug) => $this->withActivity($slug))->unique('id')));
        $columns[] = $this->heading('More ways to travel', [
            $this->link('Fixed group departures', '/fixed-departures'),
            $this->link('Luxury journeys', '/trips?tier=luxury'),
            $this->link('Design a private trip', '/tailor-made'),
        ]);

        return array_values(array_filter($columns, fn (?array $column): bool => $column !== null && $column['children'] !== []));
    }

    /** Nepal's regions as columns, each with its treks and a link to the rest. */
    private function regionColumns(): array
    {
        return $this->destinations->whereNotNull('parent_id')
            ->map(function (Destination $region): ?array {
                $treks = $this->withActivity('guided-trek')->filter(fn (Trip $trip): bool => $trip->destinations->contains('id', $region->id));

                return $treks->isEmpty() ? null : $this->destination($region, [
                    ...$this->tripLinks($treks->take(self::TREKS_PER_REGION)),
                    ...($treks->count() > self::TREKS_PER_REGION ? [$this->destination($region) + ['label' => 'All '.$region->name.' trips', 'show_meta' => false]] : []),
                ]);
            })
            ->filter()->values()->all();
    }

    /** @return Collection<int, Trip> */
    private function withActivity(string $slug): Collection
    {
        return $this->trips->filter(fn (Trip $trip): bool => $trip->activities->contains('slug', $slug));
    }

    /** @param  iterable<Trip>  $trips */
    private function tripLinks(iterable $trips): array
    {
        return collect($trips)->map(fn (Trip $trip): array => ['type' => 'trip', 'ref' => $trip->id])->values()->all();
    }

    /** @param  array<int|string, string>  $paths  paths, or path => label */
    private function pageLinks(array $paths): array
    {
        return collect($paths)
            ->map(function (string $value, int|string $key): ?array {
                $page = $this->pages->get(is_string($key) ? $key : $value);

                return $page ? ['type' => 'page', 'ref' => $page->id, 'label' => is_string($key) ? $value : ''] : null;
            })
            ->filter()->values()->all();
    }

    private function destination(Destination $destination, array $children = []): array
    {
        return ['type' => 'destination', 'ref' => $destination->id, 'children' => $children];
    }

    private function activity(string $slug, string $label, array $children): ?array
    {
        $activity = $this->activities->get($slug);

        return $activity ? ['type' => 'activity', 'ref' => $activity->id, 'label' => $label, 'show_meta' => false, 'children' => $children] : null;
    }

    private function link(string $label, string $url, array $children = []): array
    {
        return ['type' => 'url', 'label' => $label, 'url' => $url, 'children' => $children];
    }

    private function heading(string $label, array $children): array
    {
        return ['type' => 'heading', 'label' => $label, 'children' => $children];
    }
}
