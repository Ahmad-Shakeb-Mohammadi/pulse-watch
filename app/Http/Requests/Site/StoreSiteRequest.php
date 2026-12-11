<?php

namespace App\Http\Requests\Site;

use App\Enums\SiteType;
use App\Rules\SafeMonitorUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'url' => ['required', 'string', 'max:2048', app(SafeMonitorUrl::class)],
            'type' => ['required', Rule::enum(SiteType::class)],
            'category' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_public' => ['sometimes', 'boolean'],
        ];
    }
}