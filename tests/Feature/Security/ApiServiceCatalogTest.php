<?php

namespace Tests\Feature\Security;

use App\Models\ApiService;
use App\Services\ServiceTypeManager;
use Tests\TestCase;

class ApiServiceCatalogTest extends TestCase
{
    public function test_service_changes_invalidate_the_client_form_catalog_cache(): void
    {
        app(ServiceTypeManager::class)->getAllServices();

        ApiService::create([
            'key' => 'audit-service',
            'name' => 'Audit Service',
            'label' => 'Audit Service',
            'is_active' => true,
        ]);

        $this->assertNotNull(
            app(ServiceTypeManager::class)->getServiceByKey('audit-service'),
        );
    }
}
