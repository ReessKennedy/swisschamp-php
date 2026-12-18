<?php
declare(strict_types=1);

namespace SwissChamp;

use RuntimeException;
use Throwable;

final class DirectCli extends Wizard
{
    /** @param list<string> $arguments */
    public function run(array $arguments): int
    {
        try {
            if (($arguments[0] ?? '') === 'file-date') {
                $arguments[0] = 'files';
            }
            if (in_array($arguments[0] ?? '', ['help', '--help', '-h'], true)) {
                if (count($arguments) > 3) {
                    throw new RuntimeException('Usage: champ help [category [command]]');
                }
                echo CommandCatalog::help($arguments[1] ?? null, $arguments[2] ?? null);
                return 0;
            }
            if (($arguments[1] ?? '') === 'help' && count($arguments) === 2) {
                echo CommandCatalog::help($arguments[0]);
                return 0;
            }
            $command = ($arguments[0] ?? '') . ' ' . ($arguments[1] ?? '');
            if (!isset(CommandCatalog::commands()[$command])) {
                throw new RuntimeException('Unknown command. Run champ help for available commands.');
            }
            $options = $this->parseOptions(array_slice($arguments, 2), CommandCatalog::optionNames($command));
            return match ($command) {
                'git change-commit-date' => $this->changeCommitDate($options),
                'git extract-folder' => $this->extractFolder($options),
                'git merge-repository' => $this->mergeRepository($options),
                'git search-history' => $this->searchHistory($options),
                'git remove-history-text' => $this->removeHistoryText($options),
                'files apply-front-matter' => $this->applyFrontMatter($options),
                'files create' => $this->createFile($options),
                'files webloc-to-csv' => $this->weblocToCsv($options),
                'database connect-postgres' => $this->connectPostgres($options),
                'network whois' => $this->whois($options),
                'network traceroute' => $this->traceroute($options),
                'servers connect' => $this->connectServer($options),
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
    private function createFile(array $options): int
    {
        $path = self::expandPath($this->required($options, 'path'));
        $destination = FileCreation::destination($path);
        $this->confirmed($options);
        echo 'Created file: ' . FileCreation::create($destination) . "\n";
        return 0;
    }

    /** @param array<string, string|bool> $options */
    private function weblocToCsv(array $options): int
    {
        $source = $this->existingPath($this->required($options, 'source'));
        if (!is_dir($source)) {
            throw new RuntimeException('--source must be a folder.');
        }
        $destination = self::expandPath($this->required($options, 'destination'));
        $this->confirmed($options);
        $result = WeblocToCsv::export($source, $destination, static fn (string $message) => print($message . "\n"));
        echo 'Total .webloc files found: ' . $result['total'] . "\n";
        echo 'Successfully processed: ' . $result['success'] . "\n";
        echo 'Errors: ' . $result['errors'] . "\n";
        echo 'Output saved to: ' . $result['output'] . "\n";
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

    /** @param array<string, string|bool> $options */
    private function whois(array $options): int
    {
        echo WhoisLookup::run($this->required($options, 'domain'));
        return 0;
    }

    /** @param array<string, string|bool> $options */
    private function traceroute(array $options): int
    {
        echo TraceRoute::run($this->required($options, 'domain'));
        return 0;
    }

    /** @param array<string, string|bool> $options */
    private function connectServer(array $options): int
    {
        $key = $this->required($options, 'server');
        $servers = ServerProfiles::loadServers(ServerProfiles::defaultDirectory());
        if (!isset($servers[$key])) {
            throw new RuntimeException('Unknown server: ' . $key);
        }
        $profile = $servers[$key];
        echo 'Connecting to ' . $profile['name'] . "...\n";
        return ServerConnection::connect($profile);
    }

}
