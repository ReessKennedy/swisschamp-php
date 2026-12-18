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

## Building within this structure

Follow the nearest existing feature: add the operation and its wizard flow, register new classes in `bootstrap.php`, and wire the relevant category menu. Add shared code only when another feature needs it. Keep workflow details in a feature-local `README.md` and update the root `README.md` for discovery and setup.

Run with `php champ.php`; verify with `php tests/run.php`. PHP changes need no build or Composer install. Consult root `README.md` for runtime requirements and `AGENTS.md` for contributor rules.

Keep this handoff about architecture. Document individual capabilities beside their code; update this map when structural conventions change.
