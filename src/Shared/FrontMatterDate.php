<?php
declare(strict_types=1);

namespace SwissChamp;

use DateTimeImmutable;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;

final class FrontMatterDate
{
    public const FIELD = 'date_created';

    public static function fromFile(string $path, string $field = self::FIELD): ?DateTimeImmutable
    {
        if (!is_file($path) || is_link($path)) {
            return null;
        }
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return null;
        }
        try {
            $contents = fread($handle, 131072);
        } finally {
            fclose($handle);
        }
        return $contents === false ? null : self::fromString($contents, $field);
    }

    public static function fromString(string $contents, string $field = self::FIELD): ?DateTimeImmutable
    {
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;
        if (!preg_match('/\A---[ \t]*\R(.*?)(?:\R---[ \t]*\R|\R\.\.\.[ \t]*\R)/s', $contents, $match)) {
            return null;
        }
        if (!preg_match('/^' . preg_quote($field, '/') . '[ \t]*:[ \t]*(.*)$/mi', $match[1], $valueMatch)) {
            return null;
        }
        $value = trim($valueMatch[1]);
        if (strlen($value) >= 2 && (($value[0] === '"' && str_ends_with($value, '"'))
            || ($value[0] === "'" && str_ends_with($value, "'")))) {
            $value = trim(substr($value, 1, -1));
        } else {
            $value = trim(preg_replace('/[ \t]+#.*$/', '', $value) ?? $value);
        }
        if ($value === '') {
            throw new RuntimeException('Empty ' . $field . ' value.');
        }
        try {
            return new DateTimeImmutable($value);
        } catch (Throwable $error) {
            throw new RuntimeException('Invalid ' . $field . ' value: ' . $value, 0, $error);
        }
    }

    /** @return array{updated: int, invalid: list<string>} */
    public static function applyToDirectory(string $directory, string $field = self::FIELD): array
    {
        self::requireCreationDateSupport();
        $updated = 0;
        $invalid = [];
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        foreach ($files as $file) {
            $path = $file->getPathname();
            if (!$file->isFile() || is_link($path) || str_contains($path, DIRECTORY_SEPARATOR . '.git' . DIRECTORY_SEPARATOR)) {
                continue;
            }
            try {
                $date = self::fromFile($path, $field);
                if ($date === null) {
                    continue;
                }
                self::setCreationDate($path, $date);
                $updated++;
            } catch (RuntimeException) {
                $invalid[] = substr($path, strlen(rtrim($directory, DIRECTORY_SEPARATOR)) + 1);
            }
        }
        return ['updated' => $updated, 'invalid' => $invalid];
    }

    /** @return array{updated: int, invalid: list<string>} */
    public static function applyToPath(string $path, string $field = self::FIELD): array
    {
        if (is_dir($path)) {
            return self::applyToDirectory($path, $field);
        }
        self::requireCreationDateSupport();
        try {
            $date = self::fromFile($path, $field);
            if ($date === null) {
                return ['updated' => 0, 'invalid' => []];
            }
            self::setCreationDate($path, $date);
            return ['updated' => 1, 'invalid' => []];
        } catch (RuntimeException) {
            return ['updated' => 0, 'invalid' => [basename($path)]];
        }
    }

    public static function setCreationDate(string $path, DateTimeImmutable $date): void
    {
        self::requireCreationDateSupport();
        Command::run(['/usr/bin/SetFile', '-d', $date->format('m/d/Y H:i:s'), $path]);
    }

    public static function requireCreationDateSupport(): void
    {
        if (PHP_OS_FAMILY !== 'Darwin' || !is_executable('/usr/bin/SetFile')) {
            throw new RuntimeException('Applying front-matter creation dates requires macOS SetFile. Install the Xcode Command Line Tools, then retry.');
        }
    }
}
