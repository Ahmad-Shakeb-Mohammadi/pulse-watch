<?php

namespace App\Http\Requests\Monitor;

use App\Models\Organization;
use App\Rules\SafeMonitorUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMonitorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var Organization $organization */
        $organization = $this->route('organization');

        $minInterval = config(
            "pulsewatch.plans.{$organization->plan}.min_interval_seconds",
            config('pulsewatch.monitoring.default_interval_seconds')
        );

        return [
            'site_id' => [
                'required',
                'integer',
                Rule::exists('sites', 'id')
                    ->where('organization_id', $organization->getKey())
                    ->whereNull('deleted_at'),
            ],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'url' => ['required', 'string', 'max:2048', app(SafeMonitorUrl::class)],
            'method' => ['sometimes', Rule::in(['GET', 'HEAD'])],
            'check_interval_seconds' => ['sometimes', 'integer', 'min:'.$minInterval, 'max:3600'],
            'timeout_seconds' => ['sometimes', 'integer', 'min:1', 'max:30'],
            'expected_status_code' => ['sometimes', 'integer', 'between:100,599'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'site_id.exists' => 'The selected site does not belong to this organization.',
            'check_interval_seconds.min' => 'Your plan allows a minimum check interval of :min seconds.',
        ];
    }
}