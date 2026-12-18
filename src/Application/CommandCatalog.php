<?php
declare(strict_types=1);

namespace SwissChamp;

use RuntimeException;

final class CommandCatalog
{
    /** @return array<string, array{summary: string, usage: string, options: array<string, string>}> */
    public static function commands(): array
    {
        return [
            'git change-commit-date' => [
                'summary' => 'Change the latest commit date.',
                'usage' => 'champ git change-commit-date --repo PATH (--date DATE | --file PATH) --yes',
                'options' => [
                    'repo' => 'Local Git repository path.',
                    'date' => 'New date and time; use this or --file.',
                    'file' => 'File whose modification date supplies the new date; use this or --date.',
                    'yes' => 'Apply the change without a menu confirmation.',
                ],
            ],
            'git extract-folder' => [
                'summary' => 'Extract a folder into a new repository with history.',
                'usage' => 'champ git extract-folder --source FOLDER --branch NAME --destination PATH --yes',
                'options' => [
                    'source' => 'Existing folder inside the source repository.',
                    'branch' => 'Local branch whose history will be extracted.',
                    'destination' => 'New repository folder that does not exist.',
                    'yes' => 'Create the repository without a menu confirmation.',
                ],
            ],
            'git merge-repository' => [
                'summary' => 'Import a repository or selected content into another repository.',
                'usage' => 'champ git merge-repository --destination-repo PATH --source-repo PATH --branch NAME --destination-path RELATIVE [--source-path RELATIVE] --yes',
                'options' => [
                    'destination-repo' => 'Repository receiving the content.',
                    'source-repo' => 'Repository supplying the content.',
                    'branch' => 'Local source branch to import.',
                    'destination-path' => 'Path in the destination repository.',
                    'source-path' => 'Optional source file or folder; omit to import the whole repository.',
                    'yes' => 'Apply the merge without a menu confirmation.',
                ],
            ],
            'git search-history' => [
                'summary' => 'Count text occurrences in reachable Git file history.',
                'usage' => 'champ git search-history --repo PATH --text TEXT',
                'options' => [
                    'repo' => 'Local Git repository path.',
                    'text' => 'Literal text to search for.',
                ],
            ],
            'git remove-history-text' => [
                'summary' => 'Remove literal text from Git history.',
                'usage' => 'champ git remove-history-text --repo PATH --text TEXT --yes',
                'options' => [
                    'repo' => 'Local Git repository path.',
                    'text' => 'Literal text to remove.',
                    'yes' => 'Rewrite history without a menu confirmation.',
                ],
            ],
            'files apply-front-matter' => [
                'summary' => 'Apply date_created values as macOS creation dates.',
                'usage' => 'champ files apply-front-matter --path FILE_OR_FOLDER --yes',
                'options' => [
                    'path' => 'File or folder to process.',
                    'yes' => 'Apply file dates without a menu confirmation.',
                ],
            ],
            'files create' => [
                'summary' => 'Create an empty file at a new path.',
                'usage' => 'champ files create --path PATH --yes',
                'options' => [
                    'path' => 'Destination path including the new file name; parent folder must exist.',
                    'yes' => 'Create the file without a menu confirmation.',
                ],
            ],
            'files webloc-to-csv' => [
                'summary' => 'Export macOS Webloc files to a CSV file.',
                'usage' => 'champ files webloc-to-csv --source FOLDER --destination CSV_PATH --yes',
                'options' => [
                    'source' => 'Folder to scan recursively for .webloc files.',
                    'destination' => 'New CSV file path; its parent folder must exist.',
                    'yes' => 'Create the CSV without a menu confirmation.',
                ],
            ],
            'database connect-postgres' => [
                'summary' => 'Open an interactive PostgreSQL session through SSH.',
                'usage' => 'champ database connect-postgres --profile NAME',
                'options' => [
                    'profile' => 'Named connection from postgres.toml.',
                ],
            ],
            'network whois' => [
                'summary' => 'Look up registration information for a domain.',
                'usage' => 'champ network whois --domain NAME',
                'options' => [
                    'domain' => 'Domain name, such as example.com.',
                ],
            ],
            'network traceroute' => [
                'summary' => 'Trace the network route to a domain.',
                'usage' => 'champ network traceroute --domain NAME',
                'options' => [
                    'domain' => 'Domain name, such as example.com.',
                ],
            ],
            'servers connect' => [
                'summary' => 'Open an SSH session to a configured server.',
                'usage' => 'champ servers connect --server NAME',
                'options' => [
                    'server' => 'Server key from servers.toml, such as production.',
                ],
            ],
        ];
    }

    /** @return list<string> */
    public static function optionNames(string $command): array
    {
        return array_keys(self::commands()[$command]['options'] ?? []);
    }

    public static function help(?string $category = null, ?string $name = null): string
    {
        if ($category === 'file-date') {
            $category = 'files';
        }
        $commands = self::commands();
        if ($name !== null) {
            $key = $category . ' ' . $name;
            if (!isset($commands[$key])) {
                throw new RuntimeException('Unknown command: ' . $key);
            }
            $entry = $commands[$key];
            $lines = [$entry['summary'], '', 'Usage: ' . $entry['usage'], '', 'Arguments:'];
            foreach ($entry['options'] as $option => $description) {
                $lines[] = '  --' . $option . '  ' . $description;
            }
            return implode("\n", $lines) . "\n";
        }
        if ($category !== null && !in_array($category, ['git', 'files', 'database', 'network', 'servers'], true)) {
            throw new RuntimeException('Unknown category: ' . $category);
        }
        $title = match ($category) {
            'git' => 'Git',
            'files' => 'Files',
            'database' => 'Database',
            'network' => 'Network',
            'servers' => 'Servers',
            default => 'Swiss Champ',
        };
        $lines = [$title . ' direct commands',
            'Run champ without arguments for the guided menu.', ''];
        foreach ($commands as $key => $entry) {
            if ($category === null || str_starts_with($key, $category . ' ')) {
                $lines[] = '  ' . $entry['usage'];
                $lines[] = '    ' . $entry['summary'];
            }
        }
        $lines[] = '';
        $lines[] = 'Run champ help CATEGORY COMMAND for argument details.';
        $lines[] = 'Options may appear in any order. Shell quote paths or text with spaces.';
        return implode("\n", $lines) . "\n";
    }
}
