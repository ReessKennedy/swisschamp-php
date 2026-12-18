# API direction

Swiss Champ currently has two ways to trigger a workflow:

1. The guided menu, which is the primary human-facing interface.
2. Direct commands with explicit arguments, which provide a useful command-line integration surface.

A future REST API is a natural third interface. Its purpose would be to make selected Swiss Champ capabilities available to web applications and other remote clients, with OpenAPI documentation describing the available endpoints and request and response shapes.

This is an architectural direction, not a commitment to implement the HTTP service immediately. The important decision is to keep the application organized so that an API can be added without rewriting existing workflows.

## Shared operations are the boundary

The menu, direct CLI, and eventual REST API should all be adapters around the same terminal-independent operations:

```text
guided menu ─┐
direct CLI  ─┼─> application operation ─> shared infrastructure
REST API    ─┘
```

Prompts, terminal confirmation, argument parsing, HTTP handling, and response formatting belong in the adapters. Validation, safeguards, and the actual work belong in the application operation. This is the boundary to preserve as the feature set grows.

If the current file organization makes an operation callable only through a wizard or `DirectCli`, restructure it before adding more capabilities. New workflows should have a clear operation/service entry point under `src/Features/<Area>/`, with CLI-specific behavior kept outside that operation. A future API should be able to call the operation directly rather than invoke the CLI or duplicate its logic.

## Not every operation belongs in an API

API suitability should be decided per workflow. Read-only, request-and-response operations are generally the easiest candidates. Operations involving local paths, repository mutation, history rewriting, external credentials, or interactive terminals require a more deliberate interface and may remain CLI-only.

In particular, an interactive SSH or PostgreSQL session is not automatically made useful by wrapping its command in HTTP. A long-running Git rewrite may need a job-oriented API rather than a single synchronous request. The REST surface should expose only workflows whose inputs, execution environment, results, and safety model make sense for a remote caller.

The API should therefore be a curated capability surface, not an automatic HTTP version of every direct command.

## Relationship to direct commands

The direct commands are a useful starting point for the API because they already require explicit arguments and avoid interactive prompts. An endpoint may correspond closely to a command and translate its request fields into the same operation inputs.

The API should not, however, invoke `champ` as a subprocess or be permanently constrained by shell syntax. Command-line arguments are optimized for local shell use, human-readable output, exit codes, and local filesystem paths. An HTTP API may need typed JSON schemas, structured errors, repository or workspace identifiers, authentication context, audit information, and asynchronous job resources.

The shared contract should therefore be the application operation and its structured inputs and results, not the command-line grammar itself:

```text
CLI arguments ─┐
               ├─> shared operation contract ─> workflow operation
HTTP request  ─┘
```

Some endpoints can map almost one-to-one to direct commands. Others may represent a longer-running job or a remote resource differently. The CLI should continue to use command-oriented arguments, while the REST API may use resource-oriented request and response schemas when that better represents the workflow. Neither interface should call the other.

## Credentials and persistence

Remote API access will require a way to create, revoke, and validate access credentials. This is intentionally deferred while Swiss Champ has no database. Credentials must not be placed in source code or ordinary service TOML files.

When API work begins, a small SQLite-backed credential store is one possible fit for a single-host deployment. It could hold credential metadata and hashed tokens, with the raw token shown only at creation time. The storage choice should remain behind a small persistence boundary so it can later be replaced by another credential service without changing operations or endpoint handlers.

The API design should also account for authorization, auditability, workspace and filesystem boundaries, and the difference between local CLI permissions and remote access. These concerns should be resolved before exposing mutating workflows.

## Documentation and evolution

OpenAPI should describe the implemented HTTP surface and provide the endpoint reference for clients. It should not become a second source of truth for workflow behavior. The operation contract and its structured result should remain authoritative, with the OpenAPI document translating that contract into HTTP terms.

The initial contract lives in [openapi.yaml](openapi.yaml). It deliberately includes only the network lookups and read-only Git history search that currently have a clear request-and-response shape. Interactive SSH and PostgreSQL sessions, destructive Git operations, and workflows that need a stronger workspace or job model are not API endpoints yet. This is an explicit rule: add an OpenAPI endpoint only when the workflow makes sense as a safely bounded remote capability.

For initial local experimentation, API bearer tokens may be defined in `~/.config/champ/api.toml`, using [api.example.toml](../config/api.example.toml) as the template. This simple file-based token mechanism is temporary and intended for a trusted local service; a later deployment may replace it with SQLite or a shared credential service without changing the API operation contract.

API versioning, structured errors, long-running operation status, and progress reporting can be decided when an initial endpoint set is selected. Until then, the priority is preserving clean operation boundaries and documenting which capabilities are suitable for remote use.
