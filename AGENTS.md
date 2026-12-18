# Agent instructions

- After completing a task, automatically commit the changes.
- Use a descriptive commit title.
- When useful, include a few very short bullets describing what was accomplished.

## Structure

- Add user-facing capabilities under `src/Features/<Area>/` and keep each workflow focused.
- Put code with a real second use under `src/Shared/`; search for an existing helper before adding one.
- Keep prompts and confirmations in the CLI wizard. Make the underlying operation callable without terminal input.
- Every user-facing workflow must support both the guided menu and a direct `champ <category> <command>` route with explicit arguments. Both routes call the same terminal-independent operation. Keep direct commands noninteractive, document their arguments, and require `--yes` for changes.
- Register new classes in `src/Application/bootstrap.php`, add menu and direct command entries, define command arguments and help in `src/Application/CommandCatalog.php`, and update `README.md` and `docs/triggering-methods.md`.
- Store no credentials in source. Keep local service settings in `~/.config/champ/*.toml`; secrets belong in a shared credential service such as macOS Keychain.
- Run `php tests/run.php` before committing PHP changes. No compile or install step is needed.

## Handoff documentation

- Keep `HANDOFF.md` a concise architecture and navigation guide: explain how the project is organized, how its layers connect, and where new capabilities belong.
- Focus on entry points, menus and dispatch, wizards versus operations, feature boundaries, shared code, configuration, tests, and documentation locations.
- A few brief capability examples may give a taste of the toolkit. Keep them to a sentence; do not turn them into a feature inventory or explain their behavior.
- Exclude individual function or method walkthroughs, algorithms, detailed prompts, feature-specific safeguards, and troubleshooting. Put those details in the relevant feature's `README.md` or code.
- Link to authoritative resources instead of repeating their contents. Avoid duplicating setup instructions, contributor rules, or workflow documentation.
- Prefer stable conventions over temporary task status or change history. Update the handoff when architecture or resource locations change, not whenever a utility is added.
- Aim for about 300 words. Add detail only when it helps a reader reason about how to build within the structure.
