# Utility documentation

| Category | Tool | Description |
| --- | --- | --- |
| Git | [Change commit date](../src/Features/Git/ChangeCommitDate/README.md) | Set both timestamps of the latest commit, manually or using a file's modification time. |
| Git | [Extract folder](../src/Features/Git/ExtractFolder/README.md) | Create an independent local repository from a monorepo folder and its relevant history. |
| Git | [Merge repository or content](../src/Features/Git/MergeRepository/README.md) | Import a related repository or selected content with rewritten, integrated history. |
| Git | [Search history](../src/Features/Git/SearchHistory/README.md) | Search reachable Git history for text, including files that were later deleted. |
| Git | [Remove history text](../src/Features/Git/RemoveHistoryText/README.md) | Rewrite local history to remove literal text from files and commit messages. |

Launch the helper from anywhere with `php /path/to/git-helper-cli-php/git-helper.php`, select a category, and then choose a utility.

Local repository paths can be absolute, relative to your launch directory, or start with `~/`. Matching single or double quotes around pasted paths are supported. A repository subfolder is accepted and resolved to its repository root. GitHub URLs are not accepted; clone the repository locally first.

Each tool has its own guide covering its prompts, behavior, examples, and limitations. Choose `0` in the main menu to exit. An end-of-input signal cancels the current prompt and exits without waiting for more input.
