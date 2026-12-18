<?php
declare(strict_types=1);

namespace SwissChamp;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

final class WeblocToCsv
{
    /**
     * @param callable(string): void|null $progress
     * @return array{output: string, total: int, success: int, errors: int}
     */
    public static function export(string $sourceDirectory, string $destination, ?callable $progress = null): array
    {
        $source = realpath($sourceDirectory);
        if ($source === false || !is_dir($source)) {
            throw new RuntimeException('The Webloc source must be an existing folder.');
        }

        $parent = realpath(dirname($destination));
        $name = basename($destination);
        if ($parent === false || !is_dir($parent) || $name === '' || $name === '.' || $name === '..') {
            throw new RuntimeException('The CSV destination parent folder must exist, and the destination must include a file name.');
        }
        $output = rtrim($parent, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $name;
        if (file_exists($output) || is_link($output)) {
            throw new RuntimeException('A file or folder already exists at the CSV destination.');
        }

        $handle = @fopen($output, 'x');
        if ($handle === false) {
            throw new RuntimeException('Could not create the CSV destination.');
        }

        $total = 0;
        $success = 0;
        $errors = 0;
        try {
            self::writeRow($handle, ['Filename', 'URL', 'Creation Date', 'Relative Path']);
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if (!$file->isFile() || strtolower($file->getExtension()) !== 'webloc') {
                    continue;
                }
                $total++;
                $path = $file->getPathname();
                if ($progress !== null) {
                    $progress('Processing: ' . $path);
                }
                $url = self::extractUrl($path);
                $relative = substr($file->getPath(), strlen($source));
                $relative = ltrim($relative, DIRECTORY_SEPARATOR);
                $relative = $relative === '' ? '/' : $relative;
                self::writeRow($handle, [
                    $file->getFilename(),
                    $url ?? '[ERROR: Could not extract URL]',
                    self::creationDate($path),
                    $relative,
                ]);
                if ($url === null) {
                    $errors++;
                } else {
                    $success++;
                }
            }
            fclose($handle);
        } catch (\Throwable $error) {
            fclose($handle);
            @unlink($output);
            throw new RuntimeException('Could not export Webloc files: ' . $error->getMessage(), 0, $error);
        }

        return ['output' => $output, 'total' => $total, 'success' => $success, 'errors' => $errors];
    }

    /** @param resource $handle @param list<string> $row */
    private static function writeRow($handle, array $row): void
    {
        if (fputcsv($handle, $row, ',', '"', '') === false) {
            throw new RuntimeException('Could not write the CSV file.');
        }
    }

    private static function creationDate(string $path): string
    {
        if (PHP_OS_FAMILY === 'Darwin') {
            try {
                $timestamp = trim(Command::run(['stat', '-f', '%B', $path]));
                if ($timestamp !== '' && ctype_digit($timestamp)) {
                    return date('Y-m-d H:i:s', (int) $timestamp);
                }
            } catch (RuntimeException) {
                // Fall through to PHP's platform-independent metadata fallback.
            }
        }
        $timestamp = @filectime($path);
        return $timestamp === false ? 'Unknown' : date('Y-m-d H:i:s', $timestamp);
    }

    private static function extractUrl(string $path): ?string
    {
        $contents = @file_get_contents($path);
        if ($contents === false) {
            return null;
        }
        $previous = libxml_use_internal_errors(true);
        try {
            $xml = simplexml_load_string($contents);
            if ($xml === false || !isset($xml->dict)) {
                return null;
            }
            $foundUrlKey = false;
            foreach ($xml->dict->children() as $child) {
                if ($child->getName() === 'key') {
                    $foundUrlKey = (string) $child === 'URL';
                } elseif ($foundUrlKey && $child->getName() === 'string') {
                    return (string) $child;
                }
            }
            return null;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
