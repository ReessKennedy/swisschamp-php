# Handoff

Swiss Champ is a growing PHP command line toolkit. Its structure supports many independent utilities behind a shared, guided menu. Use this map to understand where a capability belongs and how its pieces connect.

## Structure

- `champ.php` is the entry point. It loads `src/Application/bootstrap.php`, whose explicit class map connects PHP classes to their files.
- `src/Application/Cli.php` owns the top-level category menu. `src/Application/Wizard.php` provides common terminal input and path/date handling.
- `src/Features/<Area>/` groups related capabilities. A category defines its available menu choices; its wizard gathers input, presents previews and confirmations, and calls the appropriate operation. Individual operations can live in their own subfolders alongside their documentation and supporting scripts.
- Operations contain the work itself and remain callable without terminal input. Keep user interaction in the wizard so the same operation can be tested or reused independently.
- `src/Shared/` holds infrastructure with a real use across features. Search here before adding a helper; keep feature-specific logic within its feature.
- `config/*.example.toml` provides configuration templates. Local settings live in `~/.config/champ/`, overridable with `CHAMP_CONFIG_DIR`. Credentials stay out of source.
- `tests/run.php` runs the test suite; companion files in `tests/` cover feature workflows.

## How a menu choice reaches the code

Keep the top-level menu short. Add a category when introducing a new family of utilities. A new command in an existing family belongs in its submenu. For example, choosing **Git → Search repo history for text** takes this route.

1. `Cli` opens `GitWizard`. The wizard displays the choices from `GitCategory` and dispatches the selection to `searchHistory()`.
2. The wizard selects the repository, asks for the text, calls `HistorySearch::search()`, and displays the results. A command can start as a wizard method. `src/Shared/Command.php` runs external processes.
3. `Git/SearchHistory/` contains the search implementation and its README. Other Git workflows reuse `Git/GitRepository.php`. A helper used only by one workflow stays with it, as in `Git/ExtractFolder/tracer/`.

Check prerequisites as soon as the wizard has enough information. For example, a merge checks the destination for uncommitted changes before asking what to import. History search can proceed with local edits. Keep safeguards in the operation too, especially checks for changes between preview and execution.

## Building within this structure

Follow the nearest existing feature. Register new classes in `bootstrap.php` and update the menu labels, input validation, and wizard dispatch together. In a submenu, `b` returns to the category list and `0` exits. Test the operation directly and exercise the menu route through `champ.php`. Use temporary repositories for tests that rewrite history.

Name workflow folders for the task so menu numbers can change independently. Keep prompts, examples, and limitations in the workflow's `README.md`. Link to it from the root `README.md`, which serves as the command index and setup guide.

Run with `php champ.php`; verify with `php tests/run.php`. PHP changes need no build or Composer install. Consult root `README.md` for runtime requirements and `AGENTS.md` for contributor rules.

Keep this handoff about architecture. Document individual capabilities beside their code; update this map when structural conventions change.
