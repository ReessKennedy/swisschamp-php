<?php
declare(strict_types=1);

namespace SwissChamp;

use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Throwable;

abstract class Wizard
{
    protected ?string $helpCategory = null;
    protected ?string $helpCommand = null;

    public static function parseDate(string $value): DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(?::\d{2})?(?:\s?(?:Z|[+-]\d{2}:\d{2}))?$/D', $value)) {
            throw new RuntimeException('Enter a date such as 2026-11-21 14:30:00 or 2026-11-21T14:30:00-05:00.');
        }
        try {
            $date = new DateTimeImmutable($value);
            $errors = DateTimeImmutable::getLastErrors();
            if ($errors !== false && ($errors['warning_count'] || $errors['error_count'])) {
                throw new RuntimeException('Invalid date or time.');
            }
            return $date;
        } catch (Throwable $error) {
            throw new RuntimeException('Invalid date or time.', 0, $error);
        }
    }

    public static function fileDate(string $path, ?string $baseDirectory = null): DateTimeImmutable
    {
        $path = self::expandPath($path);
        if ($baseDirectory !== null && !str_starts_with($path, '/')) {
            $path = $baseDirectory . '/' . $path;
        }
        clearstatcache(true, $path);
        if (!is_file($path) || ($modified = @filemtime($path)) === false) {
            throw new RuntimeException('Cannot read that file. Enter a path to an existing file.');
        }
        return (new DateTimeImmutable('@' . $modified))->setTimezone(new DateTimeZone(date_default_timezone_get()));
    }

    protected static function expandPath(string $path): string
    {
        $path = self::unquotePath($path);
        if (str_starts_with($path, '~/')) {
            $home = getenv('HOME');
            if ($home === false) {
                throw new RuntimeException('HOME is unavailable. Enter an absolute path.');
            }
            $path = $home . substr($path, 1);
        }
        return $path;
    }

    protected static function unquotePath(string $path): string
    {
        if (strlen($path) >= 2 && (($path[0] === '"' && str_ends_with($path, '"'))
            || ($path[0] === "'" && str_ends_with($path, "'")))) {
            $path = substr($path, 1, -1);
        }
        return $path;
    }

    protected function ask(string $prompt): ?string
    {
        while (true) {
            echo $prompt;
            $line = fgets(STDIN);
            if ($line === false) {
                return null;
            }
            $value = trim($line);
            if ($value === '??') {
                return '?';
            }
            if ($value === '?') {
                echo "\n" . CommandCatalog::help($this->helpCategory, $this->helpCommand) . "\n";
                continue;
            }
            return $value;
        }
    }
}
