# Swiss Champ PHP

A growing PHP command line toolkit with guided menus and direct commands. Run it from anywhere; the menu asks for the paths each tool needs.

Run `champ` for the menu, or `champ help` to see direct commands with named arguments. Enter `?` at a menu or workflow prompt to open Help, where you can read this README or view contextual direct command help. Use `champ help CATEGORY COMMAND` for detailed argument help. Both routes use the same underlying operations. See [triggering methods](docs/triggering-methods.md) for usage and the extension contract.

```sh
make install
```

This installs the PHP launcher as `champ` in `~/.local/bin`, so it can be run from any directory. PHP changes do not require compilation; run `make install` again after changing the launcher or source files.

## Utilities

| Category | Tool | Guide |
| --- | --- | --- |
| Files | Apply `date_created` front-matter dates | — |
| Files | Create an empty file | [Create a file](src/Features/Files/CreateFile/README.md) |
| Files | Convert macOS `.webloc` files to CSV | [Weblog to CSV](src/Features/Files/WeblocToCsv/README.md) |
| Network | Look up domain registration information | [Whois lookup](src/Features/Network/Whois/README.md) |
| Network | Trace the route to a domain | [Traceroute](src/Features/Network/Traceroute/README.md) |
| Servers | Open an SSH session to a configured server | [Connect to a server](src/Features/Servers/Connect/README.md) |
| Databases | Connect to PostgreSQL in Docker over SSH | See below |
| Git | Change the latest commit's date | [Change commit date](src/Features/Git/ChangeCommitDate/README.md) |
| Git | Extract a folder into a new repository with its history | [Extract folder](src/Features/Git/ExtractFolder/README.md) |
| Git | Merge a repository or selected content into another repository | [Merge repository or content](src/Features/Git/MergeRepository/README.md) |
| Git | Search repository history for text | [Search history](src/Features/Git/SearchHistory/README.md) |
| Git | Remove text from repository history | [Remove history text](src/Features/Git/RemoveHistoryText/README.md) |

The guided menu previews changes and asks for confirmation, which defaults to cancel. Direct commands that change data require `--yes`.

## Requirements

- PHP 8.1+ CLI with SimpleXML and Git, available on your `PATH`.
- OpenSSH for the Servers and PostgreSQL connection workflows; Docker and `psql` must be available on the selected PostgreSQL server.
- `whois` and `traceroute` for the Network workflows.
- Tools 2, 3, and 5 also require [git-filter-repo](https://github.com/newren/git-filter-repo). Install it with `brew install git-filter-repo` on macOS or `pipx install git-filter-repo` with pipx. Check availability with `git filter-repo --version`.

No Composer packages or build step are required. Changes to PHP source are available on the next run. Git tools 1 and 4 work without git-filter-repo; tools 2, 3, and 5 report a missing dependency with installation instructions.

## Local settings and credentials

Create `~/.config/champ/` and copy [servers.example.toml](config/servers.example.toml) to `~/.config/champ/servers.toml`. Add [postgres.example.toml](config/postgres.example.toml) as `~/.config/champ/postgres.toml` when using PostgreSQL connections. `servers.toml` contains reusable SSH server definitions; `postgres.toml` refers to a server and contains PostgreSQL connection details. Set `CHAMP_CONFIG_DIR` when you need another configuration directory. `ssh_port` defaults to 22. For a prompt-based test, set `auth = "password"` and omit `identity_file`; OpenSSH will prompt for the root password interactively. A temporary `auth = "password_file"` mode can read `password = "..."` from the TOML file, but it requires `sshpass` and stores the password in plaintext. Use that only on a disposable test machine. Later, use `auth = "key"` with a private key path such as `~/.ssh/id_ed25519`. Normal SSH host-key verification stays enabled.

Choose **2. Databases → 1. Connect to PostgreSQL**, then select a named server. Champ runs the isolated Bash script in `src/Features/Databases/Postgres/` to SSH to that server and start interactive `psql` in its Docker container. Type `\q` to leave `psql`. The PostgreSQL server may prompt separately for its database password if its authentication requires one. This first database workflow only opens a connection; it does not run the admin actions in the separate `/Users/reess/Desktop/postgres-connect/postgres-menu.sh` utility.

For future integrations, add another service TOML file beside `postgres.toml` rather than growing one global file. Keep passwords and tokens in the future shared Keychain credential service, not in TOML. Shared server profiles live in `src/Shared/` so other features can reuse them.

The planned local HTTP adapter uses `config/api.example.toml` copied to `~/.config/champ/api.toml` for development-only bearer tokens. The OpenAPI contract intentionally covers only operations with a clear remote request-and-response shape; it is not an automatic HTTP version of every CLI command.

## Development

- `champ.php`: the entry point for the menu and direct commands.
- `src/Application/`: top-level menu, common wizard inputs, and explicit class map in `bootstrap.php`.
- `src/Shared/`: code used across features, including command execution and file dates.
- `src/Features/Files/`: file workflows, including creation, front-matter dates, and Webloc export.
- `src/Features/Git/`: Git wizard, operations, and feature-local documentation.
- `src/Features/Databases/`: database wizard and isolated PostgreSQL Bash connector.
- `src/Features/Network/`: network wizard and domain lookup operations.
- `src/Features/Servers/`: server selection and SSH connection.
- `config/`: committed TOML templates for the per-service local configuration files.
- `docs/README.md`: documentation index; detailed workflow guides live beside their feature code.
- `docs/api-direction.md`: architectural direction for a future REST API and the operation boundary it depends on.
- `docs/openapi.yaml`: initial HTTP contract for the small set of operations currently suited to API access.

To add a utility, put its workflow under `src/Features/<Area>/`, reuse code from `src/Shared/` when it has a real second use, add its class to `bootstrap.php`, register it in the menu and direct dispatch, and update this README. Keep terminal prompts in the wizard; operations should remain callable without terminal input.

Run the tests with all requirements installed:

```sh
php tests/run.php
```

The tests use temporary repositories. They cover date changes, staged/unstaged preservation, interactive repository selection, and actual history extraction with renames, deleted files, mixed commits, and source integrity. They do not amend or extract this project's repository.

The file-date command scans a file or folder for YAML front matter containing `date_created` and applies recognized values as macOS creation dates. It requires the `SetFile` command from the Xcode Command Line Tools.
