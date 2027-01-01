<?php

namespace App\Services;

use App\Enums\PromoStatus;
use App\Models\ApiClient;
use App\Models\ApiKey;
use App\Models\ApiRequestLog;
use App\Models\ApiRequestLogArchive;
use App\Models\ApiService;
use App\Models\DocumentationSetting;
use App\Models\Promo;
use App\Models\Setting;
use App\Models\SiteSetting;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Lang;

class PublicStatsService
{
    public const CACHE_KEY = 'public_stats_v1';

    public const CACHE_TTL_SECONDS = 300;

    private const SUPPORTED_LOCALES = ['fr', 'en', 'de', 'ar'];

    public function get(): array
    {
        return Cache::remember(
            self::CACHE_KEY,
            now()->addSeconds(self::CACHE_TTL_SECONDS),
            fn (): array => $this->build(),
        );
    }

    private function build(): array
    {
        $site = $this->site();

        return array_merge(
            [
                'updated_at' => $this->updatedAt(),
                'site' => $site,
                'api_requests' => $this->requestCount(),
                'api_services' => ApiService::query()->where('is_active', true)->count(),
                'api_clients' => ApiClient::query()->where('is_active', true)->count(),
                'api_keys' => ApiKey::query()
                    ->valid()
                    ->whereHas('apiClient', fn (Builder $query) => $query->where('is_active', true))
                    ->count(),
                'documentation_pages' => DocumentationSetting::query()->where('is_visible', true)->count(),
                'published_promos' => Promo::query()->where('status', PromoStatus::PUBLISHED)->count(),
                'languages' => count($site['descriptions'] ?? []),
            ],
        );
    }

    private function site(): array
    {
        $siteName = SiteSetting::query()->value('site_name');
        $name = is_string($siteName) && trim($siteName) !== ''
            ? trim($siteName)
            : (string) config('app.name');

        $descriptions = [];

        foreach (self::SUPPORTED_LOCALES as $locale) {
            if (! Lang::has('app.home.header_subtitle', $locale, false)) {
                continue;
            }

            $description = trim(strip_tags((string) __('app.home.header_subtitle', [], $locale)));

            if ($description !== '') {
                $descriptions[$locale] = $description;
            }
        }

        $defaultLocale = (string) config('app.locale', 'fr');
        $defaultDescription = $descriptions[$defaultLocale] ?? $descriptions['fr'] ?? null;

        $site = [
            'name' => $name,
            'url' => rtrim((string) config('app.url'), '/'),
        ];

        if ($defaultDescription !== null) {
            $site['description'] = $defaultDescription;
        }

        if ($descriptions !== []) {
            $site['descriptions'] = $descriptions;
        }

        return $site;
    }

    private function requestCount(): int
    {
        return $this->requestLogs(ApiRequestLog::query())->count()
            + $this->requestLogs(ApiRequestLogArchive::query())->count();
    }

    private function requestLogs(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->whereNull('path')->orWhere('path', '!=', 'api/v1/stats');
        });
    }

    private function updatedAt(): ?string
    {
        $timestamps = [
            $this->requestLogs(ApiRequestLog::query())->max('created_at'),
            $this->requestLogs(ApiRequestLogArchive::query())->max('created_at'),
            ApiService::query()->max('updated_at'),
            ApiClient::query()->max('updated_at'),
            ApiKey::query()->max('updated_at'),
            DocumentationSetting::query()->max('updated_at'),
            Promo::query()->max('updated_at'),
            SiteSetting::query()->max('updated_at'),
            Setting::query()->max('updated_at'),
        ];

        $latest = collect($timestamps)
            ->filter(fn (mixed $value): bool => $value !== null)
            ->map(fn (mixed $value): CarbonImmutable => CarbonImmutable::parse((string) $value))
            ->sortDesc()
            ->first();

        return $latest?->utc()->toIso8601String();
    }
}
