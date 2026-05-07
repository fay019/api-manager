<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ApiClient extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'client_id',
        'website',
        'client_type',
        'type',
        'is_active',
        'allowed_origins',
        'allowed_endpoints',
        'rate_limit_per_minute',
        'monthly_quota',
        'webhook_url',
        'activated_at',
    ];

    protected function casts(): array
    {
        return [
            'allowed_origins' => 'array',
            'allowed_endpoints' => 'array',
            'is_active' => 'boolean',
            'activated_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(ApiKey::class);
    }

    public function requestLogs(): HasMany
    {
        return $this->hasMany(ApiRequestLog::class);
    }

    public function canAccessIaEndpoint(string $endpoint): bool
    {
        if ($this->allowed_endpoints) {
            return $this->matchesAnyPattern($endpoint, $this->allowed_endpoints);
        }

        return true;
    }

    private function matchesAnyPattern(string $endpoint, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            $regex = str_replace('*', '.*', preg_quote($pattern, '/'));
            if (preg_match("/^{$regex}$/", $endpoint)) {
                return true;
            }
        }

        return false;
    }

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (! $model->slug && $model->name) {
                $model->slug = Str::slug($model->name);
            }
        });

        static::updating(function (self $model) {
            if ($model->isDirty('name') && $model->name) {
                $model->slug = Str::slug($model->name);
            }
        });
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeWithMetrics($query)
    {
        return $query->withCount([
            'apiKeys as active_keys' => fn ($q) => $q->where('is_active', true),
            'requestLogs as total_requests',
            'requestLogs as success_requests' => fn ($q) => $q->whereBetween('status_code', [200, 299]),
        ]);
    }
}
