<?php

namespace App\Support;

use App\Exceptions\UnsafeUrlException;

class UrlGuard
{
    /** IPv4 + IPv6 ranges that a monitoring request must never reach. */
    private const BLOCKED_RANGES = [
        '0.0.0.0/8',
        '10.0.0.0/8',
        '100.64.0.0/10',
        '127.0.0.0/8',
        '169.254.0.0/16',
        '172.16.0.0/12',
        '192.0.0.0/24',
        '192.0.2.0/24',
        '192.168.0.0/16',
        '198.18.0.0/15',
        '198.51.100.0/24',
        '203.0.113.0/24',
        '224.0.0.0/4',
        '240.0.0.0/4',
        '::/128',
        '::1/128',
        'fc00::/7',
        'fe80::/10',
        'ff00::/8',
        '2001:db8::/32',
    ];

    public function assertSafe(string $url): void
    {
        if (config('pulsewatch.monitoring.allow_private_urls') === true) {
            return;
        }

        $parts = parse_url($url);

        if (! isset($parts['scheme'], $parts['host']) || $parts['host'] === '') {
            throw new UnsafeUrlException('The URL must be a complete address, for example https://example.com.');
        }

        if (! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            throw new UnsafeUrlException('Only http and https URLs can be monitored.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new UnsafeUrlException('URLs containing credentials are not allowed.');
        }

        $host = strtolower(trim($parts['host'], '[]'));

        foreach (['localhost', '.localhost', '.local', '.internal', '.home.arpa'] as $suffix) {
            if ($host === $suffix || str_ends_with($host, $suffix)) {
                throw new UnsafeUrlException('Local and internal hostnames cannot be monitored.');
            }
        }

        $addresses = $this->resolve($host);

        if ($addresses === []) {
            throw new UnsafeUrlException('The hostname could not be resolved to an IP address.');
        }

        foreach ($addresses as $address) {
            if ($this->isBlocked($address)) {
                throw new UnsafeUrlException('The URL points to a private, loopback, or reserved network.');
            }
        }
    }

    /**
     * @return array<int, string>
     */
    public function resolve(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [$host];
        }

        $addresses = [];

        $records = @dns_get_record($host, DNS_A | DNS_AAAA);

        if (is_array($records)) {
            foreach ($records as $record) {
                if (isset($record['ip'])) {
                    $addresses[] = $record['ip'];
                }

                if (isset($record['ipv6'])) {
                    $addresses[] = $record['ipv6'];
                }
            }
        }

        if ($addresses === []) {
            $legacy = @gethostbynamel($host);

            if (is_array($legacy)) {
                $addresses = $legacy;
            }
        }

        return array_values(array_unique($addresses));
    }

    public function isBlocked(string $ip): bool
    {
        $packed = @inet_pton($ip);

        if ($packed === false) {
            return true;
        }

        foreach (self::BLOCKED_RANGES as $cidr) {
            [$network, $bits] = explode('/', $cidr);

            $networkPacked = inet_pton($network);

            if ($networkPacked === false || strlen($networkPacked) !== strlen($packed)) {
                continue;
            }

            $bits = (int) $bits;
            $wholeBytes = intdiv($bits, 8);
            $remainder = $bits % 8;

            if (substr($packed, 0, $wholeBytes) !== substr($networkPacked, 0, $wholeBytes)) {
                continue;
            }

            if ($remainder === 0) {
                return true;
            }

            $mask = (0xFF << (8 - $remainder)) & 0xFF;

            if ((ord($packed[$wholeBytes]) & $mask) === (ord($networkPacked[$wholeBytes]) & $mask)) {
                return true;
            }
        }

        return false;
    }
}