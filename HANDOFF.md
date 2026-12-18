# Handoff

Swiss Champ is a PHP command line toolkit structured to support many independent utilities behind a shared, guided menu. Examples include Git history tools, file-date utilities, and database connections. This map explains how capabilities fit together and where new ones belong.

## Structure

- `champ.php` is the entry point. `src/Application/bootstrap.php` maps classes explicitly to files; register new classes there.
- `src/Application/Cli.php` owns the top-level category menu. `src/Application/Wizard.php` supplies common terminal input and path/date handling.
- `src/Features/<Area>/` groups related capabilities. Category classes define menu choices; wizards gather input, present confirmations, dispatch selections, and display results.
- Operations perform the work independently of terminal input. Each workflow can have its own folder containing its operation, README, and supporting scripts. Name folders for tasks, not menu numbers.
- `src/Shared/` contains infrastructure reused across features. Search for existing helpers before adding one; keep logic local until another feature needs it.
- `config/*.example.toml` contains templates. Local settings live in `~/.config/champ/`, overridable with `CHAMP_CONFIG_DIR`. Credentials stay out of source.
- `tests/run.php` runs the suite, with companion feature tests in `tests/`.

## Adding a capability

The flow is application menu → category wizard → operation → helpers → result. Add a category for a new family of utilities; add related commands to its submenu. Keep menu labels, input validation, and dispatch consistent. In submenus, `b` goes back and `0` exits.

Keep interaction in the wizard and execution safeguards in the operation. Check prerequisites early and recheck relevant state before execution. Test operations directly and menu routes through the entry point; use temporary fixtures for destructive workflows.

Run with `php champ.php`; verify with `php tests/run.php`. PHP needs no build or Composer install.

## Further context

Read root `README.md` for setup and capability discovery, feature-local READMEs for workflow details, and `AGENTS.md` for contributor and handoff rules. Update this map when architecture or resource locations change.
