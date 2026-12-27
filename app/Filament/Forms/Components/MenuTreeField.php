<?php

namespace App\Filament\Forms\Components;

use App\Models\Trip;
use App\Support\Navigation\MenuResolver;
use App\Support\Navigation\MenuTree;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Components\Attributes\ExposedLivewireMethod;

/**
 * Nested drag-and-drop list of menu items. Changes stay in the form until the page is saved,
 * so the website never shows a half-arranged menu.
 */
class MenuTreeField extends Field
{
    protected string $view = 'filament.forms.menu-tree-field';

    protected function setUp(): void
    {
        parent::setUp();

        $this->default([]);

        $this->afterStateHydrated(function (MenuTreeField $component, ?array $state): void {
            $component->state(MenuTree::normalize($state));
        });

        $this->dehydrateStateUsing(fn (?array $state): array => MenuTree::normalize($state));

        $this->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
            $check = function (array $items) use (&$check, $fail): void {
                foreach ($items as $item) {
                    if ($item['type'] === 'url' && ! preg_match(MenuTree::URL_PATTERN, $item['url'])) {
                        $fail('"'.($item['label'] ?: 'Untitled item').'" needs a valid link address.');
                    }
                    $check($item['children']);
                }
            };
            $check(MenuTree::normalize(is_array($value) ? $value : []));
        });

        $this->registerActions([
            fn (MenuTreeField $component): Action => $component->getAddItemAction(),
            fn (MenuTreeField $component): Action => $component->getEditItemAction(),
            fn (MenuTreeField $component): Action => $component->getDeleteItemAction(),
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    public function getItems(): array
    {
        return MenuTree::normalize($this->getRawState());
    }

    /** @param  array<int, array<string, mixed>>  $items */
    private function setItems(array $items): void
    {
        $this->state($items);
        $this->callAfterStateUpdated();
    }

    public function getAddItemAction(): Action
    {
        return $this->itemAction('addItem')
            ->label('Add menu item')
            ->modalHeading(function (array $arguments, MenuTreeField $component): string {
                $parent = isset($arguments['parent']) ? MenuTree::find($component->getItems(), $arguments['parent']) : null;

                return $parent ? 'Add item under "'.(new MenuResolver([$parent]))->label($parent).'"' : 'Add menu item';
            })
            ->modalSubmitActionLabel('Add')
            ->fillForm(['type' => 'trip', 'show_meta' => true])
            ->action(function (array $arguments, array $data, MenuTreeField $component): void {
                $items = $component->getItems();
                $parent = $arguments['parent'] ?? null;

                if ($parent !== null && ! MenuTree::canHoldItems($items, $parent)) {
                    return;
                }

                $component->setItems(MenuTree::insert($items, MenuTree::normalize([$data])[0], $parent));
            });
    }

    public function getEditItemAction(): Action
    {
        return $this->itemAction('editItem')
            ->label('Edit')
            ->modalHeading('Edit menu item')
            ->modalSubmitActionLabel('Done')
            ->fillForm(fn (array $arguments, MenuTreeField $component): array => MenuTree::find($component->getItems(), $arguments['id'] ?? '') ?? [])
            ->action(function (array $arguments, array $data, MenuTreeField $component, Action $action): void {
                $items = $component->getItems();
                $item = MenuTree::find($items, $arguments['id'] ?? '');

                if ($item && $item['children'] && $data['type'] === 'latest_posts') {
                    Notification::make()->warning()->title('This item has other items under it')
                        ->body('Latest journal posts fills itself. Move or remove the items under this one first.')->send();
                    $action->halt();
                }

                if ($item) {
                    $clean = MenuTree::normalize([['id' => $item['id'], 'children' => []] + $data])[0];
                    $component->setItems(MenuTree::update($items, $item['id'], ['children' => $item['children']] + $clean));
                }
            });
    }

    public function getDeleteItemAction(): Action
    {
        return Action::make('deleteItem')
            ->label('Remove')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Remove this menu item?')
            ->modalDescription(function (array $arguments, MenuTreeField $component): string {
                $item = MenuTree::find($component->getItems(), $arguments['id'] ?? '');
                $below = $item ? MenuTree::count($item['children']) : 0;

                return ($below ? "This also removes the {$below} ".str('item')->plural($below).' under it. ' : '')
                    .'Only the menu link is removed; the trip or page itself is not touched.';
            })
            ->modalSubmitActionLabel('Remove')
            ->visible(fn (MenuTreeField $component): bool => ! $component->isDisabled())
            ->action(fn (array $arguments, MenuTreeField $component) => $component->setItems(MenuTree::remove($component->getItems(), $arguments['id'] ?? '')));
    }

    private function itemAction(string $name): Action
    {
        return Action::make($name)
            ->modalWidth('lg')
            ->visible(fn (MenuTreeField $component): bool => ! $component->isDisabled())
            ->schema([
                Select::make('type')
                    ->label('Links to')
                    ->options(MenuResolver::TYPES)
                    ->required()
                    ->selectablePlaceholder(false)
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('ref', null)),
                Select::make('ref')
                    ->label(fn (Get $get): string => MenuResolver::TYPES[$get('type')] ?? 'Item')
                    ->options(fn (Get $get): array => self::recordOptions($get('type')))
                    ->searchable()
                    ->required()
                    ->visible(fn (Get $get): bool => isset(MenuResolver::MODELS[$get('type')])),
                TextInput::make('url')
                    ->label('Link address')
                    ->placeholder('/fixed-departures or https://…')
                    ->required()
                    ->maxLength(2048)
                    ->regex(MenuTree::URL_PATTERN)
                    ->validationMessages(['regex' => 'Start with / for a page on this site, or https:// for another website.'])
                    ->visible(fn (Get $get): bool => $get('type') === 'url'),
                TextInput::make('label')
                    ->label('Menu text')
                    ->maxLength(120)
                    ->required(fn (Get $get): bool => in_array($get('type'), ['url', 'heading'], true))
                    ->helperText(fn (Get $get): ?string => isset(MenuResolver::MODELS[$get('type')]) ? 'Leave empty to use its own name, which then stays up to date.' : null)
                    ->visible(fn (Get $get): bool => $get('type') !== 'latest_posts'),
                Toggle::make('show_meta')
                    ->label('Show trip length or number of packages')
                    ->visible(fn (Get $get): bool => in_array($get('type'), ['trip', 'destination', 'activity'], true)),
                Toggle::make('open_new_tab')
                    ->label('Open in a new browser tab')
                    ->visible(fn (Get $get): bool => ! in_array($get('type'), ['heading', 'latest_posts'], true)),
                Toggle::make('hidden')
                    ->label('Hide from the website'),
            ]);
    }

    /** @return array<int, string> */
    private static function recordOptions(?string $type): array
    {
        return match ($type) {
            null => [],
            'trip' => Trip::orderBy('title')->orderBy('duration_days')->get()
                ->mapWithKeys(fn (Trip $trip): array => [$trip->id => $trip->title.($trip->duration_days ? ' – '.$trip->durationLabel() : '').($trip->isPublished() ? '' : ' (not published)')])->all(),
            'page' => MenuResolver::MODELS['page']::orderBy('title')->pluck('title', 'id')->all(),
            default => isset(MenuResolver::MODELS[$type]) ? MenuResolver::MODELS[$type]::orderBy('name')->pluck('name', 'id')->all() : [],
        };
    }

    #[ExposedLivewireMethod]
    public function moveItem(string $id, ?string $parentId, int $index): void
    {
        if ($this->isDisabled()) {
            return;
        }

        $items = MenuTree::move($this->getItems(), $id, $parentId, $index);

        if ($items === null) {
            Notification::make()->warning()->title('That item cannot go there')->body('A menu can be '.MenuTree::MAX_DEPTH.' levels deep, and nothing can sit under Latest journal posts.')->send();

            return;
        }

        $this->setItems($items);
    }

    /** Keyboard alternative to dragging: up, down, in (under the item above) or out (next to its parent). */
    #[ExposedLivewireMethod]
    public function nudgeItem(string $id, string $direction): void
    {
        $locate = function (array $items, ?string $parent = null, ?array $grand = null) use (&$locate, $id): ?array {
            foreach ($items as $index => $item) {
                if ($item['id'] === $id) {
                    return ['siblings' => $items, 'index' => $index, 'parent' => $parent, 'grand' => $grand];
                }
                if ($found = $locate($item['children'], $item['id'], ['id' => $parent, 'index' => $index])) {
                    return $found;
                }
            }

            return null;
        };

        if (! $at = $locate($this->getItems())) {
            return;
        }

        $above = $at['siblings'][$at['index'] - 1] ?? null;

        match (true) {
            $direction === 'up' && $above !== null => $this->moveItem($id, $at['parent'], $at['index'] - 1),
            $direction === 'down' && isset($at['siblings'][$at['index'] + 1]) => $this->moveItem($id, $at['parent'], $at['index'] + 1),
            $direction === 'in' && $above !== null => $this->moveItem($id, $above['id'], count($above['children'])),
            $direction === 'out' && $at['grand'] !== null => $this->moveItem($id, $at['grand']['id'], $at['grand']['index'] + 1),
            default => null,
        };
    }

    #[ExposedLivewireMethod]
    public function duplicateItem(string $id): void
    {
        if (! $this->isDisabled()) {
            $this->setItems(MenuTree::duplicate($this->getItems(), $id));
        }
    }

    #[ExposedLivewireMethod]
    public function toggleItem(string $id): void
    {
        $items = $this->getItems();

        if (! $this->isDisabled() && $item = MenuTree::find($items, $id)) {
            $this->setItems(MenuTree::update($items, $id, ['hidden' => ! $item['hidden']]));
        }
    }
}
