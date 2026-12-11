<?php

namespace App\Models;

use App\Enums\MonitorStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Monitor extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'url',
        'method',
        'check_interval_seconds',
        'timeout_seconds',
        'expected_status_code',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'current_status' => MonitorStatus::class,
            'is_active' => 'boolean',
            'check_interval_seconds' => 'integer',
            'timeout_seconds' => 'integer',
            'expected_status_code' => 'integer',
            'last_response_time_ms' => 'integer',
            'consecutive_failures' => 'integer',
            'consecutive_successes' => 'integer',
            'next_check_at' => 'datetime',
            'last_checked_at' => 'datetime',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function checks(): HasMany
    {
        return $this->hasMany(MonitorCheck::class);
    }

    public function hourlyStats(): HasMany
    {
        return $this->hasMany(MonitorHourlyStat::class);
    }

    public function dailyStats(): HasMany
    {
        return $this->hasMany(MonitorDailyStat::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(MonitorIncident::class);
    }

    public function openIncident(): HasOne
    {
        return $this->hasOne(MonitorIncident::class)->whereNull('resolved_at');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeDue(Builder $query): void
    {
        $query->active()->where(function (Builder $query) {
            $query->whereNull('next_check_at')
                ->orWhere('next_check_at', '<=', now());
        });
    }

    public function scopeForOrganization(Builder $query, Organization $organization): void
    {
        $query->where('organization_id', $organization->getKey());
    }

    public function nextCheckAfter(?\DateTimeInterface $from = null): \DateTimeInterface
    {
        return \Carbon\CarbonImmutable::instance($from ?? now())
            ->addSeconds($this->check_interval_seconds);
    }
}