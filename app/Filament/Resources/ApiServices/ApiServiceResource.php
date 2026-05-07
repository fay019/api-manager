<?php

namespace App\Filament\Resources\ApiServices;

use App\Filament\Resources\ApiServices\Pages\CreateApiService;
use App\Filament\Resources\ApiServices\Pages\EditApiService;
use App\Filament\Resources\ApiServices\Pages\ListApiServices;
use App\Filament\Resources\ApiServices\Schemas\ApiServiceForm;
use App\Filament\Resources\ApiServices\Tables\ApiServicesTable;
use App\Models\ApiService;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ApiServiceResource extends Resource
{
    protected static ?string $model = ApiService::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = null;

    protected static string|UnitEnum|null $navigationGroup = 'API Management';

    protected static ?int $navigationSort = 0;

    public static function getNavigationLabel(): string
    {
        return __('filament.nav.services');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.service.plural');
    }

    public static function getSingularModelLabel(): string
    {
        return __('filament.service.singular');
    }

    public static function form(Schema $schema): Schema
    {
        return ApiServiceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ApiServicesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListApiServices::route('/'),
            'create' => CreateApiService::route('/create'),
            'edit' => EditApiService::route('/{record}/edit'),
        ];
    }
}
