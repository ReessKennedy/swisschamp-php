<?php
declare(strict_types=1);

namespace SwissChamp;

final class NetworkCategory
{
    /** @return array<string, string> */
    public static function commands(): array
    {
        return [
            '1' => 'Whois lookup for a domain',
            '2' => 'Traceroute for a domain',
        ];
    }

    public static function menu(): string
    {
        $lines = ["\nNetwork"];
        foreach (self::commands() as $number => $label) {
            $lines[] = '  ' . $number . ') ' . $label;
        }
        $lines[] = '  b) ← Back';
        $lines[] = '  ?) Help';
        $lines[] = '  0) × Exit';
        return implode("\n", $lines) . "\n";
    }
}
