<?php

namespace App\Filament\Resources\ApiServices\Pages;

use App\Filament\Resources\ApiServices\ApiServiceResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditApiService extends EditRecord
{
    protected static string $resource = ApiServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
