<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Support\Navigation\StarterHeaderMenu;
use Illuminate\Database\Seeder;

/** Saves the recommended header menu so it can be edited in the admin. Never overwrites an existing one. */
class HeaderMenuSeeder extends Seeder
{
    public function run(): void
    {
        Menu::firstOrCreate(['location' => Menu::HEADER], ['name' => 'Main navigation', 'items' => StarterHeaderMenu::items()]);
    }
}
