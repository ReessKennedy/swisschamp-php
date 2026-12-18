<?php
declare(strict_types=1);

namespace SwissChamp;

final class FilesCategory
{
    /** @return array<string, string> */
    public static function commands(): array
    {
        return [
            '1' => 'Apply date_created front matter dates',
            '2' => 'Create a file',
            '3' => 'Weblog to CSV',
        ];
    }

    public static function menu(): string
    {
        $lines = ["\nFiles"];
        foreach (self::commands() as $number => $label) {
            $lines[] = '  ' . $number . ') ' . $label;
        }
        $lines[] = '  b) ← Back';
        $lines[] = '  ?) Help';
        $lines[] = '  0) × Exit';
        return implode("\n", $lines) . "\n";
    }
}
