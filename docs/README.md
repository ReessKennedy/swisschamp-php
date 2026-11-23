# Command documentation

| Menu | Tool | Description |
| --- | --- | --- |
| 1 | [01 — Change commit date](commands/01-change-commit-date.md) | Set both timestamps of the latest commit, manually or using a file's modification time. |
| 2 | [02 — Extract folder](commands/02-extract-folder.md) | Create an independent local repository from a monorepo folder and its relevant history. |
| 3 | [03 — Merge repository or content](commands/03-merge-repository.md) | Import a related repository or selected content with rewritten, integrated history. |
| 4 | [04 — Search history](commands/04-search-history.md) | Search reachable Git history for text, including files that were later deleted. |
| 5 | [05 — Remove history text](commands/05-remove-history-text.md) | Rewrite local history to remove literal text from files and commit messages. |

Launch the helper from anywhere with `php /path/to/git-helper-cli/git-helper.php`, select a tool, and follow its prompts.

Local repository paths can be absolute, relative to your launch directory, or start with `~/`. Matching single or double quotes around pasted paths are supported. A repository subfolder is accepted and resolved to its repository root. GitHub URLs are not accepted; clone the repository locally first.

Each tool has its own guide covering its prompts, behavior, examples, and limitations. Choose `0` in the main menu to exit. An end-of-input signal cancels the current prompt and exits without waiting for more input.
