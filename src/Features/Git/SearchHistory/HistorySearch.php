<?php
declare(strict_types=1);

namespace SwissChamp;

use RuntimeException;

final class HistorySearch
{
    /** @return array{total: int, files: array<string, int>} */
    public static function search(GitRepository $repository, string $text): array
    {
        if ($text === '') {
            throw new RuntimeException('Enter text to search for.');
        }
        $matches = [];
        $total = 0;
        foreach (explode("\n", trim($repository->git(['rev-list', '--objects', '--all']))) as $line) {
            if ($line === '') continue;
            [$object, $path] = array_pad(explode(' ', $line, 2), 2, '');
            if ($path === '' || trim($repository->git(['cat-file', '-t', $object])) !== 'blob') continue;
            $count = substr_count($repository->git(['cat-file', 'blob', $object]), $text);
            if ($count > 0) {
                $matches[$path] = ($matches[$path] ?? 0) + $count;
                $total += $count;
            }
        }
        ksort($matches, SORT_STRING);
        return ['total' => $total, 'files' => $matches];
    }
}
