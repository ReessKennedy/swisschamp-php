# Tool 2: Extract a folder into a new repository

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

The source must be a local repository with full history and at least one local branch. Shallow clones are rejected. To complete a shallow clone, fetch the missing history first, for example with `git -C /path/to/monorepo fetch --unshallow` when its remote has the full history.

## Walkthrough

1. Run `php /path/to/git-helper-cli/git-helper.php` from any directory.
2. Select **2) Extract a folder into a new repository**.
3. Enter the monorepo's local folder path.
4. Select a local branch by number. Only the history reachable from that branch is included; other branches and tags are excluded.
5. Enter the folder to extract, relative to the monorepo root, such as `apps/invoice-tool`. It must exist as a committed folder at the selected branch's tip.
6. If the folder previously had other locations, enter those paths one per prompt. Press Enter when done, or immediately if there are none.
7. Enter a new destination folder path outside the source repository. Its parent directory must already exist, and the destination itself must not exist, even as an empty directory.
8. Review the source, branch, included paths, and destination. Type `y` to create the new repository; any other response cancels.

Repository and destination paths support spaces, surrounding quotes, and `~/`. Relative destination paths start from where you launched the helper. Included folder paths are always relative to the monorepo root and support surrounding quotes; absolute paths, traversal components, overlapping folders, colons, and backslashes are rejected.

Blank input at the repository, branch, current folder, or destination prompt cancels. Blank input at the previous-folder prompt finishes that list. Invalid extraction settings report an error and return to the main menu.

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

If the project used to live at `legacy/invoices`, enter that as a previous folder path. Both locations are mapped to the new repository root, allowing commits from before the move to remain relevant.

## How history is preserved

The helper makes a fresh local clone using `git clone --no-local --single-branch --no-tags --branch ...`, then runs git-filter-repo in that copy. Each included directory is selected with `--path` and moved to the new root with `--path-rename`. It does not use `--force` to bypass the filter's fresh-clone check. This follows the tool's [documented filtering approach](https://github.com/newren/git-filter-repo/blob/main/Documentation/git-filter-repo.txt).

Original authors, author dates, committer dates, and commit messages are retained for surviving commits. Textual references to old commit IDs in messages are left as written. A mixed commit that changed both the project and unrelated files retains only the project's changes. Commits that become empty are normally removed; redundant merges can also be pruned. History of files later deleted inside the selected paths is included.

If the first relevant file was committed three years ago, the extracted history can begin with that original commit. Git preserves ancestry rather than rebuilding a timeline from filesystem dates; original timestamps are not sorted or reassigned. Commit IDs change because the trees and ancestry change, and cryptographic commit signatures cannot be retained.

## Scope and limitations

- Only committed content on the selected branch and its ancestors is included. Uncommitted edits, the index, other branch tips, and tags are excluded.
- Previous names are not discovered automatically. Enter all relevant earlier folder locations. Earlier individual files that lived outside those folders are not recovered by this version's folder-only interface.
- Each previous folder path includes that entire path's history, even if the path was reused for another project. Choose paths carefully. Mapping folders with competing filenames to the same root may cause a collision error; inspect the resulting history and files.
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
