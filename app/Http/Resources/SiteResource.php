<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SiteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'url' => $this->url,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'category' => $this->category,
            'description' => $this->description,
            'logo_url' => $this->logo_url,
            'is_public' => $this->is_public,
            'is_verified' => $this->isVerified(),
            'is_listed' => $this->isPubliclyVisible(),
            'verified_at' => $this->verified_at?->toIso8601String(),
            'verification_token' => $this->when(
                $request->user()?->can('update', $this->resource),
                fn () => $this->verification_token
            ),
            'monitors_count' => $this->whenCounted('monitors'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}