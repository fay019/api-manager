<?php

namespace App\Models;

use App\Support\EndpointMatcher;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\IpUtils;

class ApiKey extends Model
{
    use HasFactory;

    protected $fillable = [
        'api_client_id',
        'key_encrypted',
        'key_prefix',
        'key_hash',
        'name',
        'slug',
        'starts_at',
        'expires_at',
        'is_active',
        'type',
        'ip_whitelist',
        'allowed_endpoints',
    ];

    protected $hidden = ['key_encrypted'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_used_at' => 'datetime',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'ip_whitelist' => 'array',
            'allowed_endpoints' => 'array',
        ];
    }

    public function apiClient(): BelongsTo
    {
        return $this->belongsTo(ApiClient::class);
    }

    public function requestLogs(): HasMany
    {
        return $this->hasMany(ApiRequestLog::class);
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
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

    public function getIsValidAttribute(): bool
    {
        return $this->isValid();
    }

    public function isValid(): bool
    {
        return $this->is_active
            && (! $this->starts_at || $this->starts_at->isPast())
            && (! $this->expires_at || $this->expires_at->isFuture())
            && $this->apiClient !== null
            && $this->apiClient->is_active;
    }

    public function isValidForService(string $service): bool
    {
        return $this->isValid()
            && $this->apiClient->type === $service;
    }

    public function isValidForIa(): bool
    {
        return $this->isValidForService('ia');
    }

    public function isIpAllowed(?string $ip): bool
    {
        if (empty($this->ip_whitelist)) {
            return true;
        }

        if ($ip === null || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        foreach ($this->ip_whitelist as $allowedIp) {
            if (! is_string($allowedIp) || trim($allowedIp) === '') {
                continue;
            }

            try {
                if (IpUtils::checkIp($ip, trim($allowedIp))) {
                    return true;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return false;
    }

    public function canAccessEndpoint(string $endpoint): bool
    {
        if (! EndpointMatcher::matches($this->allowed_endpoints, $endpoint)) {
            return false;
        }

        return $this->apiClient !== null && $this->apiClient->canAccessEndpoint($endpoint);
    }

    public function canAccessIaEndpoint(string $endpoint): bool
    {
        return $this->canAccessEndpoint($endpoint);
    }

    public function scopeValid($query)
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<', now())->where('is_active', true);
    }
}
