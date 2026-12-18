<?php
declare(strict_types=1);

namespace SwissChamp;

use RuntimeException;
use Throwable;

final class DirectCli extends Wizard
{
    private const OPTIONS = [
        'git change-commit-date' => ['repo', 'date', 'file', 'yes'],
        'git extract-folder' => ['source', 'branch', 'destination', 'yes'],
        'git merge-repository' => ['destination-repo', 'source-repo', 'branch', 'destination-path', 'source-path', 'yes'],
        'git search-history' => ['repo', 'text'],
        'git remove-history-text' => ['repo', 'text', 'yes'],
        'file-date apply-front-matter' => ['path', 'yes'],
        'database connect-postgres' => ['profile'],
    ];

    /** @param list<string> $arguments */
    public function run(array $arguments): int
    {
        if (in_array($arguments[0] ?? '', ['help', '--help', '-h'], true)) {
            echo self::help();
            return 0;
        }
        try {
            $command = ($arguments[0] ?? '') . ' ' . ($arguments[1] ?? '');
            if (!isset(self::OPTIONS[$command])) {
                throw new RuntimeException('Unknown command. Run champ help for available commands.');
            }
            $options = $this->parseOptions(array_slice($arguments, 2), self::OPTIONS[$command]);
            return match ($command) {
                'git change-commit-date' => $this->changeCommitDate($options),
                'git extract-folder' => $this->extractFolder($options),
                'git merge-repository' => $this->mergeRepository($options),
                'git search-history' => $this->searchHistory($options),
                'git remove-history-text' => $this->removeHistoryText($options),
                'file-date apply-front-matter' => $this->applyFrontMatter($options),
                'database connect-postgres' => $this->connectPostgres($options),
            };
        } catch (Throwable $error) {
            fwrite(STDERR, 'Error: ' . $error->getMessage() . "\n");
            return 1;
        }
    }

    /** @param list<string> $arguments @param list<string> $allowed @return array<string, string|bool> */
    private function parseOptions(array $arguments, array $allowed): array
    {
        $options = [];
        for ($i = 0; $i < count($arguments); $i++) {
            $token = $arguments[$i];
            if (!str_starts_with($token, '--') || !in_array(substr($token, 2), $allowed, true)) {
                throw new RuntimeException('Unknown option: ' . $token);
            }
            $name = substr($token, 2);
            if (isset($options[$name])) {
                throw new RuntimeException('Repeated option: ' . $token);
            }
            if ($name === 'yes') {
                $options[$name] = true;
                continue;
            }
            $value = $arguments[++$i] ?? null;
            if ($value === null || $value === '' || str_starts_with($value, '--')) {
                throw new RuntimeException('Missing value for ' . $token);
            }
            $options[$name] = $value;
        }
        return $options;
    }

    /** @param array<string, string|bool> $options */
    private function required(array $options, string $name): string
    {
        if (!isset($options[$name])) {
            throw new RuntimeException('Missing --' . $name . '. Run champ help for usage.');
        }
        return (string) $options[$name];
    }

    /** @param array<string, string|bool> $options */
    private function confirmed(array $options): void
    {
        if (($options['yes'] ?? false) !== true) {
            throw new RuntimeException('This command changes data. Pass --yes to apply it.');
        }
    }

    private function existingPath(string $path): string
    {
        $resolved = realpath(self::expandPath($path));
        if ($resolved === false) {
            throw new RuntimeException('Path does not exist: ' . $path);
        }
        return $resolved;
    }

    /** @param array<string, string|bool> $options */
    private function changeCommitDate(array $options): int
    {
        $repo = new GitRepository($this->existingPath($this->required($options, 'repo')));
        if (isset($options['date']) === isset($options['file'])) {
            throw new RuntimeException('Pass exactly one of --date or --file.');
        }
        $date = isset($options['date']) ? self::parseDate((string) $options['date'])
            : self::fileDate((string) $options['file'], $repo->directory());
        $this->confirmed($options);
        $before = $repo->latest()['hash'];
        $after = $repo->amendDate($before, $date);
        echo 'Updated commit: ' . $after . "\nPrevious commit: " . $before . "\n";
        return 0;
    }

    /** @param array<string, string|bool> $options */
    private function extractFolder(array $options): int
    {
        $source = $this->existingPath($this->required($options, 'source'));
        if (!is_dir($source)) {
            throw new RuntimeException('--source must be a folder.');
        }
        $repo = new GitRepository($source);
        if (!$repo->isClean()) {
            throw new RuntimeException('The source repository has uncommitted changes.');
        }
        $root = $repo->directory();
        if (!str_starts_with($source, $root . '/')) {
            throw new RuntimeException('--source must be a folder inside the repository.');
        }
        $extraction = new FolderExtraction($repo, $this->required($options, 'branch'),
            substr($source, strlen($root) + 1), [], self::expandPath($this->required($options, 'destination')), true);
        $this->confirmed($options);
        $count = $extraction->run(static fn (string $message) => print($message . "\n"));
        echo 'Created repository: ' . $extraction->destination . "\nRetained commits: " . $count . "\n";
        return 0;
    }

    /** @param array<string, string|bool> $options */
    private function mergeRepository(array $options): int
    {
        $destination = new GitRepository($this->existingPath($this->required($options, 'destination-repo')));
        $source = new GitRepository($this->existingPath($this->required($options, 'source-repo')));
        if (!$source->isClean()) {
            throw new RuntimeException('The source repository has uncommitted changes.');
        }
        $path = $this->required($options, 'destination-path');
        $selected = isset($options['source-path'])
            ? ['source' => (string) $options['source-path'], 'destination' => $path] : null;
        $merge = new RepositoryMerge($destination, $source, $this->required($options, 'branch'), $path, $selected);
        $this->confirmed($options);
        $result = $merge->run(static fn (string $message) => print($message . "\n"));
        echo 'Merged repository. Merge commit: ' . $result['mergeHash'] . "\n";
        echo 'Rewritten source commits: ' . $result['sourceCommits'] . "\n";
        return 0;
    }

    /** @param array<string, string|bool> $options */
    private function searchHistory(array $options): int
    {
        $repo = new GitRepository($this->existingPath($this->required($options, 'repo')));
        $result = HistorySearch::search($repo, $this->required($options, 'text'));
        echo 'Total instances: ' . $result['total'] . "\n";
        foreach ($result['files'] as $path => $count) {
            echo '  ' . $path . ' (' . $count . ")\n";
        }
        return 0;
    }

    /** @param array<string, string|bool> $options */
    private function removeHistoryText(array $options): int
    {
        $repo = new GitRepository($this->existingPath($this->required($options, 'repo')));
        $removal = new HistoryRemoval($repo, $this->required($options, 'text'));
        $this->confirmed($options);
        $result = $removal->run();
        echo 'Updated HEAD: ' . $result['after'] . "\nPrevious HEAD: " . $result['before'] . "\n";
        return 0;
    }

    /** @param array<string, string|bool> $options */
    private function applyFrontMatter(array $options): int
    {
        $path = $this->existingPath($this->required($options, 'path'));
        if (!is_file($path) && !is_dir($path)) {
            throw new RuntimeException('--path must be a file or folder.');
        }
        $this->confirmed($options);
        $result = FrontMatterDate::applyToPath($path);
        echo 'Applied creation dates: ' . $result['updated'] . "\n";
        if ($result['invalid'] !== []) {
            echo 'Skipped invalid date_created values: ' . implode(', ', $result['invalid']) . "\n";
        }
        return 0;
    }

    /** @param array<string, string|bool> $options */
    private function connectPostgres(array $options): int
    {
        $name = $this->required($options, 'profile');
        foreach (ServerProfiles::load(ServerProfiles::defaultDirectory()) as $profile) {
            if ($profile['name'] === $name) {
                echo 'Connecting to ' . $name . "...\n";
                return PostgresConnection::connect($profile);
            }
        }
        throw new RuntimeException('Unknown PostgreSQL profile: ' . $name);
    }

    private static function help(): string
    {
        return <<<'HELP'
Usage: champ [category command options]
Run champ without arguments for the guided menu.

  champ git change-commit-date --repo PATH (--date DATE | --file PATH) --yes
  champ git extract-folder --source FOLDER --branch NAME --destination PATH --yes
  champ git merge-repository --destination-repo PATH --source-repo PATH --branch NAME --destination-path RELATIVE [--source-path RELATIVE] --yes
  champ git search-history --repo PATH --text TEXT
  champ git remove-history-text --repo PATH --text TEXT --yes
  champ file-date apply-front-matter --path FILE_OR_FOLDER --yes
  champ database connect-postgres --profile NAME

Options may appear in any order. Paths with spaces should be quoted by the shell.
--yes explicitly authorizes a command that changes files or Git history.

HELP;
    }
}
