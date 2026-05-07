<?php

namespace App\Filament\Resources\ApiServices\Pages;

use App\Filament\Resources\ApiServices\ApiServiceResource;
use Filament\Resources\Pages\CreateRecord;

class CreateApiService extends CreateRecord
{
    protected static string $resource = ApiServiceResource::class;
}
