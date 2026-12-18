<?php
declare(strict_types=1);

namespace SwissChamp;

use RuntimeException;

final class PngCompression
{
    public static function destination(string $path): string
    {
        if (!is_file($path) || !is_readable($path) || !preg_match('/\.png$/iD', $path)
            || file_get_contents($path, false, null, 0, 8) !== "\x89PNG\r\n\x1a\n") {
            throw new RuntimeException('Choose a readable PNG file.');
        }
        $output = substr($path, 0, -4) . '-compressed.png';
        if (file_exists($output) || is_link($output)) {
            throw new RuntimeException("Output already exists: $output");
        }
        return $output;
    }

    public static function compress(string $path): ?string
    {
        $output = self::destination($path);
        try {
            Command::run(['pngquant', '--version']);
        } catch (RuntimeException $error) {
            throw new RuntimeException('Install pngquant and make sure it is on PATH.', 0, $error);
        }
        $data = Command::run(['pngquant', '--output', '-', '--', $path]);
        if (!str_starts_with($data, "\x89PNG\r\n\x1a\n")) {
            throw new RuntimeException('pngquant returned invalid output.');
        }
        if (strlen($data) >= filesize($path)) {
            return null;
        }
        $file = @fopen($output, 'xb');
        if (!$file) {
            throw new RuntimeException("Cannot create $output without overwriting an existing file.");
        }
        $written = fwrite($file, $data);
        if (!fclose($file) || $written !== strlen($data)) {
            unlink($output);
            throw new RuntimeException("Failed to save $output.");
        }
        return $output;
    }
}
