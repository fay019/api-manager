<?php

namespace App\Models;

use App\Services\ServiceTypeManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApiService extends Model
{
    protected $fillable = [
        'key',
        'name',
        'label',
        'icon',
        'description',
        'is_active',
        'allowed_endpoints',
        'auth_methods',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'allowed_endpoints' => 'array',
            'auth_methods' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function apiClients(): HasMany
    {
        return $this->hasMany(ApiClient::class, 'type', 'key');
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(ApiKey::class, 'type', 'key');
    }

    protected static function booted(): void
    {
        static::saved(fn () => app(ServiceTypeManager::class)->invalidateCache());
        static::deleted(fn () => app(ServiceTypeManager::class)->invalidateCache());
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrderedBySort($query)
    {
        return $query->orderBy('sort_order')->orderBy('created_at');
    }
}
