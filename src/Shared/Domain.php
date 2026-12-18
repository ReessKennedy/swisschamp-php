<?php
declare(strict_types=1);

namespace SwissChamp;

use RuntimeException;

final class Domain
{
    public static function normalize(string $value): string
    {
        $domain = strtolower(rtrim($value, '.'));
        if ($domain === '' || strlen($domain) > 253 || !str_contains($domain, '.')
            || filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
            || filter_var($domain, FILTER_VALIDATE_IP) !== false) {
            throw new RuntimeException('Enter a domain name such as example.com, without a URL or path.');
        }
        return $domain;
    }
}
