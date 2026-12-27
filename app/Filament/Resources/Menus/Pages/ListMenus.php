<?php

namespace App\Filament\Resources\Menus\Pages;

use App\Filament\Resources\Menus\MenuResource;
use App\Models\Menu;
use Database\Seeders\HeaderMenuSeeder;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListMenus extends ListRecords
{
    protected static string $resource = MenuResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('starterMenu')
                ->label('Start with the recommended header menu')
                ->icon(Heroicon::OutlinedSparkles)
                ->color('gray')
                ->visible(fn (): bool => MenuResource::canCreate() && Menu::where('location', Menu::HEADER)->doesntExist())
                ->action(function (): void {
                    app(HeaderMenuSeeder::class)->run();
                    $this->redirect(MenuResource::getUrl('edit', ['record' => Menu::where('location', Menu::HEADER)->firstOrFail()]));
                }),
            CreateAction::make(),
        ];
    }
}
