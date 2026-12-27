<?php

use App\Enums\PublishStatus;
use App\Filament\Pages\ManageSiteSettings;
use App\Models\Destination;
use App\Models\Menu;
use App\Models\Setting;
use App\Models\Trip;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function menuTrip(string $title, array $attributes = []): Trip
{
    return Trip::create($attributes + ['title' => $title, 'slug' => str($title)->slug(), 'status' => PublishStatus::Published, 'published_at' => now()->subDay(), 'duration_days' => 8]);
}

it('shows the saved header menu with live names, lengths and counts', function () {
    $region = Destination::create(['name' => 'Annapurna Region', 'slug' => 'annapurna-region']);
    $trip = menuTrip('Mardi Himal Trek');
    $trip->destinations()->sync([$region->id]);

    Menu::create(['name' => 'Main', 'location' => 'header', 'items' => [
        ['type' => 'url', 'label' => 'Treks', 'url' => '/trips', 'children' => [
            ['type' => 'destination', 'ref' => $region->id, 'children' => [['type' => 'trip', 'ref' => $trip->id]]],
        ]],
    ]]);

    $this->get('/')->assertOk()->assertSeeInOrder(['Treks', 'Annapurna Region', '1 package', 'Mardi Himal Trek', '8 days', 'Explore Treks']);

    $trip->update(['title' => 'Mardi Himal Base Camp', 'duration_days' => 9]);

    expect(Menu::headerLinks()[0]['children'][0]['children'][0])->toMatchArray(['label' => 'Mardi Himal Base Camp', 'meta' => '9 days']);
});

it('leaves out hidden items and links to unpublished or deleted records', function () {
    $draft = menuTrip('Draft Trek', ['status' => PublishStatus::Draft]);

    Menu::create(['name' => 'Main', 'location' => 'header', 'items' => [
        ['type' => 'trip', 'ref' => $draft->id],
        ['type' => 'trip', 'ref' => 999],
        ['type' => 'url', 'label' => 'Secret', 'url' => '/trips', 'hidden' => true],
        ['type' => 'url', 'label' => 'Unsafe', 'url' => 'javascript:alert(1)'],
        ['type' => 'url', 'label' => 'Trips', 'url' => '/trips'],
    ]]);

    expect(array_column(Menu::headerLinks(), 'label'))->toBe(['Trips']);

    $draft->update(['status' => PublishStatus::Published]);

    expect(array_column(Menu::headerLinks(), 'label'))->toBe(['Draft Trek', 'Trips']);
});

it('still reads menus saved in the older label and link format', function () {
    Menu::create(['name' => 'Main', 'location' => 'header', 'items' => [
        ['label' => 'Blog', 'url' => '/blog', 'open_new_tab' => false, 'children' => []],
    ]]);

    expect(Menu::headerLinks())->toHaveCount(1)
        ->and(Menu::headerLinks()[0])->toMatchArray(['label' => 'Blog', 'url' => url('/blog')]);
});

it('prints a text-only item beside side tabs without an empty link', function () {
    Menu::create(['name' => 'Main', 'location' => 'header', 'items' => [
        ['type' => 'url', 'label' => 'Treks', 'url' => '/trips', 'children' => [
            ['type' => 'heading', 'label' => 'Nepal', 'children' => [
                ['type' => 'heading', 'label' => 'Everest', 'children' => [['type' => 'url', 'label' => 'Base Camp', 'url' => '/trips']]],
            ]],
            ['type' => 'heading', 'label' => 'More countries soon'],
        ]],
    ]]);

    $this->get('/')->assertOk()->assertSee('More countries soon')->assertDontSee('href=""', false);
});

it('shows the Travelife logo until other header logos are saved', function () {
    $this->get('/')->assertSee('images/brand/aff-travelife.webp')->assertSee('alt="Travelife – Sustainability in tourism"', false);

    Setting::put('header', ['logos' => [['image' => 'header/taan.png', 'name' => 'TAAN', 'url' => 'javascript:alert(1)']]]);
    $this->get('/')->assertSee('storage/header/taan.png')->assertDontSee('aff-travelife.webp')->assertDontSee('javascript:alert(1)');

    Setting::put('header', ['logos' => []]);
    $this->get('/')->assertOk()->assertDontSee('Certifications and memberships');
});

it('keeps the shipped logo when another one is added in the admin', function () {
    Storage::fake('public');
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->actingAs(User::factory()->create()->assignRole('admin'));

    $page = Livewire::test(ManageSiteSettings::class);
    $logos = $page->get('data.header.logos');
    expect($logos)->toHaveCount(1);

    $page->call('callSchemaComponentMethod', 'form.header.logos.'.array_key_first($logos).'.image', 'getUploadedFiles');
    expect(json_encode($page->effects['returns'] ?? [], JSON_UNESCAPED_SLASHES))->toContain('/images/brand/aff-travelife.webp');

    $page->set('data.company.name', 'Wonder Himalaya')
        ->set('data.header.logos', $logos + ['new' => ['image' => [], 'name' => 'TAAN', 'url' => null]])
        ->set('data.header.logos.new.image', [UploadedFile::fake()->image('taan.png', 300, 200)])
        ->call('save')
        ->assertHasNoFormErrors();

    $saved = Setting::get('header.logos');
    expect(array_column($saved, 'name'))->toBe(['Travelife – Sustainability in tourism', 'TAAN'])
        ->and($saved[0]['image'])->toBe('images/brand/aff-travelife.webp');
    Storage::disk('public')->assertExists($saved[1]['image']);
});
