# 01 — Change the latest commit's date

Use this when work was committed later than intended and you want its latest commit to reflect an earlier date. Requires PHP 8.1+ and Git.

## Walkthrough

1. Run `php /path/to/git-helper-cli-php/git-helper.php` from any directory.
2. Select **1) Change the latest commit's date**.
3. Enter the local repository folder path. Invalid repositories let you retry; blank input cancels. A repository must already have a commit.
4. Select **1) Enter a date manually** or **2) Use a file's modification date**.
5. Enter the date or file path.
6. Review the repository, commit, old dates, and new date. Type `y` to apply, or press Enter to cancel.

The helper then returns to the main menu. Choose `0` in the date-method menu to go back.

## Manual dates

Accepted examples:

```text
2026-11-21 14:30
2026-11-21 14:30:00
2026-11-21T14:30:00-05:00
2026-11-21T19:30:00Z
```

A date and time are required. Seconds are optional. Invalid calendar dates are rejected.

Without an explicit offset, the helper uses the system timezone on macOS and systems with a zoneinfo `/etc/localtime` symlink, or PHP's configured timezone otherwise. The prompt shows the timezone in use. You can set it explicitly:

```sh
TZ=America/New_York php /path/to/git-helper-cli-php/git-helper.php
```

## File modification dates

Paste an absolute path, a `~/` path, or a path relative to the **selected repository's root**, such as `src/example.php`. Spaces and matching surrounding quotes are supported. The file may be outside the repository.

This uses the file's current filesystem modification time, not its creation time or Git history. Copying, downloading, formatting, or editing a file can change that timestamp. The preview shows the actual date that will be applied.

## What changes

Both the author timestamp and committer timestamp of the latest commit change. The commit ID changes as a result. The author identity and commit message are retained, and staged and unstaged edits are excluded from the amended commit. Git's configured hooks and signing still run; hooks may change the result or reject the amend.

The helper checks that HEAD still matches the preview before amending. It does not create commits on an empty repository, select an older commit, or push anything.

If the commit was already pushed, coordinate with collaborators before updating the remote with `git push --force-with-lease`.

## Recovery

The helper prints the previous commit ID, which is also recorded in `git reflog`. After checking that you have not made subsequent commits you want to keep, you can restore the previous HEAD with:

```sh
git -C /path/to/repository reset --soft <previous-commit-id>
```

This preserves the current index and working files.
