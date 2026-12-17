<?php
declare(strict_types=1);

namespace SwissChamp;

use DateTimeImmutable;
use RuntimeException;

final class GitRepository
{
    public function __construct(private string $directory)
    {
        $this->directory = rtrim($this->git(['rev-parse', '--show-toplevel']), "\r\n");
    }

    public function directory(): string
    {
        return $this->directory;
    }

    public function isClean(): bool
    {
        return trim($this->git(['status', '--porcelain', '--untracked-files=all'])) === '';
    }

    /** @return array{hash: string, subject: string, authorDate: string, commitDate: string} */
    public function latest(): array
    {
        $hash = trim($this->git(['rev-parse', '--verify', 'HEAD']));
        $fields = explode("\n", rtrim($this->git([
            'show', '-s', '--format=%s%n%aI%n%cI', $hash,
        ]), "\n"));
        return ['hash' => $hash, 'subject' => $fields[0],
            'authorDate' => $fields[1], 'commitDate' => $fields[2]];
    }

    public function amendDate(string $expectedHead, DateTimeImmutable $date): string
    {
        if ($this->latest()['hash'] !== $expectedHead) {
            throw new RuntimeException('HEAD changed during the preview. Start again to review the latest commit.');
        }
        $stamp = $date->format('Y-m-d\TH:i:sP');
        // --only without paths amends HEAD without including the staged index.
        $this->git(['commit', '--amend', '--only', '--allow-empty', '--no-edit', '--date=' . $stamp],
            ['GIT_COMMITTER_DATE' => $stamp]);
        return $this->latest()['hash'];
    }

    /** @param list<string> $arguments @param array<string, string> $environment */
    public function git(array $arguments, array $environment = []): string
    {
        return Command::run(array_merge(['git', '-C', $this->directory], $arguments), $environment);
    }
}
