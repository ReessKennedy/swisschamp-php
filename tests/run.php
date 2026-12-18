<?php
declare(strict_types=1);

require __DIR__ . '/../src/Application/bootstrap.php';
require __DIR__ . '/extraction.php';
require __DIR__ . '/merge.php';
require __DIR__ . '/database.php';
require __DIR__ . '/network.php';
require __DIR__ . '/servers.php';

use SwissChamp\Cli;
use SwissChamp\FrontMatterDate;
use SwissChamp\GitRepository;
use SwissChamp\FileCreation;

function command(array $args, string $cwd, string $input = ''): string
{
    $process = proc_open($args, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $cwd);
    fwrite($pipes[0], $input);
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    if (proc_close($process) !== 0) {
        throw new RuntimeException($error ?: $output);
    }
    return $output . $error;
}

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function rejects(callable $action, string $message): void
{
    try {
        $action();
    } catch (RuntimeException) {
        return;
    }
    throw new RuntimeException($message);
}

function removeDirectory(string $path): void
{
    foreach (new FilesystemIterator($path) as $item) {
        if ($item->isDir() && !$item->isLink()) {
            removeDirectory($item->getPathname());
        } else {
            unlink($item->getPathname());
        }
    }
    rmdir($path);
}

$temp = sys_get_temp_dir() . '/champ-test-' . bin2hex(random_bytes(6));
mkdir($temp);
$launch = $temp . '-launcher';
mkdir($launch);
$git = fn (array $args): string => command(array_merge(['git'], $args), $temp);
$entry = dirname(__DIR__) . '/champ.php';
try {
    date_default_timezone_set('America/New_York');
    check(FrontMatterDate::fromString("---\ndate_created: 2021-07-25\ntitle: Test\n---\nBody")?->format('Y-m-d H:i:s')
        === '2021-07-25 00:00:00', 'ISO front-matter date parsing failed.');
    check(FrontMatterDate::fromString("---\ndate_created: 'July 25, 2021 4:30 PM'\n---\n")?->format('Y-m-d H:i:s')
        === '2021-07-25 16:30:00', 'Flexible front-matter date parsing failed.');
    check(FrontMatterDate::fromString("Body\ndate_created: 2021-07-25\n") === null,
        'A body field was mistaken for front matter.');
    rejects(fn () => FrontMatterDate::fromString("---\ndate_created: definitely-not-a-date\n---\n"),
        'Accepted an invalid front-matter date.');
    $frontMatterFile = $temp . '/frontmatter.md';
    file_put_contents($frontMatterFile, "---\ndate_created: 2021-07-25\n---\nTest\n");
    $applied = FrontMatterDate::applyToDirectory($temp);
    check($applied === ['updated' => 1, 'invalid' => []], 'Front-matter date directory scan failed.');
    check((int) trim(command(['/usr/bin/stat', '-f', '%B', '--', $frontMatterFile], $temp))
        === strtotime('2021-07-25 00:00:00'), 'Front matter was not applied to the macOS creation date.');
    check(Cli::parseDate('2026-11-21 14:30')->format('c') === '2026-11-21T14:30:00-05:00', 'Local date parsing failed.');
    check(Cli::parseDate('2026-11-21T14:30:45Z')->getOffset() === 0, 'Explicit UTC parsing failed.');
    foreach (['tomorrow', '2026-02-30 12:00', '2026-11-21 25:00', '', '2026-11-21'] as $invalid) {
        rejects(fn () => Cli::parseDate($invalid), 'Accepted invalid date: ' . $invalid);
    }
    $file = $temp . '/file with spaces.txt';
    file_put_contents($file, "original\n");
    $timestamp = 1700000000;
    touch($file, $timestamp);
    check(Cli::fileDate('"' . $file . '"')->getTimestamp() === $timestamp, 'File mtime parsing failed.');
    rejects(fn () => Cli::fileDate($temp), 'Accepted a directory as a file.');
    rejects(fn () => Cli::fileDate($temp . '/missing'), 'Accepted a missing file.');

    $git(['init', '-q']);
    $git(['config', 'user.name', 'Test User']);
    $git(['config', 'user.email', 'test@example.com']);
    $git(['config', 'commit.gpgsign', 'false']);
    $git(['config', 'core.hooksPath', $temp . '/no-hooks']);
    $repo = new GitRepository($temp);
    rejects(fn () => $repo->latest(), 'Accepted a repository without commits.');
    $git(['add', '.']);
    $git(['commit', '-qm', "Initial message\n\nKeep this body."]);
    $before = $repo->latest();
    $metadata = $git(['show', '-s', '--format=%an%n%ae%n%B%n%T', 'HEAD']);
    file_put_contents($file, "staged\n");
    file_put_contents($temp . '/new.txt', 'new staged file');
    $git(['add', '.']);
    file_put_contents($file, "unstaged\n");
    $index = $git(['diff', '--cached', '--binary']);
    $working = $git(['diff', '--binary']);
    $status = $git(['status', '--porcelain']);
    $date = Cli::parseDate('2024-04-05T06:07:08+02:00');
    $after = $repo->amendDate($before['hash'], $date);
    check($after !== $before['hash'], 'Commit ID did not change.');
    check($metadata === $git(['show', '-s', '--format=%an%n%ae%n%B%n%T', 'HEAD']), 'Author, message, or tree changed.');
    check($index === $git(['diff', '--cached', '--binary']), 'Staged changes changed.');
    check($working === $git(['diff', '--binary']), 'Unstaged changes changed.');
    check($status === $git(['status', '--porcelain']), 'Working tree status changed.');
    $latest = $repo->latest();
    check($latest['authorDate'] === $date->format('c') && $latest['commitDate'] === $date->format('c'), 'Both timestamps must match.');
    rejects(fn () => $repo->amendDate($before['hash'], $date), 'Accepted a stale HEAD.');

    $output = command([PHP_BINARY, $entry], $launch, "3\n1\n\"$temp\"\n1\n2024-01-02 03:04:05\nn\n0\n");
    check(str_contains($output, 'Cancelled.') && $repo->latest()['hash'] === $after, 'Cancellation changed HEAD.');
    $output = command([PHP_BINARY, $entry], $launch, "9\n3\n1\n$launch/missing\n$launch\n\"$temp\"\n2\n\"file with spaces.txt\"\ny\n0\n");
    check(str_contains($output, 'Please enter 1, 2, 3, 4, 5, or 0.') && str_contains($output, 'Updated commit:'), 'Menu/file workflow failed.');
    check(substr_count($output, 'Cannot use that repository:') === 2, 'Invalid repository paths should allow retry.');
    check(str_contains($output, 'Repository: ' . $repo->directory()), 'Preview omitted the selected repository.');
    check((new DateTimeImmutable($repo->latest()['commitDate']))->getTimestamp() === filemtime($file), 'CLI did not use file mtime.');
    check($index === $git(['diff', '--cached', '--binary']), 'CLI changed the index.');
    mkdir($temp . '/subfolder');
    $output = command([PHP_BINARY, $entry], $launch, "3\n1\n$temp/subfolder\n1\n2024-01-02T03:04:05Z\ny\n0\n");
    check(str_contains($output, 'Updated commit:'), 'Manual date workflow from outside the repository failed.');
    check((new DateTimeImmutable($repo->latest()['authorDate']))->getTimestamp() === strtotime('2024-01-02T03:04:05Z'), 'Manual date was not applied to the selected repository: ' . $repo->latest()['authorDate']);
    check($index === $git(['diff', '--cached', '--binary']), 'Manual CLI workflow changed the index.');
    $output = command([PHP_BINARY, $entry, 'git', 'change-commit-date', '--repo', $temp,
        '--date', '2024-02-03T04:05:06Z', '--yes'], $launch);
    check(str_contains($output, 'Updated commit:')
        && (new DateTimeImmutable($repo->latest()['authorDate']))->getTimestamp() === strtotime('2024-02-03T04:05:06Z'),
        'Direct commit date command failed.');
    check($index === $git(['diff', '--cached', '--binary']), 'Direct commit date command changed the index.');
    $currentHead = $repo->latest()['hash'];
    $output = command([PHP_BINARY, $entry], $launch, "3\n1\n\n0\n");
    check(!str_contains($output, 'Change latest commit date') && $repo->latest()['hash'] === $currentHead, 'Blank repository input did not cancel.');
    $output = command([PHP_BINARY, $entry], $launch, "3\n1\n");
    check(!str_contains($output, 'Change latest commit date'), 'EOF at repository prompt did not cancel.');
    $output = command([PHP_BINARY, $entry], $temp, '');
    check(str_contains($output, "1) Files\n  2) Databases\n  3) Git\n  4) Network\n  5) Servers"), 'Root menu order or EOF handling failed.');
    $output = command([PHP_BINARY, $entry], $temp, "3\n0\n");
    check(str_contains($output, "\nGit commands\n") && !str_contains($output, '\\nGit commands'),
        'Git menu displayed a literal newline escape.');
    $allHelp = command([PHP_BINARY, $entry, 'help'], $launch);
    check(str_contains($allHelp, 'champ git search-history --repo PATH --text TEXT')
        && str_contains($allHelp, 'champ database connect-postgres --profile NAME'),
        'Full command help omitted workflows.');
    $gitHelp = command([PHP_BINARY, $entry, 'help', 'git'], $launch);
    check(str_contains($gitHelp, 'champ git extract-folder') && !str_contains($gitHelp, 'champ database connect-postgres'),
        'Category help included the wrong workflows.');
    $detailHelp = command([PHP_BINARY, $entry, 'help', 'git', 'change-commit-date'], $launch);
    check(str_contains($detailHelp, '--date  New date and time') && str_contains($detailHelp, '--file  File whose modification date'),
        'Workflow help omitted argument descriptions.');
    check(command([PHP_BINARY, $entry, 'git', 'help'], $launch) === $gitHelp,
        'Category help aliases differ.');
    rejects(fn () => command([PHP_BINARY, $entry, 'help', 'git', 'not-a-command'], $launch),
        'Unknown workflow help succeeded.');
    $output = command([PHP_BINARY, $entry], $launch, "?\n1\nb\n3\n?\n2\nb\n1\n?\n2\nb\n\n0\n");
    check(str_contains($output, '  ?) Help')
        && str_contains($output, "1) Read README.md\n  2) Direct command help")
        && str_contains($output, '# Swiss Champ PHP')
        && str_contains($output, 'Git direct commands')
        && str_contains($output, '--date  New date and time'),
        'Help menu README and contextual command views failed.');
    $output = command([PHP_BINARY, $entry], $launch, "1\n1\n$frontMatterFile\ny\n0\n");
    check(str_contains($output, "\nFiles\n") && str_contains($output, 'Applied creation dates: 1'),
        'Front-matter file-date CLI workflow failed.');
    $output = command([PHP_BINARY, $entry, 'files', 'apply-front-matter', '--path', $frontMatterFile, '--yes'], $launch);
    check(str_contains($output, 'Applied creation dates: 1'), 'Direct file-date command failed.');
    $output = command([PHP_BINARY, $entry, 'file-date', 'apply-front-matter', '--path', $frontMatterFile, '--yes'], $launch);
    check(str_contains($output, 'Applied creation dates: 1'), 'Old file-date command alias failed.');
    rejects(fn () => command([PHP_BINARY, $entry, 'file-date', 'apply-front-matter', '--path', $frontMatterFile], $launch),
        'Direct file-date command changed data without --yes.');
    $filesHelp = command([PHP_BINARY, $entry, 'help', 'files'], $launch);
    check(str_contains($filesHelp, 'champ files create --path PATH --yes')
        && str_contains($filesHelp, 'champ files apply-front-matter'), 'Files category help omitted a workflow.');
    check(command([PHP_BINARY, $entry, 'help', 'file-date'], $launch) === $filesHelp,
        'Old file-date help alias failed.');
    $resolvedLaunch = realpath($launch);
    $operationFile = $launch . '/operation.txt';
    check(FileCreation::create($operationFile) === $resolvedLaunch . '/operation.txt' && filesize($operationFile) === 0,
        'File creation operation did not create an empty file.');
    rejects(fn () => FileCreation::create($operationFile), 'File creation replaced an existing file.');
    rejects(fn () => FileCreation::create($launch . '/missing/new.txt'), 'File creation accepted a missing parent folder.');
    $cancelledFile = $launch . '/cancelled.txt';
    $output = command([PHP_BINARY, $entry], $launch, "1\n2\n$cancelledFile\nn\n0\n");
    check(str_contains($output, 'Cancelled.') && !file_exists($cancelledFile),
        'Guided file creation did not cancel.');
    $guidedFile = $launch . '/guided.txt';
    $output = command([PHP_BINARY, $entry], $launch, "1\n2\n$guidedFile\ny\n0\n");
    check(str_contains($output, 'Created file: ' . $resolvedLaunch . '/guided.txt') && is_file($guidedFile),
        'Guided file creation failed.');
    $directFile = $launch . '/direct.txt';
    rejects(fn () => command([PHP_BINARY, $entry, 'files', 'create', '--path', $directFile], $launch),
        'Direct file creation succeeded without --yes.');
    check(!file_exists($directFile), 'Direct file creation changed data without --yes.');
    $output = command([PHP_BINARY, $entry, 'files', 'create', '--path', $directFile, '--yes'], $launch);
    check(str_contains($output, 'Created file: ' . $resolvedLaunch . '/direct.txt') && is_file($directFile) && filesize($directFile) === 0,
        'Direct file creation failed.');
    rejects(fn () => command([PHP_BINARY, $entry, 'files', 'create', '--path', $directFile, '--yes'], $launch),
        'Direct file creation replaced an existing file.');

    $weblocSource = $launch . '/weblocs';
    mkdir($weblocSource . '/nested', 0777, true);
    file_put_contents($weblocSource . '/first.webloc', '<?xml version="1.0"?><plist><dict><key>URL</key><string>https://example.com/first</string></dict></plist>');
    file_put_contents($weblocSource . '/nested/second.WEBLOC', '<?xml version="1.0"?><plist><dict><key>URL</key><string>https://example.com/second,comma</string></dict></plist>');
    file_put_contents($weblocSource . '/broken.webloc', 'not xml');
    $weblocCsv = $launch . '/exports/weblocs.csv';
    mkdir($launch . '/exports');
    rejects(fn () => command([PHP_BINARY, $entry, 'files', 'webloc-to-csv', '--source', $weblocSource,
        '--destination', $weblocCsv], $launch), 'Webloc export succeeded without --yes.');
    check(!file_exists($weblocCsv), 'Webloc export changed data without --yes.');
    $output = command([PHP_BINARY, $entry, 'files', 'webloc-to-csv', '--source', $weblocSource,
        '--destination', $weblocCsv, '--yes'], $launch);
    check(str_contains($output, 'Total .webloc files found: 3')
        && str_contains($output, 'Successfully processed: 2')
        && str_contains($output, 'Errors: 1')
        && is_file($weblocCsv), 'Direct Webloc export failed.');
    $csv = file_get_contents($weblocCsv);
    check($csv !== false && str_contains($csv, 'Filename,URL,"Creation Date","Relative Path"')
        && str_contains($csv, 'first.webloc,https://example.com/first')
        && str_contains($csv, 'second.WEBLOC,"https://example.com/second,comma"')
        && str_contains($csv, 'broken.webloc,"[ERROR: Could not extract URL]"'), 'Webloc CSV contents were incorrect.');
    rejects(fn () => command([PHP_BINARY, $entry, 'files', 'webloc-to-csv', '--source', $weblocSource,
        '--destination', $weblocCsv, '--yes'], $launch), 'Webloc export replaced an existing CSV.');
    $guidedWeblocCsv = $launch . '/guided-weblocs.csv';
    $output = command([PHP_BINARY, $entry], $launch, "1\n3\n$weblocSource\n$guidedWeblocCsv\ny\n0\n");
    check(str_contains($output, 'Output saved to: ' . realpath($launch) . '/guided-weblocs.csv')
        && is_file($guidedWeblocCsv), 'Guided Webloc export failed.');
    rejects(fn () => command([PHP_BINARY, $entry, 'git', 'change-commit-date', '--repo', $temp,
        '--date', '2024-01-02 03:04', '--yes', '--unexpected'], $launch), 'Accepted an unknown direct option.');

    file_put_contents($temp . '/sensitive.txt', "token=needle needle\n");
    $git(['add', 'sensitive.txt']);
    $git(['commit', '-qm', 'Add sensitive test file']);
    unlink($temp . '/sensitive.txt');
    $git(['add', '-u']);
    $git(['commit', '-qm', 'Remove sensitive test file']);
    $search = \SwissChamp\HistorySearch::search($repo, 'needle');
    check($search['total'] === 2 && $search['files'] === ['sensitive.txt' => 2],
        'History search did not count matches in a deleted file.');
    check(\SwissChamp\HistorySearch::search($repo, 'not-present')['total'] === 0,
        'History search reported a false positive.');
    $output = command([PHP_BINARY, $entry], $launch, "3\n4\n$temp\nneedle\n0\n");
    check(str_contains($output, 'Total instances: 2') && str_contains($output, '  sensitive.txt (2)'),
        'CLI history search workflow failed.');
    $output = command([PHP_BINARY, $entry, 'git', 'search-history', '--repo', $temp, '--text', 'needle'], $launch);
    check(str_contains($output, 'Total instances: 2'), 'Direct history search command failed.');

    file_put_contents($temp . '/message.txt', "keep needle in this file\n");
    $git(['add', 'message.txt']);
    $git(['commit', '-qm', 'Commit message contains needle']);
    file_put_contents($temp . '/message.txt', "uncommitted change\n");
    $output = command([PHP_BINARY, $entry], $launch, "3\n5\n$temp\nneedle\n0\n");
    check(str_contains($output, "\033[31mWarning: this repository has uncommitted changes")
        && !str_contains($output, 'Updated HEAD:'), 'Dirty repository warning was not shown immediately.');
    $git(['reset', '--hard', '-q', 'HEAD']);
    $output = command([PHP_BINARY, $entry], $launch, "3\n5\n$temp\nneedle\ny\n0\n");
    check(str_contains($output, 'Updated HEAD:') && !str_contains($git(['log', '--all', '--format=%B']), 'needle'),
        'CLI history removal workflow did not rewrite commit messages.');
    check(\SwissChamp\HistorySearch::search($repo, 'needle')['total'] === 0,
        'History removal left text in reachable file history.');

    // An empty latest commit must remain empty, even with staged work present.
    $git(['commit', '--allow-empty', '--only', '-qm', 'Empty commit']);
    $repo->amendDate($repo->latest()['hash'], $date);
    check(trim($git(['diff', 'HEAD^', 'HEAD'])) === '', 'Empty commit gained file changes.');
    echo "All tests passed: parsing, file dates, amend integrity, staged/unstaged preservation, stale HEAD, repository selection from outside the repo, invalid-path retries, subfolders, menus, cancellation, EOF, and empty commits.\n";
    testFolderExtraction($launch, $entry);
    testRepositoryMerge($launch, $entry);
    testDatabaseConnection($temp, $entry);
    testNetwork($launch, $entry);
    testServerConnection($launch, $entry);
} finally {
    removeDirectory($temp);
    removeDirectory($launch);
}
