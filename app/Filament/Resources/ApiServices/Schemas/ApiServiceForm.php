<?php

namespace App\Filament\Resources\ApiServices\Schemas;

use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ApiServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('filament.service.section_general'))
                    ->description(__('filament.service.section_general_desc'))
                    ->schema([
                        TextInput::make('key')
                            ->label(__('filament.service.key'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->placeholder('ia, payment, webhook')
                            ->helperText(__('filament.service.key_help'))
                            ->live(onBlur: true),

                        TextInput::make('name')
                            ->label(__('filament.service.name'))
                            ->required()
                            ->maxLength(100)
                            ->placeholder(__('filament.service.name_placeholder'))
                            ->helperText(__('filament.service.name_help')),

                        TextInput::make('label')
                            ->label(__('filament.service.label'))
                            ->required()
                            ->maxLength(150)
                            ->placeholder(__('filament.service.label_placeholder'))
                            ->helperText(__('filament.service.label_help')),

                        TextInput::make('icon')
                            ->label(__('filament.service.icon'))
                            ->maxLength(50)
                            ->placeholder('🤖, 💳, 🔗')
                            ->helperText(__('filament.service.icon_help')),
                    ])->columns(2),

                Section::make(__('filament.service.section_config'))
                    ->description(__('filament.service.section_config_desc'))
                    ->schema([
                        TagsInput::make('allowed_endpoints')
                            ->label(__('filament.service.allowed_endpoints'))
                            ->placeholder(__('filament.service.allowed_endpoints_placeholder'))
                            ->helperText(__('filament.service.allowed_endpoints_help'))
                            ->separator(',')
                            ->dehydrateStateUsing(fn ($state) => is_array($state) ? $state : [])
                            ->columnSpanFull(),

                        TagsInput::make('auth_methods')
                            ->label(__('filament.service.auth_methods'))
                            ->placeholder(__('filament.service.auth_methods_placeholder'))
                            ->helperText(__('filament.service.auth_methods_help'))
                            ->separator(',')
                            ->dehydrateStateUsing(fn ($state) => is_array($state) ? $state : []),

                        Toggle::make('is_active')
                            ->label(__('filament.service.is_active'))
                            ->default(true),

                        TextInput::make('sort_order')
                            ->label(__('filament.service.sort_order'))
                            ->numeric()
                            ->default(0)
                            ->helperText(__('filament.service.sort_order_help')),
                    ])->columns(2),

                Section::make(__('filament.service.section_description'))
                    ->description(__('filament.service.section_description_desc'))
                    ->schema([
                        TextInput::make('description')
                            ->label(__('filament.service.description'))
                            ->maxLength(500)
                            ->placeholder(__('filament.service.description_placeholder'))
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
