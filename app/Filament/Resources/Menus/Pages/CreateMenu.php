<?php

namespace App\Filament\Resources\Menus\Pages;

use App\Filament\Resources\Menus\MenuResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMenu extends CreateRecord
{
    protected static string $resource = MenuResource::class;

    /** Menu changes are only live after saving: warn before leaving with unsaved ones. */
    protected ?bool $hasUnsavedDataChangesAlert = true;
}
