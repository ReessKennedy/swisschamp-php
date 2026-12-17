<?php
declare(strict_types=1);

namespace SwissChamp;

use RuntimeException;

final class Toml
{
    /** @return array<string, mixed> */
    public static function parse(string $contents, string $source = 'TOML'): array
    {
        $result = [];
        $section = [];
        foreach (preg_split('/\R/', $contents) ?: [] as $lineNumber => $line) {
            $line = trim(self::stripComment($line));
            if ($line === '') continue;
            if (preg_match('/^\[([A-Za-z0-9_.-]+)\]$/', $line, $match)) {
                $section = explode('.', $match[1]);
                self::ensureTable($result, $section, $source, $lineNumber + 1);
                continue;
            }
            if (!preg_match('/^([A-Za-z0-9_-]+)\s*=\s*(.+)$/', $line, $match)) {
                throw new RuntimeException("Invalid TOML in $source at line " . ($lineNumber + 1) . '.');
            }
            $target =& $result;
            foreach ($section as $part) $target =& $target[$part];
            $key = $match[1];
            if (array_key_exists($key, $target)) throw new RuntimeException("Duplicate TOML key $key in $source at line " . ($lineNumber + 1) . '.');
            $target[$key] = self::value($match[2], $source, $lineNumber + 1);
            unset($target);
        }
        return $result;
    }

    private static function stripComment(string $line): string
    {
        $quoted = false;
        for ($i = 0, $length = strlen($line); $i < $length; $i++) {
            if ($line[$i] === '"' && ($i === 0 || $line[$i - 1] !== '\\')) $quoted = !$quoted;
            if ($line[$i] === '#' && !$quoted) return substr($line, 0, $i);
        }
        return $line;
    }

    private static function value(string $value, string $source, int $line): string|int|bool
    {
        if (preg_match('/^"((?:\\\\.|[^"\\\\])*)"$/', $value, $match)) return stripcslashes($match[1]);
        if (preg_match("/^'([^']*)'$/", $value, $match)) return $match[1];
        if ($value === 'true') return true;
        if ($value === 'false') return false;
        if (preg_match('/^-?\d+$/', $value)) return (int) $value;
        throw new RuntimeException("Unsupported TOML value in $source at line $line.");
    }

    /** @param list<string> $parts @param array<string, mixed> $result */
    private static function ensureTable(array &$result, array $parts, string $source, int $line): void
    {
        foreach ($parts as $part) {
            if (isset($result[$part]) && !is_array($result[$part])) throw new RuntimeException("TOML table conflicts with a value in $source at line $line.");
            $result[$part] ??= [];
            $result =& $result[$part];
        }
    }
}
