# Extensibility and workflow plan

Swiss Champ should grow in three layers: reusable capabilities, integrations with external systems, and workflows that orchestrate those pieces. The layers should remain separate so that a new app connection does not turn `src/Features/` into a collection of vendor-specific code, and a custom workflow does not have to understand low-level API details.

## The three layers

```text
Core capabilities
    ↓
Integrations
    ↓
Workflows
```

### Core capabilities

Core capabilities are app-independent operations that are useful on their own:

- filesystem operations;
- Git;
- Docker and process execution;
- compression;
- HTTP;
- databases;
- SSH and server connections;
- structured files and serialization.

These belong under `src/Features/<Area>/` when they are user-facing workflows, or under `src/Shared/` when they are infrastructure with a real second use. A core capability must not know about the API or data model of one particular external application.

Every user-facing capability should continue to have a terminal-independent operation. The guided menu and direct command are adapters around that operation; a later HTTP endpoint or workflow step should be another adapter rather than a call to the CLI.

### Integrations

An integration is a connector for one external system, such as GitHub, Notion, Google Drive, Slack, or an internal API. It owns:

- API endpoints and request/response translation;
- authentication and credential references;
- pagination, retries, rate limits, and service-specific errors;
- service-specific data models;
- small, reusable operations exposed to workflows.

An integration should expose meaningful operations rather than raw shell commands or arbitrary HTTP calls:

```text
google_drive.download_file
notion.create_page
github.create_issue
slack.send_message
```

An integration is not itself a large business workflow. It should not contain an orchestration that spans Google Drive, compression, S3, and Slack. That belongs in the workflow layer.

First-party and third-party integrations should use the same contract. First-party integrations may be bundled in the monorepo, while third-party integrations may be installed from another repository:

```text
src/Integrations/                 # bundled, trusted integrations
extensions/                       # installed integrations, if supported later
```

PHP extensions are trusted code and cannot be meaningfully sandboxed by the application. External extension loading should therefore be deferred until its trust, installation, versioning, and permissions model is clear.

### Workflows

Workflows express a business task by composing core operations and integration operations. For example:

```text
Google Drive file
    ↓ download
compress archive
    ↓ upload
S3 object
    ↓ notify
Slack message
```

The same workflow could be triggered by the CLI, a schedule, an HTTP request, or another workflow. It should call stable operation contracts, not invoke `champ` as a subprocess and not depend on shell argument syntax.

## Integration description format

Each integration should have one declarative description file, initially named `integration.yaml`. OpenAPI 3.1 is a good standard for describing HTTP APIs because it already covers endpoints, parameters, request bodies, response schemas, authentication schemes, and errors.

An integration description may add Swiss Champ metadata through `x-swiss-champ` fields:

```yaml
openapi: 3.1.0
info:
  title: Linear
  version: 1.0.0
  x-swiss-champ:
    id: linear
    displayName: Linear
    credential: linear-api-key
    config: ~/.config/champ/linear.toml

servers:
  - url: https://api.linear.app

components:
  securitySchemes:
    apiKey:
      type: http
      scheme: bearer

paths:
  /issues/{issueId}:
    get:
      operationId: getIssue
      summary: Fetch an issue
      x-swiss-champ:
        command: linear issue get
        menu:
          category: Integrations
          label: Get issue
      parameters:
        - name: issueId
          in: path
          required: true
          schema:
            type: string
      responses:
        '200':
          description: Issue
          content:
            application/json:
              schema:
                $ref: '#/components/schemas/Issue'
```

The description file is the canonical description of the external API surface. It can support documentation, input validation, generated client scaffolding, and command/menu discovery. It is not expected to contain all executable behavior.

The `operationId` is the stable connection between the description and PHP implementation:

```php
final class LinearIntegration implements Integration
{
    public function operations(): array
    {
        return [
            'getIssue' => fn (array $input): array =>
                $this->client->getIssue($input['issueId']),
        ];
    }
}
```

The implementation remains responsible for response normalization, multi-request operations, special authentication, retries, and other behavior that should be tested as code. A declarative description should not become a programming language.

Swiss Champ's own HTTP API remains separate from these files. `docs/openapi.yaml` describes the API exposed by Swiss Champ; an integration's `integration.yaml` describes an external service consumed by Swiss Champ.

## Workflow description format

Ordinary workflows should be declarative and stored as versioned files, for example:

```text
workflows/
  archive-drive-file.workflow.yaml
```

A first workflow format should define:

- a name and version;
- typed inputs and outputs;
- ordered or parallel steps;
- the operation invoked by each step;
- values mapped from inputs and previous step results;
- timeouts and retry policy;
- failure behavior;
- whether a step is read-only or mutating.

Example:

```yaml
name: archive-drive-file
version: 1

inputs:
  file_id:
    type: string
  destination:
    type: string

steps:
  - id: download
    operation: google_drive.download_file
    with:
      file_id: $input.file_id

  - id: compress
    operation: files.compress
    with:
      source: $step.download.path
      format: zip

  - id: upload
    operation: s3.upload
    with:
      path: $step.compress.path
      bucket: $input.destination

  - id: notify
    operation: slack.send_message
    with:
      channel: '#archives'
      text: 'Archive completed: $step.upload.url'
```

Complex logic may eventually be implemented as a trusted custom operation and referenced by a workflow. The default should remain declarative so workflows are inspectable, portable, and easier to validate.

## Runtime responsibilities

The workflow runtime is a later application layer. It should provide:

- operation lookup and input validation;
- step execution and value mapping;
- sequential, parallel, and conditional execution where justified;
- retries, timeouts, and cancellation;
- structured logs and execution results;
- durable state for long-running workflows;
- dry-run support where an operation can safely provide it;
- permission checks for credentials, filesystems, and mutating operations.

The runtime must not assume that every operation is fast or synchronous. API calls may be retried, file operations may be large, and Git or remote jobs may need a resumable execution model.

## Proposed implementation phases

1. Preserve and strengthen operation boundaries in the existing features.
2. Extract reusable HTTP, credential lookup, structured result, and error abstractions into `src/Shared/` as each has a second real use.
3. Define a small `Integration` provider contract and an operation registry.
4. Add one bundled integration as the reference implementation, including `integration.yaml` and tests.
5. Replace hardcoded command/menu registration with registries that can consume built-in integration metadata.
6. Define and validate a minimal workflow YAML format.
7. Implement a synchronous workflow runner for short, bounded workflows.
8. Add durable jobs, scheduling, resumability, and external extension installation only when an actual workflow requires them.

This sequence avoids building a general automation platform before the operation contracts and security boundaries are understood.

## Boundaries and safety rules

- Core features do not contain vendor-specific API code.
- Integrations do not contain cross-service business workflows.
- Workflows invoke operation contracts, never CLI subprocesses.
- Credentials are referenced by name and stored outside source files.
- Remote API exposure is curated; it is not automatic for every CLI command.
- File paths, repositories, credentials, and mutating operations require explicit policy checks.
- Third-party integrations are trusted code until a real sandbox or isolation model exists.
- OpenAPI describes APIs; it does not replace executable integration code.

This structure gives Swiss Champ a stable base for local utilities, a consistent connector model for external applications, and an eventual n8n-like orchestration layer without mixing those responsibilities together.
