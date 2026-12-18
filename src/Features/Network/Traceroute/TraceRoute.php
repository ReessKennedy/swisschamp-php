<?php
declare(strict_types=1);

namespace SwissChamp;

final class TraceRoute
{
    public static function run(string $domain): string
    {
        return Command::run(['traceroute', Domain::normalize($domain)]);
    }
}
