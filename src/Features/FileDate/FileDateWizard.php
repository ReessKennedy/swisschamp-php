<?php
declare(strict_types=1);

namespace SwissChamp;

use RuntimeException;
use Throwable;

final class FileDateWizard extends Wizard
{
    public function run(): bool
    {
        $this->helpCategory = 'file-date';
        while (true) {
            echo FileDateCategory::menu();
            $choice = $this->ask('Choose a file date command: ');
            if ($choice === null || $choice === '0') {
                return false;
            }
            if ($choice === 'b') {
                return true;
            }
            if (!array_key_exists($choice, FileDateCategory::commands())) {
                echo "Please enter 1, b, or 0.\n";
                continue;
            }
            try {
                $this->helpCommand = 'apply-front-matter';
                $this->applyFrontMatterDates();
            } catch (Throwable $error) {
                fwrite(STDERR, 'Error: ' . $error->getMessage() . "\n");
            } finally {
                $this->helpCommand = null;
            }
        }
    }

    private function applyFrontMatterDates(): void
    {
        $input = $this->ask('File or folder path (blank to cancel): ');
        if ($input === null || $input === '') {
            return;
        }
        $path = realpath(self::expandPath($input));
        if ($path === false || (!is_file($path) && !is_dir($path))) {
            throw new RuntimeException('That file or folder does not exist.');
        }
        FrontMatterDate::requireCreationDateSupport();
        echo "\nTarget: " . $path . "\n";
        echo "Field: date_created\n";
        echo "Recognized dates will be applied as macOS file creation dates.\n";
        if (strtolower($this->ask('Apply front-matter dates? [y/N]: ') ?? '') !== 'y') {
            echo "Cancelled.\n";
            return;
        }
        $result = FrontMatterDate::applyToPath($path);
        echo 'Applied creation dates: ' . $result['updated'] . "\n";
        if ($result['invalid'] !== []) {
            echo 'Skipped invalid date_created values: ' . implode(', ', $result['invalid']) . "\n";
        }
    }
}
