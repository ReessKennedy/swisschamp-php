<?php
declare(strict_types=1);

namespace SwissChamp;

use RuntimeException;

final class HistoryRemoval
{
    public function __construct(
        private readonly GitRepository $repository,
        private readonly string $text,
    ) {
        if ($text === '') {
            throw new RuntimeException('Enter text to remove.');
        }
        if (trim($repository->git(['rev-parse', '--is-shallow-repository'])) === 'true') {
            throw new RuntimeException('The repository is a shallow clone. Fetch its full history before removing text.');
        }
        if (trim($repository->git(['status', '--porcelain'])) !== '') {
            throw new RuntimeException('The repository has uncommitted changes. Commit or stash them before rewriting history.');
        }
    }

    public static function requireDependency(): void
    {
        try {
            Command::run(['git', 'filter-repo', '--version']);
        } catch (RuntimeException $error) {
            throw new RuntimeException('History removal requires git-filter-repo. Install it with "brew install git-filter-repo" or "pipx install git-filter-repo", then retry.', 0, $error);
        }
    }

    /** @return array{before: string, after: string} */
    public function run(): array
    {
        self::requireDependency();
        $before = $this->repository->latest()['hash'];
        $needle = base64_encode($this->text);
        $callback = 'import base64; needle = base64.b64decode("' . $needle . '")';
        $blobCallback = $callback . '; blob.data = blob.data.replace(needle, b"")';
        $messageCallback = $callback . '; return message.replace(needle, b"")';

        if ($this->repository->latest()['hash'] !== $before) {
            throw new RuntimeException('HEAD changed during the preview. Start again to review the latest history.');
        }
        $this->repository->git([
            'filter-repo', '--force',
            '--blob-callback', $blobCallback,
            '--message-callback', $messageCallback,
        ]);
        $after = $this->repository->latest()['hash'];
        return ['before' => $before, 'after' => $after];
    }
}
