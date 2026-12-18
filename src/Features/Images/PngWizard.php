<?php
declare(strict_types=1);

namespace SwissChamp;

final class PngWizard extends Wizard
{
    public function run(): bool
    {
        $input = $this->ask('PNG file (blank to cancel): ');
        if ($input === null || $input === '') {
            return $input !== null;
        }
        $path = self::expandPath($input);
        $output = PngCompression::destination($path);
        echo "Reduce colors with pngquant (lossy). Keep $path and write $output only if smaller.\n";
        $answer = $this->ask('Compress? [y/N] ');
        if (!in_array(strtolower($answer ?? ''), ['y', 'yes'], true)) {
            echo "Cancelled.\n";
            return $answer !== null;
        }
        $saved = PngCompression::compress($path);
        if ($saved === null) {
            echo "No size reduction. No copy created.\n";
        } else {
            printf("Created %s (%d bytes saved).\n", $saved, filesize($path) - filesize($saved));
        }
        return true;
    }
}
