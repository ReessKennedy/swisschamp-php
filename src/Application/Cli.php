<?php
declare(strict_types=1);

namespace GitHelper;

use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Throwable;

final class Cli
{
    public function run(): int
    {
        // Use the machine's local timezone unless the caller explicitly supplies TZ.
        $zone = getenv('TZ');
        if ($zone !== false && $zone !== '') {
            try {
                date_default_timezone_set((new DateTimeZone($zone))->getName());
            } catch (Throwable) {
                fwrite(STDERR, "Invalid TZ environment variable.\n");
                return 1;
            }
        } else {
            $local = @readlink('/etc/localtime');
            if ($local !== false && str_contains($local, 'zoneinfo/')) {
                date_default_timezone_set(explode('zoneinfo/', $local, 2)[1]);
            }
        }

        while (true) {
            echo "\nFile Helper\n  1) Git commands\n  2) File date commands\n  0) Exit\n";
            $choice = $this->ask('Choose an option: ');
            if ($choice === null || $choice === '0') {
                return 0;
            }
            if (!in_array($choice, ['1', '2'], true)) {
                echo "Please enter 1, 2, or 0.\n";
                continue;
            }
            try {
                $continue = $choice === '1' ? $this->gitMenu() : $this->fileDateMenu();
                if (!$continue) {
                    return 0;
                }
            } catch (Throwable $error) {
                fwrite(STDERR, 'Error: ' . $error->getMessage() . "\n");
            }
        }
    }

    private function fileDateMenu(): bool
    {
        while (true) {
            echo FileDateCategory::menu();
            $choice = $this->ask('Choose a file date command: ');
            if ($choice === null || $choice === '0') {
                return false;
            }
            if ($choice === 'b') {
                return true;
            }
            if (!array_key_exists($choice, FileDateCategory::commands())) {
                echo "Please enter 1, b, or 0.\n";
                continue;
            }
            try {
                $this->applyFrontMatterDates();
            } catch (Throwable $error) {
                fwrite(STDERR, 'Error: ' . $error->getMessage() . "\n");
            }
        }
    }

    private function applyFrontMatterDates(): void
    {
        $input = $this->ask('File or folder path (blank to cancel): ');
        if ($input === null || $input === '') {
            return;
        }
        $path = realpath(self::expandPath($input));
        if ($path === false || (!is_file($path) && !is_dir($path))) {
            throw new RuntimeException('That file or folder does not exist.');
        }
        FrontMatterDate::requireCreationDateSupport();
        echo "\nTarget: " . $path . "\n";
        echo "Field: date_created\n";
        echo "Recognized dates will be applied as macOS file creation dates.\n";
        if (strtolower($this->ask('Apply front-matter dates? [y/N]: ') ?? '') !== 'y') {
            echo "Cancelled.\n";
            return;
        }
        $result = FrontMatterDate::applyToPath($path);
        echo 'Applied creation dates: ' . $result['updated'] . "\n";
        if ($result['invalid'] !== []) {
            echo 'Skipped invalid date_created values: ' . implode(', ', $result['invalid']) . "\n";
        }
    }

    private function gitMenu(): bool
    {
        while (true) {
            echo GitCategory::menu();
            $choice = $this->ask('Choose a Git command: ');
            if ($choice === null || $choice === '0') {
                return false;
            }
            if ($choice === 'b') {
                return true;
            }
            if (!array_key_exists($choice, GitCategory::commands())) {
                echo "Please enter 1, 2, 3, 4, 5, b, or 0.\n";
                continue;
            }
            try {
                if ($choice === '1') {
                    $this->changeDate();
                } elseif ($choice === '2') {
                    $this->extractFolder();
                } elseif ($choice === '3') {
                    $this->mergeRepository();
                } elseif ($choice === '4') {
                    $this->searchHistory();
                } else {
                    $this->removeHistoryText();
                }
            } catch (Throwable $error) {
                fwrite(STDERR, 'Error: ' . $error->getMessage() . "\n");
            }
        }
    }

    private function selectRepository(bool $requireClean = false): ?GitRepository
    {
        while (true) {
            $path = $this->ask('Repository folder path (blank to cancel): ');
            if ($path === null || $path === '') {
                return null;
            }
            try {
                $directory = realpath(self::expandPath($path));
                if ($directory === false || !is_dir($directory)) {
                    throw new RuntimeException('That folder does not exist. Enter a local repository folder.');
                }
                $repository = new GitRepository($directory);
                $repository->latest();
                break;
            } catch (RuntimeException $error) {
                echo 'Cannot use that repository: ' . $error->getMessage() . "\n";
            }
        }
        echo 'Selected repository: ' . $repository->directory() . "\n";
        if ($requireClean && !$repository->isClean()) {
            $this->dirtyRepositoryWarning();
            return null;
        }
        return $repository;
    }

    private function dirtyRepositoryWarning(): void
    {
        echo "\033[31mWarning: this repository has uncommitted changes. Commit or stash them before using this command.\033[0m\n";
        echo "No changes were made.\n";
    }

    private function changeDate(): void
    {
        $repository = $this->selectRepository();
        if ($repository === null) {
            return;
        }
        $commit = $repository->latest();
        while (true) {
            echo "\nChange latest commit date\n  1) Enter a date manually\n  2) Use a file's modification date\n  0) Back\n";
            $choice = $this->ask('Choose an option: ');
            if ($choice === null || $choice === '0') {
                return;
            }
            if (!in_array($choice, ['1', '2'], true)) {
                echo "Please enter 1, 2, or 0.\n";
                continue;
            }
            try {
                if ($choice === '1') {
                    echo 'Format: YYYY-MM-DD HH:MM[:SS] (optional Z or +HH:MM offset).' . "\n";
                    echo 'Without an offset, timezone is ' . date_default_timezone_get() . ".\n";
                    $value = $this->ask('New date (blank to cancel): ');
                    if ($value === null || $value === '') {
                        return;
                    }
                    $date = self::parseDate($value);
                } else {
                    echo "Relative file paths start from the selected repository's root folder.\n";
                    $value = $this->ask('File path (blank to cancel): ');
                    if ($value === null || $value === '') {
                        return;
                    }
                    $date = self::fileDate($value, $repository->directory());
                }
            } catch (RuntimeException $error) {
                echo $error->getMessage() . "\n";
                continue;
            }
            break;
        }

        echo "\nRepository: " . $repository->directory() . "\n";
        echo 'Commit: ' . substr($commit['hash'], 0, 12) . ' ' . $commit['subject'] . "\n";
        echo 'Author date:    ' . $commit['authorDate'] . "\n";
        echo 'Committer date: ' . $commit['commitDate'] . "\n";
        echo 'New date (both): ' . $date->format('Y-m-d H:i:s P') . "\n";
        echo "This rewrites the latest commit and changes its ID. Staged changes are excluded.\n";
        echo "If already pushed, updating the remote requires a force push; coordinate with collaborators.\n";
        if (strtolower($this->ask('Apply this change? [y/N]: ') ?? '') !== 'y') {
            echo "Cancelled.\n";
            return;
        }
        $hash = $repository->amendDate($commit['hash'], $date);
        echo 'Updated commit: ' . $hash . "\n";
        echo 'Previous commit: ' . $commit['hash'] . " (also available in git reflog).\n";
    }

    private function extractFolder(): void
    {
        $sourceFolder = $this->ask('Source folder path (absolute path, blank to cancel): ');
        if ($sourceFolder === null || $sourceFolder === '') {
            return;
        }
        $sourceFolder = realpath(self::expandPath($sourceFolder));
        if ($sourceFolder === false || !is_dir($sourceFolder)) {
            throw new RuntimeException('That source folder does not exist. Enter an absolute path to a folder in a local Git repository.');
        }
        $repository = new GitRepository($sourceFolder);
        if (!$repository->isClean()) {
            $this->dirtyRepositoryWarning();
            return;
        }
        $root = $repository->directory();
        if ($sourceFolder === $root || !str_starts_with($sourceFolder, $root . '/')) {
            throw new RuntimeException('The source path must be a folder inside the selected Git repository, not its root.');
        }
        $folder = ltrim(substr($sourceFolder, strlen($root)), '/');
        FolderExtraction::requireDependency();
        $branches = FolderExtraction::branches($repository);
        echo "\nChoose a local branch. Only its reachable history will be extracted; tags and other branches are excluded.\n";
        foreach ($branches as $i => $branch) {
            echo '  ' . ($i + 1) . ') ' . $branch . "\n";
        }
        while (true) {
            $choice = $this->ask('Branch number (blank to cancel): ');
            if ($choice === null || $choice === '') {
                return;
            }
            if (ctype_digit($choice) && isset($branches[(int) $choice - 1])) {
                $branch = $branches[(int) $choice - 1];
                break;
            }
            echo "Please choose a listed branch number.\n";
        }
        $destination = $this->ask('New repository folder path (must not exist; blank to cancel): ');
        if ($destination === null || $destination === '') {
            return;
        }
        $extraction = new FolderExtraction($repository, $branch, $folder, [],
            self::expandPath($destination), true);
        echo "\nExtraction summary\n";
        echo "  - Source repository: " . $repository->directory() . "\n";
        echo '  - Branch: ' . $branch . " (only this branch's history; no tags)\n";
        echo '  - Folder mapped to the new root: ' . $folder . "\n";
        echo '  - Destination: ' . $extraction->destination . "\n";
        echo "\nWhat will happen\n";
        echo "  - A separate clone will be filtered. The source repository stays intact.\n";
        echo "  - Only committed files are included. Authors and dates are retained; commit IDs change.\n";
        echo "  - Files currently in this folder are traced through Git-detected moves and renames. Earlier versions use today's relative filenames.\n";
        echo "  - A date_created front-matter value sets that extracted file's macOS creation date.\n";
        echo "  - No GitHub repository will be created and nothing will be pushed.\n\n";
        if (strtolower($this->ask('Create this repository? [y/N]: ') ?? '') !== 'y') {
            echo "Cancelled.\n";
            return;
        }
        $count = $extraction->run(static function (string $message): void {
            echo $message . "\n";
        });
        echo 'Created repository: ' . $extraction->destination . "\n";
        echo 'Retained commits: ' . $count . "\n";
        echo "Review the files and git log before connecting a new remote.\n";
    }

    private function mergeRepository(): void
    {
        echo "\nDestination repository\n";
        $destination = $this->selectRepository(true);
        if ($destination === null) {
            return;
        }
        echo "\nWhat should be imported?\n  1) Entire repository\n  2) One file or folder\n";
        while (true) {
            $scope = $this->ask('Import scope (blank to cancel): ');
            if ($scope === null || $scope === '') {
                return;
            }
            if (in_array($scope, ['1', '2'], true)) {
                break;
            }
            echo "Please choose 1 or 2.\n";
        }
        $selectedPath = null;
        if ($scope === '1') {
            echo "\nIncoming repository\n";
            $source = $this->selectRepository(true);
            if ($source === null) {
                return;
            }
        } else {
            $sourceInput = $this->ask('Source file or folder path (absolute path, blank to cancel): ');
            if ($sourceInput === null || $sourceInput === '') {
                return;
            }
            $sourcePath = realpath(self::expandPath($sourceInput));
            if ($sourcePath === false || (!is_file($sourcePath) && !is_dir($sourcePath))) {
                throw new RuntimeException('That source file or folder does not exist. Enter an absolute path inside a local Git repository.');
            }
            $source = new GitRepository(is_dir($sourcePath) ? $sourcePath : dirname($sourcePath));
            if (!$source->isClean()) {
                $this->dirtyRepositoryWarning();
                return;
            }
            $root = $source->directory();
            if ($sourcePath === $root || !str_starts_with($sourcePath, $root . '/')) {
                throw new RuntimeException('The source file or folder must be inside its Git repository, not at the repository root.');
            }
            $selectedPath = ['source' => ltrim(substr($sourcePath, strlen($root)), '/')];
            echo 'Selected source repository: ' . $root . "\n";
            echo 'Selected source path: ' . $selectedPath['source'] . "\n";
        }
        FolderExtraction::requireDependency();
        $branches = FolderExtraction::branches($source);
        echo "\nChoose the local source branch to import. Its history will be rewritten under the selected path.\n";
        foreach ($branches as $i => $branch) {
            echo '  ' . ($i + 1) . ') ' . $branch . "\n";
        }
        while (true) {
            $choice = $this->ask('Source branch number (blank to cancel): ');
            if ($choice === null || $choice === '') {
                return;
            }
            if (ctype_digit($choice) && isset($branches[(int) $choice - 1])) {
                $branch = $branches[(int) $choice - 1];
                break;
            }
            echo "Please choose a listed branch number.\n";
        }
        $destinationPath = null;
        if ($scope === '1') {
            $destinationPath = $this->ask('Destination subfolder for the incoming repository (blank to cancel): ');
            if ($destinationPath === null || $destinationPath === '') {
                return;
            }
        } else {
            $destinationPath = $this->ask('Destination file or folder path, relative to the repository root (blank to cancel): ');
            if ($destinationPath === null || $destinationPath === '') {
                return;
            }
            $selectedPath['destination'] = self::unquotePath($destinationPath);
        }
        $merge = new RepositoryMerge($destination, $source, $branch, self::unquotePath($destinationPath), $selectedPath);
        echo "\nDestination: " . $destination->directory() . " (branch " . $merge->destinationBranch . ")\n";
        echo "Source repository: " . $source->directory() . " (branch " . $branch . ")\n";
        if ($scope === '1') {
            echo 'Incoming files will be placed under: ' . $merge->destinationPath . "/\n";
        } else {
            echo 'Incoming path: ' . $selectedPath['source'] . "\n";
            echo 'Destination path: ' . $merge->destinationPath . "\n";
        }
        echo "The source repository stays untouched. Its commit IDs will change because its paths are being rewritten.\n";
        echo "The destination must remain clean while the merge runs.\n";
        if (strtolower($this->ask('Merge this content? [y/N]: ') ?? '') !== 'y') {
            echo "Cancelled.\n";
            return;
        }
        $result = $merge->run(static function (string $message): void {
            echo $message . "\n";
        });
        echo 'Merged repository. Merge commit: ' . $result['mergeHash'] . "\n";
        echo 'Rewritten source commits: ' . $result['sourceCommits'] . "\n";
        echo "The temporary import remote was removed. Review the destination history and files.\n";
    }

    private function searchHistory(): void
    {
        $repository = $this->selectRepository();
        if ($repository === null) return;
        $text = $this->ask('Text to search for (blank to cancel): ');
        if ($text === null || $text === '') return;
        $result = HistorySearch::search($repository, $text);
        echo "\nTotal instances: " . $result['total'] . "\n";
        if ($result['files'] === []) {
            echo "Files: none\n";
            return;
        }
        echo "Files:\n";
        foreach ($result['files'] as $file => $count) {
            echo '  ' . $file . ' (' . $count . ")\n";
        }
    }

    private function removeHistoryText(): void
    {
        $repository = $this->selectRepository(true);
        if ($repository === null) {
            return;
        }
        $text = $this->ask('Text to remove from history (blank to cancel): ');
        if ($text === null || $text === '') {
            return;
        }
        $removal = new HistoryRemoval($repository, $text);
        echo "\nRepository: " . $repository->directory() . "\n";
        echo "The literal text will be removed from every reachable historical file and commit message.\n";
        echo "This rewrites all local branches and tags, changes commit IDs, removes the configured origin, and cannot be undone from the repository itself.\n";
        echo "Make a backup before continuing if you may need the original history.\n";
        if (strtolower($this->ask('Rewrite this repository? [y/N]: ') ?? '') !== 'y') {
            echo "Cancelled.\n";
            return;
        }
        $result = $removal->run();
        echo 'Updated HEAD: ' . $result['after'] . "\n";
        echo 'Previous HEAD: ' . $result['before'] . " (keep a separate backup if recovery is needed).\n";
        echo "Review all branches and tags before pushing rewritten history with force-with-lease.\n";
    }

    public static function parseDate(string $value): DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(?::\d{2})?(?:\s?(?:Z|[+-]\d{2}:\d{2}))?$/D', $value)) {
            throw new RuntimeException('Enter a date such as 2026-11-21 14:30:00 or 2026-11-21T14:30:00-05:00.');
        }
        try {
            $date = new DateTimeImmutable($value);
            $errors = DateTimeImmutable::getLastErrors();
            if ($errors !== false && ($errors['warning_count'] || $errors['error_count'])) {
                throw new RuntimeException('Invalid date or time.');
            }
            return $date;
        } catch (Throwable $error) {
            throw new RuntimeException('Invalid date or time.', 0, $error);
        }
    }

    public static function fileDate(string $path, ?string $baseDirectory = null): DateTimeImmutable
    {
        $path = self::expandPath($path);
        if ($baseDirectory !== null && !str_starts_with($path, '/')) {
            $path = $baseDirectory . '/' . $path;
        }
        clearstatcache(true, $path);
        if (!is_file($path) || ($modified = @filemtime($path)) === false) {
            throw new RuntimeException('Cannot read that file. Enter a path to an existing file.');
        }
        return (new DateTimeImmutable('@' . $modified))->setTimezone(new DateTimeZone(date_default_timezone_get()));
    }

    private static function expandPath(string $path): string
    {
        $path = self::unquotePath($path);
        if (str_starts_with($path, '~/')) {
            $home = getenv('HOME');
            if ($home === false) {
                throw new RuntimeException('HOME is unavailable. Enter an absolute path.');
            }
            $path = $home . substr($path, 1);
        }
        return $path;
    }

    private static function unquotePath(string $path): string
    {
        if (strlen($path) >= 2 && (($path[0] === '"' && str_ends_with($path, '"'))
            || ($path[0] === "'" && str_ends_with($path, "'")))) {
            $path = substr($path, 1, -1);
        }
        return $path;
    }

    private function ask(string $prompt): ?string
    {
        echo $prompt;
        $line = fgets(STDIN);
        return $line === false ? null : trim($line);
    }
}
