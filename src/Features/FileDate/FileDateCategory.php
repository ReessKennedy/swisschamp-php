<?php
declare(strict_types=1);

namespace SwissChamp;

final class FileDateCategory
{
    /** @return array<string, string> */
    public static function commands(): array
    {
        return ['1' => 'Apply date_created front matter dates'];
    }

    public static function menu(): string
    {
        $lines = ["\nFile date commands"];
        foreach (self::commands() as $number => $label) {
            $lines[] = '  ' . $number . ') ' . $label;
        }
        $lines[] = '  b) ← Back';
        $lines[] = '  ?) Direct command help';
        $lines[] = '  0) × Exit';
        return implode("\n", $lines) . "\n";
    }
}
