# 03 — Merge a repository into another repository

Import one related repository into a destination repository while preserving its committed history under a new subfolder. The source history is rewritten in a temporary clone so its commits naturally live below the chosen prefix, then merged into the destination.

## Requirements

Requires PHP 8.1+, Git, and [git-filter-repo](https://github.com/newren/git-filter-repo) on your `PATH`. Install the extra dependency with `brew install git-filter-repo` or `pipx install git-filter-repo`.

## Walkthrough

1. Run `php /path/to/git-helper-cli/git-helper.php`.
2. Select **3) Merge a repository into another repository**.
3. Enter the destination repository path. It must have a local branch and a clean working tree.
4. Enter the incoming repository path.
5. Select the local branch to import.
6. Enter a relative destination subfolder such as `packages/shared`.
7. Review the preview and type `y` to merge.

For example, an incoming repository containing `README.md` and `src/` imported under `packages/shared` becomes:

```text
destination/
  packages/
    shared/
      README.md
      src/
```

Repeat the command for each related repository, choosing a distinct prefix for each one.

## What changes

The source repository is never modified. A temporary clone is rewritten with `git filter-repo --to-subdirectory-filter`, which changes source commit IDs because the file paths change. Authors, dates, messages, and committed file changes are retained. The rewritten history is merged into the destination with a two-parent merge commit, and the temporary import remote is removed afterward.

The destination repository is changed only after confirmation. It must remain clean and on the same branch throughout the preview and merge. If the merge encounters file conflicts, the helper aborts the merge when possible and reports the error; inspect the destination before retrying.

## Choosing a prefix

Use a unique prefix for each incoming repository, such as `apps/web`, `packages/shared`, or `services/billing`. This prevents a source `README.md` from colliding with a destination-root `README.md`. The prefix must be relative and cannot contain `..`, `.git`, colons, or backslashes.

## Limitations

- One source branch is imported per invocation. Repeat the workflow for additional repositories or branches.
- Source tags and other branches are not imported automatically.
- Existing files at the selected prefix can produce merge conflicts.
- References to old source commit IDs, signed commits, and external pull-request links do not automatically transfer because rewritten commits have new IDs.
- The source repository's remotes, working changes, and uncommitted files are not imported.
