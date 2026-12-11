<?php

namespace App\Models;

use App\Enums\SiteType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Site extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'url',
        'type',
        'category',
        'description',
        'is_public',
    ];

    protected function casts(): array
    {
        return [
            'type' => SiteType::class,
            'is_public' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Site $site) {
            if (blank($site->slug)) {
                $site->slug = static::uniqueSlug($site->name);
            }

            if (blank($site->verification_token)) {
                $site->verification_token = Str::random(48);
            }
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'site';
        $slug = $base;
        $suffix = 2;

        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function monitors(): HasMany
    {
        return $this->hasMany(Monitor::class);
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    public function isPubliclyVisible(): bool
    {
        return $this->is_public && $this->isVerified();
    }

    public function scopeListed(Builder $query): void
    {
        $query->where('is_public', true)->whereNotNull('verified_at');
    }

    public function scopeOfType(Builder $query, SiteType $type): void
    {
        $query->where('type', $type);
    }
}