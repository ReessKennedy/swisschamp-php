# Handoff

Swiss Champ is a PHP command line toolkit structured to support many independent utilities behind a shared, guided menu. Examples include Git history tools, file utilities, and database connections. This map explains how capabilities fit together and where new ones belong.

## Structure

- `champ.php` chooses the guided menu or direct command dispatch. `src/Application/bootstrap.php` maps classes explicitly to files; register new classes there.
- `src/Application/Cli.php` owns the top-level category menu; `src/Application/DirectCli.php` parses named arguments. `src/Application/HelpMenu.php` offers README and command help; `src/Application/CommandCatalog.php` defines command arguments and generates full or contextual help. `src/Application/Wizard.php` supplies common terminal input and path/date handling.
- `src/Features/<Area>/` groups related capabilities. Category classes define menu choices; wizards gather input, present confirmations, dispatch selections, and display results. File exports such as Webloc-to-CSV live in their own workflow folder under `src/Features/Files/`.
- Operations perform the work independently of terminal input. Each workflow can have its own folder containing its operation, README, and supporting scripts. Name folders for tasks, not menu numbers.
- `src/Shared/` contains infrastructure reused across features, including server profiles and SSH launching used by Servers and Databases. Search for existing helpers before adding one; keep logic local until another feature needs it.
- Keep each workflow's terminal-independent operation as a stable application boundary. The guided menu and direct CLI are adapters today; a future REST API should be able to become a third adapter without invoking CLI code or duplicating workflow logic. See [API direction](docs/api-direction.md).
- `config/*.example.toml` contains templates. Local settings live in `~/.config/champ/`, overridable with `CHAMP_CONFIG_DIR`. Credentials stay out of source.
- `tests/run.php` runs the suite, with companion feature tests in `tests/`.

## Adding a capability

The flow is entry point → menu wizard or direct command → operation → helpers → result. Every capability needs both CLI routes, and both must use the same operation. Add a category for a new family of utilities; add related commands to its submenu and to direct dispatch. In submenus, `b` goes back and `0` exits.

Keep interaction in the wizard and execution safeguards in the operation. Direct commands take explicit arguments without prompts; changes require `--yes`. `?` opens a Help menu at menu and workflow prompts; the command catalog drives its command view and `champ help`. Check prerequisites early and recheck relevant state before execution. Test operations and both CLI routes through the entry point; use temporary fixtures for destructive workflows. See [triggering methods](docs/triggering-methods.md) for usage and the shared-operation contract.

Not every workflow is automatically suitable for remote HTTP access. Treat API exposure as a curated capability surface, especially for interactive sessions, local filesystem access, external credentials, and destructive or long-running Git operations. Preserve the operation boundary now, while API credentials and persistence remain future work.

Run with `php champ.php`; verify with `php tests/run.php`. PHP needs no build or Composer install.

## Further context

Read root `README.md` for setup and capability discovery, feature-local READMEs for workflow details, and `AGENTS.md` for contributor and handoff rules. Update this map when architecture or resource locations change.
