<?php

namespace App\Rules;

use App\Exceptions\UnsafeUrlException;
use App\Support\UrlGuard;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SafeMonitorUrl implements ValidationRule
{
    public function __construct(private readonly UrlGuard $guard)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            $fail('The :attribute field is required.');

            return;
        }

        try {
            $this->guard->assertSafe($value);
        } catch (UnsafeUrlException $e) {
            $fail($e->getMessage());
        }
    }
}