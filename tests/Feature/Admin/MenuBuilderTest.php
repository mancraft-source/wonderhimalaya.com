<?php

use App\Enums\PublishStatus;
use App\Filament\Resources\Menus\Pages\EditMenu;
use App\Filament\Resources\Menus\Pages\ListMenus;
use App\Models\Menu;
use App\Models\Trip;
use App\Models\User;
use App\Support\Navigation\MenuTree;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->actingAs(User::factory()->create()->assignRole('admin'));
});

/** @return array<string, mixed> */
function menuNode(string $id, array $children = []): array
{
    return ['id' => $id, 'type' => 'url', 'label' => strtoupper($id), 'url' => '/'.$id, 'children' => $children];
}

function headerMenuWith(array $items): Menu
{
    return Menu::create(['name' => 'Main', 'location' => 'header', 'items' => MenuTree::normalize($items)]);
}

/** Compact picture of a tree: "a(b,c),d". */
function menuShape(?array $items): string
{
    return collect($items)->map(fn (array $i) => $i['id'].($i['children'] ? '('.menuShape($i['children']).')' : ''))->implode(',');
}

it('moves an item under another parent and saves the new order', function () {
    $menu = headerMenuWith([menuNode('a', [menuNode('b'), menuNode('c')]), menuNode('d', [menuNode('e')])]);

    Livewire::test(EditMenu::class, ['record' => $menu->id])
        ->call('callSchemaComponentMethod', 'form.items', 'moveItem', ['id' => 'c', 'parentId' => 'd', 'index' => 0])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(menuShape($menu->refresh()->items))->toBe('a(b),d(c,e)');
});

it('does not change the saved menu until it is saved', function () {
    $menu = headerMenuWith([menuNode('a'), menuNode('b')]);

    Livewire::test(EditMenu::class, ['record' => $menu->id])
        ->call('callSchemaComponentMethod', 'form.items', 'moveItem', ['id' => 'b', 'parentId' => null, 'index' => 0]);

    expect(menuShape($menu->refresh()->items))->toBe('a,b');
});

it('supports keyboard moves in every direction', function (string $id, string $direction, string $expected) {
    $menu = headerMenuWith([menuNode('a', [menuNode('b'), menuNode('c')]), menuNode('d')]);

    Livewire::test(EditMenu::class, ['record' => $menu->id])
        ->call('callSchemaComponentMethod', 'form.items', 'nudgeItem', ['id' => $id, 'direction' => $direction])
        ->call('save');

    expect(menuShape($menu->refresh()->items))->toBe($expected);
})->with([
    'up' => ['c', 'up', 'a(c,b),d'],
    'down' => ['b', 'down', 'a(c,b),d'],
    'under the item above' => ['d', 'in', 'a(b,c,d)'],
    'out of its parent' => ['b', 'out', 'a(c),b,d'],
    'first item cannot go up' => ['a', 'up', 'a(b,c),d'],
]);

it('refuses impossible moves', function () {
    $items = MenuTree::normalize([menuNode('a', [menuNode('b', [menuNode('c', [menuNode('d')])])]), menuNode('e', [menuNode('f')])]);

    expect(MenuTree::move($items, 'a', 'c', 0))->toBeNull('into its own child')
        ->and(MenuTree::move($items, 'e', 'c', 0))->toBeNull('deeper than the header can show')
        ->and(MenuTree::move($items, 'f', 'missing', 0))->toBeNull();
});

it('adds, edits, duplicates, hides and removes items', function () {
    $trip = Trip::create(['title' => 'Mardi Himal Trek', 'slug' => 'mardi-himal-trek', 'status' => PublishStatus::Published, 'published_at' => now()->subDay(), 'duration_days' => 8]);
    $menu = headerMenuWith([menuNode('a', [menuNode('b')])]);
    $action = fn (string $name, array $arguments) => TestAction::make($name)->schemaComponent('items')->arguments($arguments);

    Livewire::test(EditMenu::class, ['record' => $menu->id])
        ->callAction($action('addItem', ['parent' => 'a']), ['type' => 'trip', 'ref' => $trip->id, 'show_meta' => true])
        ->assertHasNoFormErrors()
        ->callAction($action('editItem', ['id' => 'a']), ['type' => 'url', 'label' => 'Treks', 'url' => '/trips'])
        ->assertHasNoFormErrors()
        ->call('callSchemaComponentMethod', 'form.items', 'duplicateItem', ['id' => 'a'])
        ->call('callSchemaComponentMethod', 'form.items', 'toggleItem', ['id' => 'a'])
        ->callAction($action('deleteItem', ['id' => 'b']))
        ->call('save')
        ->assertHasNoFormErrors();

    [$original, $copy] = $menu->refresh()->items;

    expect($original)->toMatchArray(['id' => 'a', 'label' => 'Treks', 'url' => '/trips', 'hidden' => true])
        ->and($original['children'])->toHaveCount(1)
        ->and($original['children'][0])->toMatchArray(['type' => 'trip', 'ref' => $trip->id])
        ->and($copy['id'])->not->toBe('a')
        ->and($copy['children'])->toHaveCount(2);
});

it('never puts items under the automatic journal posts, where they would be lost', function () {
    $menu = headerMenuWith([['id' => 'latest', 'type' => 'latest_posts'], menuNode('a', [menuNode('b')])]);

    Livewire::test(EditMenu::class, ['record' => $menu->id])
        ->call('callSchemaComponentMethod', 'form.items', 'nudgeItem', ['id' => 'a', 'direction' => 'in'])
        ->callAction(TestAction::make('editItem')->schemaComponent('items')->arguments(['id' => 'a']), ['type' => 'latest_posts'])
        ->assertNotified('This item has other items under it')
        ->call('save');

    expect(menuShape($menu->refresh()->items))->toBe('latest,a(b)')
        ->and($menu->items[1]['type'])->toBe('url');
});

it('replaces item ids that could break out of the admin click handlers', function (mixed $id) {
    expect(MenuTree::normalize([['id' => $id] + menuNode('a')])[0]['id'])->toMatch('/^[a-z0-9]{10}$/D');
})->with(["x' }); alert(1); ({ a:'", "abc\n", [['nested']], null]);

it('rejects unsafe link addresses', function (string $url) {
    $menu = headerMenuWith([menuNode('a')]);

    Livewire::test(EditMenu::class, ['record' => $menu->id])
        ->callAction(TestAction::make('editItem')->schemaComponent('items')->arguments(['id' => 'a']), ['type' => 'url', 'label' => 'Bad', 'url' => $url])
        ->assertHasFormErrors(['url']);
})->with(['javascript:alert(1)', '//evil.example', 'trips']);

it('ignores changes from staff who may only view menus', function () {
    $menu = headerMenuWith([menuNode('a'), menuNode('b')]);
    $viewer = User::factory()->create();
    $viewer->givePermissionTo('menus.view');

    $this->actingAs($viewer)->get(EditMenu::getUrl(['record' => $menu]))->assertForbidden();
});

it('creates the recommended header menu from the list page', function () {
    Livewire::test(ListMenus::class)->callAction('starterMenu');

    expect(collect(Menu::where('location', 'header')->firstOrFail()->items)->pluck('label')->all())
        ->toBe(['Destinations', 'Trekking in Nepal', 'Travel Advice', 'Company', 'Journal']);

    Livewire::test(ListMenus::class)->assertActionHidden('starterMenu');
});
