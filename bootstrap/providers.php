<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\InstallationServiceProvider;

return [
    AppServiceProvider::class,
    InstallationServiceProvider::class,
    AdminPanelProvider::class,
];
