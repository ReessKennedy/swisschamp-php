# Git Helper

A PHP command line utility with category menus for Git and other file utilities. Run it from anywhere; each tool asks which local repository to use when needed.

```sh
php /path/to/git-helper-cli-php/git-helper.php
```

## Utilities

| Category | Tool | Guide |
| --- | --- | --- |
| File dates | Apply `date_created` front-matter dates | — |
| Git | Change the latest commit's date | [Change commit date](src/Features/Git/ChangeCommitDate/README.md) |
| Git | Extract a folder into a new repository with its history | [Extract folder](src/Features/Git/ExtractFolder/README.md) |
| Git | Merge a repository or selected content into another repository | [Merge repository or content](src/Features/Git/MergeRepository/README.md) |
| Git | Search repository history for text | [Search history](src/Features/Git/SearchHistory/README.md) |
| Git | Remove text from repository history | [Remove history text](src/Features/Git/RemoveHistoryText/README.md) |

Each tool previews its operation before making changes. Confirmation defaults to cancel.

## Requirements

- PHP 8.1+ CLI and Git, available on your `PATH`.
- Tools 2, 3, and 5 also require [git-filter-repo](https://github.com/newren/git-filter-repo). Install it with `brew install git-filter-repo` on macOS or `pipx install git-filter-repo` with pipx. Check availability with `git filter-repo --version`.

No Composer packages are required. Tool 1 and tool 4 work without git-filter-repo. Tools 2, 3, and 5 report a missing dependency with installation instructions.

## Development

- `git-helper.php`: entry point.
- `src/Application/`: top-level application and menu flow.
- `src/Shared/`: reusable Git command execution and repository operations.
- `src/Features/FileDate/`: file-date category and front-matter date workflow.
- `src/Features/Git/`: Git category, workflows, and feature-local documentation.
- `docs/README.md`: documentation index; detailed workflow guides live beside their feature code.

To add a utility, add a category under `src/Features/`, keep its workflow-specific code and README together, register the category in the application menu, and add it to the documentation index.

Run the tests with all requirements installed:

```sh
php tests/run.php
```

The tests use temporary repositories. They cover date changes, staged/unstaged preservation, interactive repository selection, and actual history extraction with renames, deleted files, mixed commits, and source integrity. They do not amend or extract this project's repository.

The file-date command scans a file or folder for YAML front matter containing `date_created` and applies recognized values as macOS creation dates. It requires the `SetFile` command from the Xcode Command Line Tools.
