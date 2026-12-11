<?php

namespace App\Support;

final class CheckResult
{
    public function __construct(
        public readonly bool $isUp,
        public readonly ?int $statusCode,
        public readonly ?int $responseTimeMs,
        public readonly ?string $error,
    ) {
    }
}