<?php
declare(strict_types=1);

namespace SwissChamp;

final class HelpMenu
{
    public static function run(?string $category = null, ?string $command = null): void
    {
        while (true) {
            echo "\nHelp\n  1) Read README.md\n  2) Direct command help\n  b) Back\n";
            echo 'Choose a help topic: ';
            $line = fgets(STDIN);
            if ($line === false) {
                return;
            }
            $choice = trim($line);
            if ($choice === 'b' || $choice === '0') {
                return;
            }
            if ($choice === '1') {
                $readme = file_get_contents(dirname(__DIR__, 2) . '/README.md');
                echo $readme === false ? "Could not read README.md.\n" : "\n" . $readme . "\n";
            } elseif ($choice === '2') {
                echo "\n" . CommandCatalog::help($category, $command) . "\n";
            } else {
                echo "Please enter 1, 2, or b.\n";
            }
        }
    }
}
