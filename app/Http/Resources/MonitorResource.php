<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MonitorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'url' => $this->url,
            'method' => $this->method,

            'status' => $this->current_status->value,
            'status_label' => $this->current_status->label(),
            'status_color' => $this->current_status->color(),
            'is_active' => $this->is_active,

            'check_interval_seconds' => $this->check_interval_seconds,
            'timeout_seconds' => $this->timeout_seconds,
            'expected_status_code' => $this->expected_status_code,

            'last_checked_at' => $this->last_checked_at?->toIso8601String(),
            'next_check_at' => $this->next_check_at?->toIso8601String(),
            'last_response_time_ms' => $this->last_response_time_ms,
            'consecutive_failures' => $this->consecutive_failures,

            'site' => new SiteResource($this->whenLoaded('site')),

            'open_incident' => $this->whenLoaded('openIncident', fn () => $this->openIncident ? [
                'id' => $this->openIncident->id,
                'started_at' => $this->openIncident->started_at->toIso8601String(),
                'cause' => $this->openIncident->cause,
            ] : null),

            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}