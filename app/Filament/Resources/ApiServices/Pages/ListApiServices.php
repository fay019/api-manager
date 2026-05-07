<?php

namespace App\Filament\Resources\ApiServices\Pages;

use App\Filament\Resources\ApiServices\ApiServiceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListApiServices extends ListRecords
{
    protected static string $resource = ApiServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
