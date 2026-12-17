<?php
declare(strict_types=1);

use SwissChamp\Command;
use SwissChamp\FolderExtraction;
use SwissChamp\GitRepository;

function testFolderExtraction(string $root, string $entry): void
{
    FolderExtraction::requireDependency();
    $source = $root . '/mono repository';
    mkdir($source);
    command(['git', 'init', '-q', '-b', 'main'], $source);
    $repo = new GitRepository($source);
    $repo->git(['config', 'user.name', 'Original Author']);
    $repo->git(['config', 'user.email', 'original@example.com']);
    $repo->git(['config', 'commit.gpgsign', 'false']);
    $repo->git(['config', 'core.hooksPath', $root . '/no-hooks']);
    $commit = static function (string $subject, string $year) use ($repo): void {
        $repo->git(['add', '.']);
        $repo->git(['commit', '-qm', $subject], [
            'GIT_AUTHOR_DATE' => $year . '-01-02T03:04:05-05:00',
            'GIT_COMMITTER_DATE' => $year . '-01-03T04:05:06-05:00',
        ]);
    };
    file_put_contents($source . '/unrelated.txt', 'unrelated');
    $commit('Unrelated beginning', '2020');
    mkdir($source . '/legacy tool');
    file_put_contents($source . '/legacy tool/a.php', 'first');
    $commit('First tool', '2021');
    $firstMetadata = $repo->git(['show', '-s', '--format=%an%n%ae%n%aI%n%cI%n%B', 'HEAD']);
    file_put_contents($source . '/legacy tool/a.php', 'second');
    file_put_contents($source . '/unrelated.txt', 'mixed unrelated change');
    $commit('Mixed changes', '2022');
    mkdir($source . '/apps');
    $repo->git(['mv', 'legacy tool', 'apps/tool']);
    $commit('Moved tool', '2023');
    file_put_contents($source . '/apps/tool/deleted.txt', 'historical');
    $commit('Added temporary file', '2024');
    unlink($source . '/apps/tool/deleted.txt');
    $commit('Removed temporary file', '2024');
    file_put_contents($source . '/apps/tool/a.php', 'latest committed content');
    $commit('Updated tool', '2025');
    $repo->git(['tag', 'monorepo-release']);
    $repo->git(['checkout', '-qb', 'other']);
    file_put_contents($source . '/apps/tool/side.txt', 'other branch only');
    $commit('Other branch work', '2026');
    $repo->git(['checkout', '-q', 'main']);
    file_put_contents($source . '/unrelated.txt', 'staged work');
    $repo->git(['add', 'unrelated.txt']);
    file_put_contents($source . '/apps/tool/a.php', 'uncommitted work');
    $refs = $repo->git(['show-ref']);
    $index = $repo->git(['diff', '--cached', '--binary']);
    $working = $repo->git(['diff', '--binary']);

    $destination = $root . '/extracted tool';
    $plan = new FolderExtraction($repo, 'main', 'apps/tool', ['legacy tool'], $destination);
    check(!file_exists($destination), 'Preparing a preview created a folder.');
    $count = $plan->run();
    $copy = new GitRepository($destination);
    check($count === 5, 'Unexpected number of retained commits: ' . $count);
    $subjects = trim($copy->git(['log', '--reverse', '--format=%s']));
    check($subjects === "First tool\nMixed changes\nAdded temporary file\nRemoved temporary file\nUpdated tool", 'Relevant history was not retained: ' . $subjects);
    $first = trim($copy->git(['rev-list', '--max-parents=0', 'HEAD']));
    check($copy->git(['show', '-s', '--format=%an%n%ae%n%aI%n%cI%n%B', $first]) === $firstMetadata,
        'Original authors, dates, or messages changed.');
    check(file_get_contents($destination . '/a.php') === 'latest committed content', 'Incorrect extracted file contents.');
    check(trim($copy->git(['ls-tree', '-r', '--name-only', 'HEAD'])) === 'a.php', 'Unrelated paths or other branches leaked into extraction.');
    check(str_contains($copy->git(['log', '--all', '--format=%s', '--', 'deleted.txt']), 'Added temporary file'), 'Deleted-file history was lost.');
    check(trim($copy->git(['remote'])) === '', 'The new repository still has a remote.');
    check(trim($copy->git(['tag'])) === '', 'Tags leaked into the extraction.');
    check(trim($copy->git(['for-each-ref', '--format=%(refname:short)', 'refs/heads/'])) === 'main', 'Other branch tips leaked into extraction.');
    check($copy->latest()['hash'] !== $repo->latest()['hash'], 'History was not rewritten.');
    check($repo->git(['show-ref']) === $refs && $repo->git(['diff', '--cached', '--binary']) === $index
        && $repo->git(['diff', '--binary']) === $working, 'Extraction modified the source.');

    $output = command([PHP_BINARY, $entry], $root, "1\n2\n\"$source/apps/tool\"\n");
    check(str_contains($output, "\033[31mWarning: this repository has uncommitted changes")
        && !str_contains($output, 'Choose a local branch.'), 'Dirty extraction did not stop immediately.');
    $repo->git(['stash', 'push', '--include-untracked', '-qm', 'dirty test changes']);

    $simpleDestination = $root . '/current-path-only';
    (new FolderExtraction($repo, 'main', 'apps/tool', [], $simpleDestination))->run();
    $simple = new GitRepository($simpleDestination);
    check(!str_contains($simple->git(['log', '--format=%s']), 'First tool'), 'An unselected previous folder was included.');
    check(file_get_contents($simpleDestination . '/a.php') === 'latest committed content', 'Single-folder extraction failed.');

    rejects(fn () => new FolderExtraction($repo, 'main', 'apps/tool', [], $destination), 'Accepted an existing destination.');
    rejects(fn () => new FolderExtraction($repo, 'main', 'apps/tool', [], $source . '/nested'), 'Accepted a destination inside the source.');
    rejects(fn () => new FolderExtraction($repo, 'main', '../', [], $root . '/bad'), 'Accepted a traversal path.');
    rejects(fn () => new FolderExtraction($repo, 'main', '/apps/tool', [], $root . '/bad'), 'Accepted an absolute folder path.');
    rejects(fn () => new FolderExtraction($repo, 'main', 'missing', [], $root . '/bad'), 'Accepted a missing folder.');
    rejects(fn () => new FolderExtraction($repo, 'missing', 'apps/tool', [], $root . '/bad'), 'Accepted a missing branch.');
    rejects(fn () => new FolderExtraction($repo, 'main', 'apps/tool', ['missing'], $root . '/bad'), 'Accepted a missing historical path.');
    rejects(fn () => new FolderExtraction($repo, 'main', 'apps/tool', ['apps'], $root . '/bad'), 'Accepted overlapping paths.');

    $cancelled = $root . '/cancelled';
    $output = command([PHP_BINARY, $entry], $root, "1\n2\n\"$source/apps/tool\"\n1\n$cancelled\nn\n0\n");
    check(str_contains($output, 'Cancelled.') && !file_exists($cancelled), 'Cancelled extraction created a repository.');
    $cliDestination = $root . '/cli extraction';
    $output = command([PHP_BINARY, $entry], $root, "1\n2\n\"$source/apps/tool\"\n99\n1\n\"$cliDestination\"\ny\n0\n");
    check(str_contains($output, 'Please choose a listed branch number.') && str_contains($output, 'Retained commits: 3'), 'CLI extraction failed: ' . $output);
    $followed = new GitRepository($cliDestination);
    check(trim($followed->git(['log', '--reverse', '--format=%s'])) === "First tool\nMixed changes\nUpdated tool", 'Moved file history was not recovered.');
    check(is_file($cliDestination . '/a.php'), 'CLI did not create the extracted repository.');

    // A second move and reuse of the original name must not contaminate ancestry.
    $repo->git(['mv', 'apps/tool/a.php', 'apps/tool/renamed ⭐.php']);
    $commit('Renamed again', '2026');
    mkdir($source . '/legacy tool');
    file_put_contents($source . '/legacy tool/a.php', 'unrelated replacement');
    $commit('Reused old filename', '2026');
    $trackedDestination = $root . '/followed twice';
    (new FolderExtraction($repo, 'main', 'apps/tool', [], $trackedDestination, true))->run();
    $tracked = new GitRepository($trackedDestination);
    check(trim($tracked->git(['log', '--reverse', '--format=%s'])) === "First tool\nMixed changes\nUpdated tool", 'Rename or reused filename polluted history.');
    check($tracked->git(['ls-tree', '-r', '-z', 'HEAD']) === $repo->git(['ls-tree', '-r', '-z', 'HEAD:apps/tool']), 'Exported tip differs.');
    $repo->git(['mv', 'apps/tool/renamed ⭐.php', 'apps/tool/a.php']);
    $commit('Restore fixture filename', '2026');

    $stale = new FolderExtraction($repo, 'main', 'apps/tool', [], $root . '/stale');
    $repo->git(['commit', '--allow-empty', '--only', '-qm', 'Concurrent commit']);
    rejects(fn () => $stale->run(), 'Accepted source branch movement after preview.');
    check(!file_exists($root . '/stale'), 'A stale preview created a destination.');

    $shallow = $root . '/shallow';
    Command::run(['git', 'clone', '--quiet', '--depth=1', '--no-local', '--branch', 'main', '--', $source, $shallow]);
    rejects(fn () => new FolderExtraction(new GitRepository($shallow), 'main', 'apps/tool', [], $root . '/bad'), 'Accepted incomplete shallow history.');

    // Competing file changes must fail in the copy rather than touching the source.
    file_put_contents($source . '/legacy tool/a.php', 'conflicting old location');
    $commit('Conflicting folder contents', '2026');
    $conflictHead = $repo->latest()['hash'];
    $conflictDestination = $root . '/collision';
    try {
        (new FolderExtraction($repo, 'main', 'apps/tool', ['legacy tool'], $conflictDestination))->run();
        check(is_file($conflictDestination . '/a.php'), 'Collision filtering did not produce the selected file.');
    } catch (RuntimeException $error) {
        check(str_contains($error->getMessage(), 'colliding pathnames')
            && str_contains($error->getMessage(), $conflictDestination), 'Collision error did not explain the failed destination.');
    }
    check($repo->latest()['hash'] === $conflictHead && is_dir($conflictDestination), 'A failed extraction changed the source or removed its diagnostic copy.');
    echo "Extraction tests passed: historical folder rename, deleted files, metadata, mixed commits, branch/tag isolation, source preservation, CLI, cancellation, invalid inputs, stale previews, shallow clones, and failure recovery.\n";
}
