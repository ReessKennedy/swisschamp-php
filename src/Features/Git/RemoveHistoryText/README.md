# 05 — Remove text from repository history

Rewrite a local repository so a literal piece of text is removed from every reachable historical file and commit message. This is intended for removing accidentally committed secrets or other sensitive values after using command 4 to identify them.

## Requirements and warning

Requires PHP 8.1+, Git, and [git-filter-repo](https://github.com/newren/git-filter-repo). Install it with `brew install git-filter-repo` or `pipx install git-filter-repo`.

This command rewrites the selected repository **in place**. It changes commit IDs, updates all local branches and tags, removes the configured `origin`, and cannot restore the original from that repository. Make a separate backup first. If the repository was pushed, coordinate with collaborators and force-push the rewritten refs only after reviewing them.

The repository must have a full history and a clean working tree. Shallow clones and uncommitted changes are rejected.

## Walkthrough

1. Run `php /path/to/git-helper-cli-php/git-helper.php`.
2. Select **5) Remove text from repository history**.
3. Enter the local repository folder path.
4. Enter the exact literal text to remove. Matching is case-sensitive.
5. Review the warning and type `y` to rewrite the repository; any other response cancels.

The text is removed from historical file contents and commit messages. The command does not search binary encodings, generated copies outside Git, remote hosting caches, forks, or other clones. Rotate a secret separately; rewriting Git history does not make an exposed credential safe.

Afterward, run command 4 again and inspect every branch and tag. Coordinate the rewritten push with collaborators, using `--force-with-lease` where appropriate.
