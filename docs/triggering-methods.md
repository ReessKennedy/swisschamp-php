# Triggering methods

Swiss Champ has two CLI routes to each workflow. Run `champ` (or `php champ.php`) for the guided menu. Run `champ help` for the direct command list, `champ help git` for one category, or `champ help git extract-folder` for one workflow's arguments. `champ git help` also shows Git commands. In the menu or at a workflow prompt, enter `?` to open Help. Choose **1** to read the current root `README.md`, or **2** to see direct command help for your current category or workflow. Enter `??` when a prompt needs the literal value `?`.

The menu prompts for choices and confirmation. A direct command takes all inputs as named arguments, never prompts, and exits with status 0 on success or a nonzero status on failure. Direct commands that change data require `--yes`.

| Workflow | Direct command |
| --- | --- |
| Change latest commit date | `champ git change-commit-date --repo PATH --date '2026-11-21 14:30' --yes` (or `--file PATH` for its modification date) |
| Extract a folder | `champ git extract-folder --source FOLDER --branch NAME --destination PATH --yes` |
| Merge repositories or selected content | `champ git merge-repository --destination-repo PATH --source-repo PATH --branch NAME --destination-path RELATIVE --yes` (add `--source-path RELATIVE` to merge one file or folder) |
| Search history | `champ git search-history --repo PATH --text TEXT` |
| Remove history text | `champ git remove-history-text --repo PATH --text TEXT --yes` |
| Apply front-matter dates | `champ files apply-front-matter --path FILE_OR_FOLDER --yes` |
| Create a file | `champ files create --path PATH --yes` |
| Convert Weblog files to CSV | `champ files webloc-to-csv --source FOLDER --destination CSV_PATH --yes` |
| Open PostgreSQL session | `champ database connect-postgres --profile NAME` |
| Whois lookup | `champ network whois --domain example.com` |
| Traceroute | `champ network traceroute --domain example.com` |
| Connect to a server | `champ servers connect --server production` |

Shell quote paths or text containing spaces. The earlier `champ file-date apply-front-matter` command remains available as an alias. PostgreSQL opens an interactive `psql` session after the profile is selected; the command itself asks no setup questions. Its SSH or database client may still request authentication.

## Adding a workflow

Put execution in a terminal-independent operation under `src/Features/<Area>/`. It should accept explicit values, validate execution requirements, throw useful errors, and return a result rather than ask questions or print a menu. An optional progress callback is appropriate for long operations. Put prompts and previews in the category wizard. Add the command's name, usage, argument descriptions, and summary to `src/Application/CommandCatalog.php`; add its handler in `DirectCli.php`. The catalog drives option acceptance and all runtime help views. Register classes in `bootstrap.php`, document an example here, and test both routes and contextual help. Keep state checks in the operation so a caller cannot bypass them by skipping the wizard.

These operations also form the PHP calling surface for other entry points. A future HTTP API can translate requests and responses around them without running the CLI or duplicating workflow logic.
