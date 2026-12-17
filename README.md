# Swiss Champ PHP

A growing PHP command line toolkit with guided menus. Git and file date utilities are the first categories. Run it from anywhere; each tool asks for the paths it needs.

```sh
php /path/to/swiss-champ-php/champ.php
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

No Composer packages or build step are required. Changes to PHP source are available on the next run. The legacy `git-helper.php` launcher also works. Git tools 1 and 4 work without git-filter-repo; tools 2, 3, and 5 report a missing dependency with installation instructions.

## Local settings and credentials

No current tool loads credentials. For future integrations, keep local settings in the ignored `config.local.php` and secrets in the ignored `.secrets/` directory. Create it with `mkdir -m 700 .secrets`, and keep credential files owner readable (`chmod 600`). Do not put passwords or tokens in source files, committed examples, or command arguments. Each future feature should use one shared credential loader rather than reading private files independently. This layout mirrors the Go project's division between feature code and shared services, making a later port straightforward.

## Development

- `champ.php`: entry point; `git-helper.php` is a compatibility launcher.
- `src/Application/`: top-level menu, common wizard inputs, and explicit class map in `bootstrap.php`.
- `src/Shared/`: reusable command execution, file dates, and repository operations.
- `src/Features/FileDate/`: file-date wizard and front-matter date workflow.
- `src/Features/Git/`: Git wizard, operations, and feature-local documentation.
- `docs/README.md`: documentation index; detailed workflow guides live beside their feature code.

To add a utility, put its workflow under `src/Features/<Area>/`, reuse code from `src/Shared/` when it has a real second use, add its class to `bootstrap.php`, register it in the menu, and update this README. Keep terminal prompts in the wizard; operations should remain callable without terminal input.

Run the tests with all requirements installed:

```sh
php tests/run.php
```

The tests use temporary repositories. They cover date changes, staged/unstaged preservation, interactive repository selection, and actual history extraction with renames, deleted files, mixed commits, and source integrity. They do not amend or extract this project's repository.

The file-date command scans a file or folder for YAML front matter containing `date_created` and applies recognized values as macOS creation dates. It requires the `SetFile` command from the Xcode Command Line Tools.
