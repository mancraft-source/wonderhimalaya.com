<?php

namespace App\Filament\Resources\Menus\Schemas;

use App\Filament\Forms\Components\MenuTreeField;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MenuForm
{
    public const LOCATIONS = [
        'header' => 'Header',
        'footer_explore' => 'Footer — Explore',
        'footer_company' => 'Footer — Company',
        'footer_legal' => 'Footer — Legal',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Select::make('location')
                            ->options(self::LOCATIONS)
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->helperText('The website currently shows the Header menu. The footer links are built automatically.'),
                    ]),
                Section::make('Items')
                    ->description('Top level: the header links. Below that: column headings, then links. To get side tabs (like Nepal, Bhutan, Tibet), nest one level deeper. Nothing changes on the website until you save.')
                    ->columnSpanFull()
                    ->schema([
                        MenuTreeField::make('items')
                            ->hiddenLabel(),
                    ]),
            ]);
    }
}
