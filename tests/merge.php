<?php
declare(strict_types=1);

use SwissChamp\GitRepository;
use SwissChamp\RepositoryMerge;

function testRepositoryMerge(string $root, string $entry): void
{
    $destinationPath = $root . '/combined repository';
    $sourcePath = $root . '/incoming repository';
    mkdir($destinationPath);
    mkdir($sourcePath);
    command(['git', 'init', '-q', '-b', 'main'], $destinationPath);
    command(['git', 'init', '-q', '-b', 'main'], $sourcePath);
    $destination = new GitRepository($destinationPath);
    $source = new GitRepository($sourcePath);
    foreach ([$destination, $source] as $repository) {
        $repository->git(['config', 'user.name', 'Merge Tester']);
        $repository->git(['config', 'user.email', 'merge@example.com']);
        $repository->git(['config', 'commit.gpgsign', 'false']);
    }
    file_put_contents($destinationPath . '/destination.txt', 'destination');
    $destination->git(['add', '.']);
    $destination->git(['commit', '-qm', 'Destination foundation']);
    file_put_contents($sourcePath . '/README.md', "Incoming project\n");
    $source->git(['add', '.']);
    $source->git(['commit', '-qm', 'Incoming foundation']);
    $sourceFirst = $source->latest()['hash'];
    file_put_contents($sourcePath . '/README.md', "Incoming project\nUpdated\n");
    file_put_contents($sourcePath . '/src.php', "<?php\n");
    $source->git(['add', '.']);
    $source->git(['commit', '-qm', 'Incoming update']);
    $sourceHead = $source->latest()['hash'];

    $merge = new RepositoryMerge($destination, $source, 'main', 'packages/incoming');
    $result = $merge->run();
    check($result['sourceCommits'] === 2, 'Unexpected rewritten source commit count.');
    check($source->latest()['hash'] === $sourceHead, 'The source repository was modified.');
    check(file_get_contents($destinationPath . '/packages/incoming/README.md') === "Incoming project\nUpdated\n",
        'Incoming files were not placed under the requested prefix.');
    check(is_file($destinationPath . '/packages/incoming/src.php'), 'Incoming files are incomplete.');
    check(substr_count(trim($destination->git(['show', '-s', '--format=%P', 'HEAD'])), ' ') === 1,
        'The import did not create a two-parent merge commit.');
    check(str_contains($destination->git(['log', '--format=%s', '--', 'packages/incoming']), 'Incoming foundation'),
        'Rewritten source history is not visible under the imported prefix.');
    check(trim($destination->git(['remote'])) === '', 'The temporary import remote was not removed.');
    check(trim($source->git(['cat-file', '-t', $sourceFirst])) === 'commit', 'The source history became unreadable.');

    file_put_contents($destinationPath . '/uncommitted.txt', 'do not overwrite');
    rejects(fn () => new RepositoryMerge($destination, $source, 'main', 'other'),
        'Accepted a destination repository with uncommitted changes.');
    unlink($destinationPath . '/uncommitted.txt');

    $cliDestinationPath = $root . '/cli combined';
    $output = command([PHP_BINARY, $entry], $root,
        "3\n3\n\"$destinationPath\"\n1\n\"$sourcePath\"\n1\nlibs/incoming\ny\n0\n");
    check(str_contains($output, 'Merged repository.') && is_file($destinationPath . '/libs/incoming/README.md'),
        'CLI repository merge failed: ' . $output);
    check(!file_exists($cliDestinationPath), 'CLI merge created an unexpected destination.');

    $output = command([PHP_BINARY, $entry], $root,
        "3\n3\n\"$destinationPath\"\n2\n\"$sourcePath/README.md\"\n1\ndocs/incoming.md\ny\n0\n");
    check(str_contains($output, 'Merged repository.')
        && file_get_contents($destinationPath . '/docs/incoming.md') === "Incoming project\nUpdated\n",
        'CLI selected-path merge failed: ' . $output);
    echo "Repository merge tests passed: rewritten history, prefix import, selected file import, source preservation, merge commit, cleanup, dirty destination rejection, and CLI.\n";
}
