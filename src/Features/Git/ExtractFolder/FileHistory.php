<?php
declare(strict_types=1);

namespace GitHelper;

use RuntimeException;

/** Trace the selected tip files backwards along every parent edge. */
final class FileHistory
{
    public static function snapshots(GitRepository $repo, string $head, string $folder, ?callable $progress): array
    {
        $tree = self::tree($repo, $head, [$folder]);
        $selected = [];
        foreach ($tree as $path => $_) {
            if (str_starts_with($path, $folder)) $selected[$path] = substr($path, strlen($folder));
        }
        $pending = [$head => $selected];
        $snapshots = [];
        $parents = [];
        $lines = explode("\n", trim($repo->git(['rev-list', '--topo-order', '--parents', $head])));
        foreach ($lines as $index => $line) {
            $parts = explode(' ', $line);
            $commit = array_shift($parts);
            $parents[$commit] = $parts[0] ?? null;
            $mapping = $pending[$commit] ?? [];
            unset($pending[$commit]);
            // Ask Git only for the paths still being traced. Loading the full
            // repository tree for every commit can exceed PHP's memory limit
            // in large monorepos.
            $tree = $mapping === [] ? [] : self::tree($repo, $commit, array_keys($mapping));
            $snapshot = [];
            foreach ($mapping as $path => $target) {
                if (!isset($tree[$path])) continue;
                if (isset($snapshot[$target]) && $snapshot[$target] !== $tree[$path]) {
                    throw new RuntimeException('Ambiguous file ancestry at commit ' . $commit);
                }
                $snapshot[$target] = $tree[$path];
            }
            $snapshots[$commit] = [];
            foreach ($snapshot as $target => [$mode, $object]) {
                $snapshots[$commit][base64_encode($target)] = [$mode, $object];
            }
            foreach ($parts as $parent) {
                $tokens = explode("\0", $repo->git(['diff-tree', '-r', '--no-commit-id', '--name-status', '-z',
                    '--no-ext-diff', '--no-textconv', '-M', '-l0', $parent, $commit]));
                $renames = [];
                $added = [];
                for ($i = 0; $i < count($tokens) && $tokens[$i] !== ''; ) {
                    $status = $tokens[$i++];
                    $path = $tokens[$i++];
                    if ($status[0] === 'R') $renames[$tokens[$i++]] = $path;
                    elseif ($status === 'A') $added[$path] = true;
                }
                foreach ($mapping as $path => $target) {
                    if (isset($added[$path])) continue;
                    $old = $renames[$path] ?? $path;
                    if (isset($pending[$parent][$old]) && $pending[$parent][$old] !== $target) {
                        throw new RuntimeException('Ambiguous shared file ancestry at commit ' . $parent);
                    }
                    $pending[$parent][$old] = $target;
                }
            }
            if ($progress && $index % 100 === 0) $progress('Tracing file history: ' . ($index + 1) . '/' . count($lines) . ' commits');
        }
        $changes = [];
        foreach ($snapshots as $commit => $snapshot) {
            $before = $snapshots[$parents[$commit] ?? ''] ?? [];
            $changes[$commit] = [];
            foreach ($before as $path => $_) {
                if (!isset($snapshot[$path])) $changes[$commit][] = ['D', $path, null, null];
            }
            foreach ($snapshot as $path => [$mode, $object]) {
                if (($before[$path] ?? null) !== [$mode, $object]) $changes[$commit][] = ['M', $path, $mode, $object];
            }
        }
        return $changes;
    }

    /** @param list<string> $paths */
    private static function tree(GitRepository $repo, string $commit, array $paths): array
    {
        $result = [];
        $arguments = ['ls-tree', '-r', '-z', $commit, '--'];
        foreach ($paths as $path) {
            $arguments[] = ':(literal)' . $path;
        }
        foreach (explode("\0", $repo->git($arguments)) as $entry) {
            if ($entry === '') continue;
            [$metadata, $path] = explode("\t", $entry, 2);
            [$mode, , $object] = explode(' ', $metadata);
            $result[$path] = [$mode, $object];
        }
        return $result;
    }
}
