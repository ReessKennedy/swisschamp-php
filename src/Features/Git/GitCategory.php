<?php
declare(strict_types=1);

namespace GitHelper;

final class GitCategory
{
    /** @return array<string, string> */
    public static function commands(): array
    {
        return [
            '1' => "Change the latest commit's date",
            '2' => 'Extract a folder into a new repository',
            '3' => 'Merge a repository or selected content into another repository',
            '4' => 'Search repository history for text',
            '5' => 'Remove text from repository history',
        ];
    }

    public static function menu(): string
    {
        $lines = ["\nGit commands"];
        foreach (self::commands() as $number => $label) {
            $lines[] = '  ' . $number . ') ' . $label;
        }
        $lines[] = '  b) Back';
        $lines[] = '  0) Exit';
        return implode("\n", $lines) . "\n";
    }
}
