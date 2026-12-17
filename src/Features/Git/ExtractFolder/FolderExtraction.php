<?php
declare(strict_types=1);

namespace SwissChamp;

use RuntimeException;
use Throwable;

final class FolderExtraction
{
    public readonly string $destination;
    /** @var list<string> */
    public readonly array $paths;
    private string $sourceHead;

    /** @param list<string> $previousPaths */
    public function __construct(
        public readonly GitRepository $source,
        public readonly string $branch,
        string $folder,
        array $previousPaths,
        string $destination,
        private readonly bool $followFiles = false,
    ) {
        if (trim($source->git(['rev-parse', '--is-shallow-repository'])) === 'true') {
            throw new RuntimeException('The source is a shallow clone. Fetch its full history before extracting.');
        }
        $branches = self::branches($source);
        if (!in_array($branch, $branches, true)) {
            throw new RuntimeException('Choose an existing local branch.');
        }
        $this->sourceHead = trim($source->git(['rev-parse', 'refs/heads/' . $branch]));
        $paths = array_map(self::normalizeFolder(...), array_merge([$folder], $previousPaths));
        $this->paths = array_values(array_unique($paths));
        foreach ($this->paths as $i => $path) {
            foreach (array_slice($this->paths, $i + 1) as $other) {
                if (str_starts_with($path, $other) || str_starts_with($other, $path)) {
                    throw new RuntimeException('Folder paths must not overlap or contain each other.');
                }
            }
        }
        if (trim($source->git(['cat-file', '-t', $this->sourceHead . ':' . rtrim($this->paths[0], '/')])) !== 'tree') {
            throw new RuntimeException('The selected path must be a committed folder on the chosen branch.');
        }
        foreach (array_slice($this->paths, 1) as $path) {
            if (trim($source->git(['log', '-1', '--format=%H', $this->sourceHead, '--', ':(literal)' . $path])) === '') {
                throw new RuntimeException('No history found for previous folder: ' . $path);
            }
        }
        $parent = realpath(dirname($destination));
        $name = basename($destination);
        if ($parent === false || !is_dir($parent) || in_array($name, ['', '.', '..'], true)) {
            throw new RuntimeException('Choose a new folder inside an existing destination parent directory.');
        }
        $this->destination = $parent . '/' . $name;
        $this->checkDestination();
    }

    public static function requireDependency(): void
    {
        try {
            Command::run(['git', 'filter-repo', '--version']);
        } catch (RuntimeException $error) {
            throw new RuntimeException('Folder extraction requires git-filter-repo. Install it with "brew install git-filter-repo" or "pipx install git-filter-repo", then retry.', 0, $error);
        }
    }

    /** @return list<string> */
    public static function branches(GitRepository $source): array
    {
        $names = trim($source->git(['for-each-ref', '--format=%(refname:short)', 'refs/heads/']));
        return $names === '' ? [] : explode("\n", $names);
    }

    private static function normalizeFolder(string $path): string
    {
        $path = rtrim($path, '/');
        if ($path === '' || str_starts_with($path, '/') || preg_match('/[\x00-\x1f:\\\\]/', $path)
            || array_intersect(explode('/', $path), ['', '.', '..', '.git'])) {
            throw new RuntimeException('Use a repository-relative folder path, without ., .., colon, or backslash components.');
        }
        return $path . '/';
    }

    private function checkDestination(): void
    {
        if (file_exists($this->destination) || is_link($this->destination)) {
            throw new RuntimeException('The destination already exists. Choose a new folder; existing folders are never overwritten.');
        }
        if (str_starts_with($this->destination . '/', $this->source->directory() . '/')) {
            throw new RuntimeException('Choose a destination outside the source repository.');
        }
    }

    /** @param null|callable(string): void $progress */
    public function run(?callable $progress = null): int
    {
        self::requireDependency();
        $this->checkDestination();
        if (trim($this->source->git(['rev-parse', 'refs/heads/' . $this->branch])) !== $this->sourceHead) {
            throw new RuntimeException('The selected branch changed since the preview. Start again.');
        }
        // Reserve our own empty destination; never operate on an existing folder.
        if (!mkdir($this->destination, 0777)) {
            throw new RuntimeException('Could not create destination folder.');
        }
        try {
            $progress && $progress('Cloning the selected branch into a separate repository...');
            Command::run(['git', 'clone', '--no-local', '--single-branch', '--no-tags', '--branch',
                $this->branch, '--', $this->source->directory(), $this->destination], ['GIT_LFS_SKIP_SMUDGE' => '1']);
            $copy = new GitRepository($this->destination);
            if ($copy->latest()['hash'] !== $this->sourceHead) {
                throw new RuntimeException('The source branch changed while cloning. Start again with a new destination.');
            }
            $args = ['filter-repo', '--preserve-commit-hashes'];
            if ($this->followFiles) {
                $data = tmpfile();
                if ($data === false) throw new RuntimeException('Could not create history plan.');
                try {
                    $progress && $progress('Tracing selected file history with Go...');
                    Command::run(['go', 'run', __DIR__ . '/tracer/main.go', $copy->directory(),
                        $this->sourceHead, $this->paths[0], stream_get_meta_data($data)['uri']]);
                    $location = base64_encode(stream_get_meta_data($data)['uri']);
                    $callback = "import json, base64\n"
                        . "global finance_history_plan\n"
                        . "if 'finance_history_plan' not in globals():\n"
                        . "  with open(base64.b64decode('" . $location . "'), 'rb') as f: finance_history_plan = json.load(f)\n"
                        . "commit.file_changes = [FileChange(t.encode(), base64.b64decode(p), o.encode() if o else None, m.encode() if m else None) for t,p,m,o in finance_history_plan[commit.original_id.decode()]]\n";
                    $copy->git(array_merge($args, ['--commit-callback', $callback]), ['GIT_LFS_SKIP_SMUDGE' => '1']);
                } finally {
                    fclose($data);
                }
            } else {
            foreach ($this->paths as $path) {
                $args[] = '--path';
                $args[] = $path;
                $args[] = '--path-rename';
                $args[] = $path . ':';
            }
            $progress && $progress('Filtering history and moving the selected folder to the new root...');
            $copy->git($args, ['GIT_LFS_SKIP_SMUDGE' => '1']);
            }
            $copy->latest();
            if ($this->followFiles && $copy->git(['ls-tree', '-r', '-z', 'HEAD']) !==
                $this->source->git(['ls-tree', '-r', '-z', $this->sourceHead . ':' . rtrim($this->paths[0], '/')])) {
                throw new RuntimeException('Extracted files differ from the selected source snapshot. Review the incomplete copy.');
            }
            // Never retain a push target pointing back to the monorepo.
            if (in_array('origin', explode("\n", trim($copy->git(['remote']))), true)) {
                $copy->git(['remote', 'remove', 'origin']);
            }
            $frontMatterDates = FrontMatterDate::applyToDirectory($this->destination);
            if ($frontMatterDates['updated'] > 0) {
                $count = $frontMatterDates['updated'];
                $progress && $progress('Applied date_created front matter to ' . $count
                    . ' file creation date' . ($count === 1 ? '.' : 's.'));
            }
            if ($frontMatterDates['invalid'] !== []) {
                $progress && $progress('Skipped invalid date_created front matter in: '
                    . implode(', ', $frontMatterDates['invalid']));
            }
            return (int) trim($copy->git(['rev-list', '--count', 'HEAD']));
        } catch (Throwable $error) {
            // Preserve a failed copy for inspection; never delete arbitrary paths.
            throw new RuntimeException('Extraction failed. The source was not modified. An incomplete copy may remain at '
                . $this->destination . ". Inspect or remove it before retrying.\n" . $error->getMessage(), 0, $error);
        }
    }
}
