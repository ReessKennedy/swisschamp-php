# Connect to a server

Choose **Servers → Connect to a configured server** and select a profile, or run `champ servers connect --server production`. The direct command uses the `[servers.production]` key from `servers.toml`.

The connection opens an interactive SSH session using the profile's host, user, port, and authentication settings. A server profile is usable here without a PostgreSQL connection. SSH may prompt for authentication; exit the remote shell to return to Champ. The same server profiles are reused by the PostgreSQL workflow.
