<?php

namespace App\Services;

use App\Models\SeoMeta;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SeoService
{
    public function getMeta(string $url, string $locale = 'fr'): ?SeoMeta
    {
        $key = "seo:{$locale}:{$url}";
        $ttl = config('seo.cache_ttl', 86400);

        return Cache::remember($key, $ttl, fn () => $this->findOrCreate($url, $locale));
    }

    private function findOrCreate(string $url, string $locale): ?SeoMeta
    {
        $existing = SeoMeta::byUrl($url, $locale)->first();

        if ($existing?->is_ignored) {
            return null;
        }

        if ($existing !== null) {
            return $existing;
        }

        if (! $this->shouldAutoGenerate($url)) {
            return null;
        }

        return $this->createAuto($url, $locale);
    }

    private function shouldAutoGenerate(string $url): bool
    {
        $routeName = request()->route()?->getName();

        if (! is_string($routeName) || $routeName === '') {
            return false;
        }

        return $url === request()->path()
            && in_array($routeName, config('seo.auto_generate_routes', []), true);
    }

    private function createAuto(string $url, string $locale): SeoMeta
    {
        $title = Str::title(str_replace(['-', '_', '/'], ' ', trim($url, '/')));

        return SeoMeta::create([
            'url' => $url,
            'locale' => $locale,
            'title' => $title,
            'description' => "Découvrez $title sur notre plateforme",
            'is_auto_generated' => true,
        ]);
    }
}
