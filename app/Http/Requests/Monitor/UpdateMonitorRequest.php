<?php

namespace App\Http\Requests\Monitor;

use App\Rules\SafeMonitorUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMonitorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'min:2', 'max:100'],
            'url' => ['sometimes', 'string', 'max:2048', app(SafeMonitorUrl::class)],
            'method' => ['sometimes', Rule::in(['GET', 'HEAD'])],
            'check_interval_seconds' => ['sometimes', 'integer', 'min:60', 'max:3600'],
            'timeout_seconds' => ['sometimes', 'integer', 'min:1', 'max:30'],
            'expected_status_code' => ['sometimes', 'integer', 'between:100,599'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}