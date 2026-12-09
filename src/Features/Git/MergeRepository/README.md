# 03 — Merge a repository or selected content into another repository

Import one related repository, file, or folder into a destination repository while preserving its committed history. The source history is rewritten in a temporary clone so its commits naturally live at the chosen destination path, then merged into the destination.

## Requirements

Requires PHP 8.1+, Git, and [git-filter-repo](https://github.com/newren/git-filter-repo) on your `PATH`. Install the extra dependency with `brew install git-filter-repo` or `pipx install git-filter-repo`.

## Walkthrough

1. Run `php /path/to/git-helper-cli-php/git-helper.php`.
2. Select **3) Merge a repository or selected content into another repository**.
3. Enter the destination repository path. It must have a local branch and a clean working tree; the helper warns in red and stops immediately if it has uncommitted changes.
4. Choose whether to import the entire repository or one file/folder.
5. Enter the incoming repository path, or the absolute path to the source file/folder. For selected content, the helper discovers its containing repository automatically.
6. Select the local branch to import.
7. For an entire repository, enter a relative destination subfolder such as `packages/shared`. For selected content, enter its source path and exact destination path, such as `README.md` and `docs/shared-readme.md`.
8. Review the preview and type `y` to merge.

For example, an incoming repository containing `README.md` and `src/` imported under `packages/shared` becomes:

```text
destination/
  packages/
    shared/
      README.md
      src/
```

Repeat the command for each related repository, choosing a distinct prefix for each one.

Selected content can be imported without bringing along the rest of the source repository. For example, `README.md` can be imported as `docs/shared-readme.md` while retaining the commits that changed that file.

## What changes

The source repository is never modified. A temporary clone is rewritten with `git filter-repo`; whole-repository imports use `--to-subdirectory-filter`, while selected imports use path filtering and path renaming. This changes source commit IDs because the file paths change. Authors, dates, messages, and retained committed file changes are preserved. The rewritten history is merged into the destination with a two-parent merge commit, and the temporary import remote is removed afterward.

The destination repository is changed only after confirmation. It must remain clean and on the same branch throughout the preview and merge. If the merge encounters file conflicts, the helper aborts the merge when possible and reports the error; inspect the destination before retrying.

## Choosing a destination path

Use a unique prefix for each incoming repository, such as `apps/web`, `packages/shared`, or `services/billing`. This prevents a source `README.md` from colliding with a destination-root `README.md`. For selected files and folders, choose an exact destination path such as `docs/shared-readme.md`. Paths must be relative and cannot contain `..`, `.git`, colons, or backslashes.

## Limitations

- One source branch is imported per invocation. Repeat the workflow for additional repositories or branches.
- One selected file or folder is imported per invocation. Repeat the workflow for additional paths.
- Source tags and other branches are not imported automatically.
- Existing files at the selected prefix can produce merge conflicts.
- Historical renames of a selected file or folder are not detected automatically; import the earlier path separately if that history is needed.
- References to old source commit IDs, signed commits, and external pull-request links do not automatically transfer because rewritten commits have new IDs.
- The source repository's remotes, working changes, and uncommitted files are not imported.
