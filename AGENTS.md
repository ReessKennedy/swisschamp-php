# Agent instructions

- After completing a task, automatically commit the changes.
- Use a descriptive commit title.
- When useful, include a few very short bullets describing what was accomplished.

## Structure

- Add user-facing capabilities under `src/Features/<Area>/` and keep each workflow focused.
- Put code with a real second use under `src/Shared/`; search for an existing helper before adding one.
- Keep prompts and confirmations in the CLI wizard. Make the underlying operation callable without terminal input.
- Register new classes in `src/Application/bootstrap.php`, add menu entries, and update `README.md`.
- Store no credentials in source. Use ignored `config.local.php` and `.secrets/` for local settings until a shared credential loader is needed.
- Run `php tests/run.php` before committing PHP changes. No compile or install step is needed.
