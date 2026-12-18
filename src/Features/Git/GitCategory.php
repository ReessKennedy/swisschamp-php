<?php
declare(strict_types=1);

namespace SwissChamp;

final class GitCategory
{
    /** @return array<string, string> */
    public static function commands(): array
    {
        return [
            '1' => '◷ Date Change: latest commit',
            '2' => '⇱ Extract Subfolder as Repo (Keep History)',
            '3' => '⇲ Import Repo or Selected Content',
            '4' => '⌕ Search repo history for text',
            '5' => '⌫ Remove text from repository history',
        ];
    }

    public static function menu(): string
    {
        $lines = ["\nGit commands"];
        foreach (self::commands() as $number => $label) {
            $lines[] = '  ' . $number . ') ' . $label;
        }
        $lines[] = '  b) ← Back';
        $lines[] = '  ?) Direct command help';
        $lines[] = '  0) × Exit';
        return implode("\n", $lines) . "\n";
    }
}
