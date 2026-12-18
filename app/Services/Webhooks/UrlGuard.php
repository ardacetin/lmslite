<?php

namespace App\Services\Webhooks;

use InvalidArgumentException;

/**
 * Keeps webhooks away from the server's own network (SSRF): only http(s) URLs whose host
 * resolves to public addresses are allowed. Checked when a hook is saved and again before
 * every delivery, and the delivery then connects to the address that was checked.
 */
class UrlGuard
{
    /**
     * The public address to connect to for this URL.
     *
     * @throws InvalidArgumentException when the URL is not allowed
     */
    public function resolve(string $url): string
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = $parts['host'] ?? '';
        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || isset($parts['user']) || isset($parts['pass'])) {
            throw new InvalidArgumentException(__('Use an http:// or https:// address.'));
        }

        $ips = $this->lookup(trim($host, '[]'));
        if ($ips === []) {
            throw new InvalidArgumentException(__('The address could not be resolved.'));
        }
        foreach ($ips as $ip) {
            if (! self::isPublic($ip)) {
                throw new InvalidArgumentException(__('Addresses on a private or local network are not allowed.'));
            }
        }

        return $ips[0];
    }

    /** @return list<string> every IPv4 and IPv6 address of the host */
    public function lookup(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }
        $ips = gethostbynamel($host) ?: [];
        foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $record) {
            if (! empty($record['ipv6'])) {
                $ips[] = $record['ipv6'];
            }
        }

        return array_values(array_unique($ips));
    }

    public static function isPublic(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) === false) {
            return false;
        }

        // Multicast is not covered by the global range flag.
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            ? (int) explode('.', $ip)[0] < 224
            : ! str_starts_with(strtolower($ip), 'ff');
    }
}
