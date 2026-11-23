<?php
declare(strict_types=1);

namespace GitHelper;

use RuntimeException;
use Throwable;

final class RepositoryMerge
{
    public readonly string $prefix;
    public readonly string $destinationBranch;
    private string $sourceHead;
    private string $destinationHead;

    public function __construct(
        public readonly GitRepository $destination,
        public readonly GitRepository $source,
        public readonly string $sourceBranch,
        string $prefix,
    ) {
        if ($destination->directory() === $source->directory()) {
            throw new RuntimeException('Choose two different repositories.');
        }
        if (trim($source->git(['rev-parse', '--is-shallow-repository'])) === 'true') {
            throw new RuntimeException('The source is a shallow clone. Fetch its full history before merging.');
        }
        $branches = FolderExtraction::branches($source);
        if (!in_array($sourceBranch, $branches, true)) {
            throw new RuntimeException('Choose an existing local source branch.');
        }
        $this->destinationBranch = trim($destination->git(['symbolic-ref', '--quiet', '--short', 'HEAD']));
        if ($this->destinationBranch === '') {
            throw new RuntimeException('The destination repository is in detached HEAD state. Check out a local branch first.');
        }
        if (trim($destination->git(['status', '--porcelain', '--untracked-files=all'])) !== '') {
            throw new RuntimeException('The destination repository has uncommitted changes. Commit or stash them before merging.');
        }
        $this->prefix = self::normalizePrefix($prefix);
        $this->sourceHead = trim($source->git(['rev-parse', 'refs/heads/' . $sourceBranch]));
        $this->destinationHead = trim($destination->git(['rev-parse', 'HEAD']));
        if (trim($source->git(['rev-parse', '--is-bare-repository'])) === 'true') {
            throw new RuntimeException('The source repository must have a working tree.');
        }
    }

    /** @return array{mergeHash: string, sourceCommits: int} */
    public function run(?callable $progress = null): array
    {
        FolderExtraction::requireDependency();
        $this->checkState();
        $temporary = sys_get_temp_dir() . '/git-helper-merge-' . bin2hex(random_bytes(8));
        $remote = 'git-helper-import-' . bin2hex(random_bytes(4));
        $remoteAdded = false;
        $merged = false;
        if (!mkdir($temporary, 0777)) {
            throw new RuntimeException('Could not create a temporary source copy.');
        }
        try {
            $progress && $progress('Cloning the source branch into a temporary copy...');
            Command::run(['git', 'clone', '--no-local', '--single-branch', '--no-tags', '--branch',
                $this->sourceBranch, '--', $this->source->directory(), $temporary], ['GIT_LFS_SKIP_SMUDGE' => '1']);
            $copy = new GitRepository($temporary);
            if ($copy->latest()['hash'] !== $this->sourceHead) {
                throw new RuntimeException('The source branch changed while cloning. Start again.');
            }
            $progress && $progress('Rewriting source history under ' . $this->prefix . '/...');
            $copy->git(['filter-repo', '--to-subdirectory-filter', $this->prefix]);
            $sourceCommits = (int) trim($copy->git(['rev-list', '--count', 'HEAD']));

            $progress && $progress('Merging the rewritten history into the destination...');
            $this->destination->git(['remote', 'add', $remote, $temporary]);
            $remoteAdded = true;
            $this->destination->git(['fetch', '--no-tags', $remote, $this->sourceBranch]);
            $this->destination->git(['merge', '--allow-unrelated-histories', '--no-ff', '--no-edit',
                $remote . '/' . $this->sourceBranch]);
            $merged = true;
            $mergeHash = trim($this->destination->git(['rev-parse', 'HEAD']));
            return ['mergeHash' => $mergeHash, 'sourceCommits' => $sourceCommits];
        } catch (Throwable $error) {
            if (!$merged) {
                try {
                    $this->destination->git(['merge', '--abort']);
                } catch (Throwable) {
                    // There may not be an active merge to abort.
                }
            }
            throw new RuntimeException('Repository merge failed. The source was not modified. ' . $error->getMessage(), 0, $error);
        } finally {
            if ($remoteAdded) {
                try {
                    $this->destination->git(['remote', 'remove', $remote]);
                } catch (Throwable) {
                    // Leave the destination diagnostic state intact if cleanup fails.
                }
            }
            self::removeTemporaryDirectory($temporary);
        }
    }

    private function checkState(): void
    {
        if (trim($this->source->git(['rev-parse', 'refs/heads/' . $this->sourceBranch])) !== $this->sourceHead) {
            throw new RuntimeException('The source branch changed since the preview. Start again.');
        }
        if (trim($this->destination->git(['rev-parse', 'HEAD'])) !== $this->destinationHead) {
            throw new RuntimeException('The destination branch changed since the preview. Start again.');
        }
        if (trim($this->destination->git(['status', '--porcelain', '--untracked-files=all'])) !== '') {
            throw new RuntimeException('The destination repository changed since the preview. Commit or stash its changes, then start again.');
        }
    }

    private static function normalizePrefix(string $prefix): string
    {
        $prefix = rtrim($prefix, '/');
        if ($prefix === '' || str_starts_with($prefix, '/') || preg_match('/[\x00-\x1f:\\\\]/', $prefix)
            || array_intersect(explode('/', $prefix), ['', '.', '..', '.git'])) {
            throw new RuntimeException('Use a relative destination folder path, without ., .., colon, or backslash components.');
        }
        return $prefix;
    }

    private static function removeTemporaryDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }
        foreach (new \FilesystemIterator($directory) as $item) {
            if ($item->isDir() && !$item->isLink()) {
                self::removeTemporaryDirectory($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }
        @rmdir($directory);
    }
}
