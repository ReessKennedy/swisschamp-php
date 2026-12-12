<?php
declare(strict_types=1);

namespace GitHelper;

final class GitCategory
{
    /** @return array<string, string> */
    public static function commands(): array
    {
        return [
            '1' => '🕒 Date Change: latest commit',
            '2' => '📤 Folder Extract: New repo from larger, current repo - preserve file history',
            '3' => '📥 Folder Merge: Merge a repository or selected content into another repository',
            '4' => '🔎 Search repo history for text',
            '5' => '🧹 Remove text from repository history',
        ];
    }

    public static function menu(): string
    {
        $lines = ["\nGit commands"];
        foreach (self::commands() as $number => $label) {
            $lines[] = '  ' . $number . ') ' . $label;
        }
        $lines[] = '  b) ↩️ Back';
        $lines[] = '  0) 🚪 Exit';
        return implode("\n", $lines) . "\n";
    }
}
