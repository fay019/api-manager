<?php

namespace App\Services;

use App\Models\ApiService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class ServiceTypeManager
{
    private const CACHE_KEY = 'api_services_all';

    private const CACHE_TTL = 3600; // 1 hour

    public function getAllServices(): Collection
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            return ApiService::active()->orderedBySort()->get();
        });
    }

    public function getServiceByKey(string $key): ?ApiService
    {
        return $this->getAllServices()->firstWhere('key', $key);
    }

    public function getServiceById(int $id): ?ApiService
    {
        return $this->getAllServices()->firstWhere('id', $id);
    }

    public function getOptions(): array
    {
        return $this->getAllServices()
            ->pluck('label', 'key')
            ->toArray();
    }

    public function getOptionsWithIcons(): array
    {
        return $this->getAllServices()
            ->mapWithKeys(fn (ApiService $service) => [
                $service->key => ($service->icon ?? '').' '.$service->label,
            ])
            ->toArray();
    }

    public function createService(array $data): ApiService
    {
        $service = ApiService::create($data);
        $this->invalidateCache();

        return $service;
    }

    public function updateService(int $id, array $data): ApiService
    {
        $service = ApiService::findOrFail($id);
        $service->update($data);
        $this->invalidateCache();

        return $service;
    }

    public function deleteService(int $id): bool
    {
        $result = ApiService::destroy($id);
        $this->invalidateCache();

        return $result > 0;
    }

    public function invalidateCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function isValidServiceType(string $type): bool
    {
        return $this->getServiceByKey($type) !== null;
    }

    public function isActiveServiceType(string $type): bool
    {
        $service = $this->getServiceByKey($type);

        return $service?->is_active ?? false;
    }

    public function supportsAuthMethod(string $serviceKey, string $authMethod): bool
    {
        $service = $this->getServiceByKey($serviceKey);

        return $service && in_array($authMethod, $service->auth_methods ?? []);
    }

    public function getAllowedEndpoints(string $serviceKey): array
    {
        $service = $this->getServiceByKey($serviceKey);

        return $service?->allowed_endpoints ?? [];
    }
}
