<?php

namespace App\Support;

use App\Exceptions\UnsafeUrlException;
use App\Models\Monitor;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class HttpChecker
{
    public function __construct(private readonly UrlGuard $guard)
    {
    }

    public function check(Monitor $monitor): CheckResult
    {
        try {
            $this->guard->assertSafe($monitor->url);
        } catch (UnsafeUrlException $e) {
            return new CheckResult(false, null, null, 'Blocked: '.$e->getMessage());
        }

        $parts = parse_url($monitor->url);

        if (! isset($parts['host'], $parts['scheme'])) {
            return new CheckResult(false, null, null, 'Invalid URL.');
        }

        $host = strtolower(trim($parts['host'], '[]'));
        $scheme = strtolower($parts['scheme']);
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

        $ip = $this->pickAddress($host);

        if ($ip === null) {
            return new CheckResult(false, null, null, 'No routable address found for the host.');
        }

        $startedAt = hrtime(true);

        try {
            $response = Http::withOptions([
                'allow_redirects' => false,
                'curl' => [CURLOPT_RESOLVE => [$this->resolveEntry($host, (int) $port, $ip)]],
            ])
                ->withHeaders(['User-Agent' => config('pulsewatch.monitoring.user_agent')])
                ->connectTimeout($monitor->timeout_seconds)
                ->timeout($monitor->timeout_seconds)
                ->send($monitor->method, $monitor->url);

            $elapsed = (int) round((hrtime(true) - $startedAt) / 1_000_000);
            $status = $response->status();

            $isUp = $status === $monitor->expected_status_code;

            return new CheckResult(
                $isUp,
                $status,
                $elapsed,
                $isUp ? null : "Expected {$monitor->expected_status_code}, received {$status}."
            );
        } catch (Throwable $e) {
            // No response was received, so there is no response time to record.
            return new CheckResult(
                false,
                null,
                null,
                Str::limit($e->getMessage(), 250)
            );
        }
    }

    private function pickAddress(string $host): ?string
    {
        $addresses = $this->guard->resolve($host);

        if (config('pulsewatch.monitoring.allow_private_urls') === true) {
            return $addresses[0] ?? null;
        }

        foreach ($addresses as $address) {
            if (! $this->guard->isBlocked($address)) {
                return $address;
            }
        }

        return null;
    }

    private function resolveEntry(string $host, int $port, string $ip): string
    {
        $target = str_contains($ip, ':') ? "[{$ip}]" : $ip;

        return "{$host}:{$port}:{$target}";
    }
}