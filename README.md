# Git Helper

A PHP command line utility with a numbered menu for common Git tasks. Run it from anywhere; each tool asks which local repository to use.

```sh
php /path/to/git-helper-cli/git-helper.php
```

## Tools

| Menu | Tool | Guide |
| --- | --- | --- |
| 1 | Change the latest commit's date | [01 — Change commit date](docs/commands/01-change-commit-date.md) |
| 2 | Extract a folder into a new repository with its history | [02 — Extract folder](docs/commands/02-extract-folder.md) |
| 3 | Merge a repository or selected content into another repository | [03 — Merge repository or content](docs/commands/03-merge-repository.md) |
| 4 | Search repository history for text | [04 — Search history](docs/commands/04-search-history.md) |
| 5 | Remove text from repository history | [05 — Remove history text](docs/commands/05-remove-history-text.md) |
| 0 | Exit | |

Each tool previews its operation before making changes. Confirmation defaults to cancel.

## Requirements

- PHP 8.1+ CLI and Git, available on your `PATH`.
- Tools 2, 3, and 5 also require [git-filter-repo](https://github.com/newren/git-filter-repo). Install it with `brew install git-filter-repo` on macOS or `pipx install git-filter-repo` with pipx. Check availability with `git filter-repo --version`.

No Composer packages are required. Tool 1 and tool 4 work without git-filter-repo. Tools 2, 3, and 5 report a missing dependency with installation instructions.

## Development

- `git-helper.php`: entry point.
- `src/Cli.php`: menu, repository selection, prompts, and previews.
- `src/GitRepository.php`: Git operations for a selected local repository.
- `src/FolderExtraction.php`: validates an extraction, creates a separate clone, and filters its history.
- `src/RepositoryMerge.php`: rewrites an incoming repository or selected content and merges it into a destination repository.
- `src/HistorySearch.php`: searches reachable historical blobs and reports matching files and instance counts.
- `src/HistoryRemoval.php`: removes literal text from historical blobs and commit messages with git-filter-repo.
- `src/Command.php`: executes argument arrays without shell interpolation and captures output without pipe-buffer deadlocks.
- `docs/commands/`: numbered Markdown guides for each tool; see the [documentation index](docs/README.md).

To add a tool, add a numbered menu action, keep its operation in a separate class as needed, and add its numbered guide to `docs/commands/` and the documentation indexes.

Run the tests with all requirements installed:

```sh
php tests/run.php
```

The tests use temporary repositories. They cover date changes, staged/unstaged preservation, interactive repository selection, and actual history extraction with renames, deleted files, mixed commits, and source integrity. They do not amend or extract this project's repository.
