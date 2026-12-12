# 02 — Extract a folder into a new repository

Create an independent local Git repository from a folder in a larger repository, preserving its relevant committed history. Repeat the workflow for each folder you want to split out. The source monorepo is left intact.

## Requirements

Requires PHP 8.1+, Git, and [git-filter-repo](https://github.com/newren/git-filter-repo) on your `PATH`. The helper is written in PHP; git-filter-repo is the external history-filtering engine.

Install the extra dependency using one of these options:

```sh
# macOS with Homebrew
brew install git-filter-repo

# Or, with pipx installed
pipx install git-filter-repo
```

Check that Git can find it:

```sh
git filter-repo --version
```

The source must be a local repository with full history, at least one local branch, and no uncommitted changes. The helper warns immediately and stops before the branch prompt when the source is dirty. Shallow clones are rejected. To complete a shallow clone, fetch the missing history first, for example with `git -C /path/to/monorepo fetch --unshallow` when its remote has the full history.

## Walkthrough

1. Run `php /path/to/git-helper-cli-php/git-helper.php` from any directory.
2. Select **1) Git commands**, then **2) Extract a folder into a new repository**.
3. Enter the absolute path to the source folder inside the existing repository, such as `/path/to/monorepo/apps/invoice-tool`.
4. Select a local branch by number.
5. Enter a new destination folder path outside the source repository. Its parent directory must already exist, and the destination itself must not exist, even as an empty directory.
6. Review the source repository, branch, extracted folder, and destination. Type `y` to create the new repository; any other response cancels.

Only committed history reachable from the selected local branch is included; other branches and tags are excluded. The source folder path and destination path support spaces, surrounding quotes, and `~/`. The source folder must be inside a Git repository; its containing repository is detected automatically.

Blank input at the source folder, branch, or destination prompt cancels. Invalid extraction settings report an error and return to the main menu.

## Example

Suppose the source has:

```text
monorepo/
  apps/
    invoice-tool/
      README.md
      src/
  other-project/
```

Choose `apps/invoice-tool`, then `/Users/you/projects/invoice-tool` as the new destination. The result is:

```text
invoice-tool/
  .git/
  README.md
  src/
```

The interactive command follows the files currently committed in the selected folder through their earlier locations, even when you only just gathered them together.

## How history is preserved

The helper makes a fresh clone of the selected branch. It traces each selected file backwards across parent commits using Git rename detection, builds historical snapshots using the files' current relative names, and passes the resulting changes to git-filter-repo. It does not bypass the fresh-clone check. Before reporting success, it verifies the exported tip against the selected source folder, including object IDs and file modes.

Original authors, dates, and messages are retained for surviving commits. Mixed commits retain only changes to selected files. Empty commits and redundant merges can be pruned; a pure move may disappear because filenames are normalized. Files deleted before the selected branch tip are not selected by this mode.

If the first relevant file was committed three years ago, the extracted history can begin with that original commit. Git preserves ancestry rather than rebuilding a timeline from filesystem dates; original timestamps are not sorted or reassigned. Commit IDs change because the trees and ancestry change, and cryptographic commit signatures cannot be retained.

## Front-matter creation dates

After extraction, the helper scans ordinary files for YAML-style front matter containing `date_created`. When present, that value becomes the file's macOS creation date. The common `YYYY-MM-DD` form is supported, along with other values PHP can interpret as dates, including timestamps with times and time zones.

```yaml
---
date_created: 2021-07-25
---
```

Files without the field are unchanged. Invalid values are skipped and listed in the command output. This step requires macOS and the `SetFile` command supplied by the Xcode Command Line Tools. The reusable implementation is in `src/Shared/FrontMatterDate.php` so other commands can use the same parser and creation-date setter.

## Scope and limitations

- Only committed content on the selected branch and its ancestors is included. Uncommitted edits, the index, other branch tips, and tags are excluded.
- Rename detection is heuristic (Git's default 50% similarity threshold). Moves with substantial rewrites may not be detected; copies are treated as new files. File creation stops tracing that path backwards, preventing unrelated earlier occupants from being imported.
- Ambiguous ancestry that maps one old file to different selected files is rejected. Merge ancestry is traversed through every parent; review unusual rename/merge histories.
- Programmatic callers retain the old folder-path filtering mode by default; pass `followFiles: true` for the interactive behavior. Previous folder paths apply only to the old mode.
- Shared configuration and dependencies outside the selected paths are excluded. The extracted application may need follow-up changes before it runs independently.
- Submodules are not recursively extracted. Git LFS pointers are retained, but LFS payloads are not migrated; automatic LFS downloads are skipped during extraction.
- Large monorepos need time and disk space for the separate clone before unrelated history is removed. The helper reports when cloning and filtering start.

## Safety and failures

The helper validates inputs before creating the destination, refuses existing destinations or destinations inside the monorepo, checks for source branch movement, and applies filtering only to the separate clone. Source commits, branches, staged changes, and working files remain intact.

On failure, the helper leaves any incomplete destination for inspection and prints its location. It does not automatically delete it or reuse it. Inspect or remove that copy yourself, or choose another destination when retrying.

No GitHub repository is created and no push occurs. The output has no `origin` pointing to the monorepo. Review it first:

```sh
git -C /path/to/new-repository log --reverse --format=fuller
git -C /path/to/new-repository status
```

After reviewing the result, you can create an empty GitHub repository, add its URL as a new remote, and push the extracted branch normally. Removing the original folder from the monorepo is a separate decision and operation.
