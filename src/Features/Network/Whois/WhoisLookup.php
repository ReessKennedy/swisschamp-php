<?php
declare(strict_types=1);

namespace SwissChamp;

final class WhoisLookup
{
    public static function run(string $domain): string
    {
        return Command::run(['whois', Domain::normalize($domain)]);
    }
}
