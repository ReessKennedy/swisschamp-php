<?php
declare(strict_types=1);

namespace SwissChamp;

use RuntimeException;

final class FileCreation
{
    public static function destination(string $path): string
    {
        if ($path === '' || str_contains($path, "\0") || str_ends_with($path, DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Enter a file path and name.');
        }
        $name = basename($path);
        if ($name === '' || $name === '.' || $name === '..') {
            throw new RuntimeException('Enter a file name at the end of the path.');
        }
        $parent = realpath(dirname($path));
        if ($parent === false || !is_dir($parent)) {
            throw new RuntimeException('The parent folder does not exist.');
        }
        return rtrim($parent, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $name;
    }

    public static function create(string $path): string
    {
        $destination = self::destination($path);
        // Exclusive creation leaves an existing file or symlink untouched.
        $handle = @fopen($destination, 'x');
        if ($handle === false) {
            if (file_exists($destination) || is_link($destination)) {
                throw new RuntimeException('A file or folder already exists at that path.');
            }
            throw new RuntimeException('Could not create the file at that path.');
        }
        fclose($handle);
        return $destination;
    }
}
