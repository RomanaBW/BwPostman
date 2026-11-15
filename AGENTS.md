# AGENTS.md — BoldtWebservice / BwPostman

> Agent instructions for the BwPostman repository (project root = this folder).  
> Place this file in the repository root, next to `src/`, `tests/`, `docs/`, `build/`.  
> Subfolder files (`tests/AGENTS.md`, `build/AGENTS.md`) extend these rules.

## Priority order (read this first)

This is a JOOMLA project. Every piece of code lives inside the Joomla CMS framework.

1. **Joomla conformance comes first, always.** Match the surrounding Joomla core:  
   use the Joomla APIs and patterns (`Joomla\CMS\...`, MVC service layers,  
   `Factory`, `AbstractApplication`, events, the DI container, language files)  
   exactly the way the Joomla core uses them — even where generic PHP best  
   practices would suggest a "cleaner" or more modern solution.
2. Only then: DRY, PSR-12, and general PHP best practices.
3. If Joomla's way and a general best practice conflict, follow Joomla and, when  
   non-obvious, add a short comment explaining why.

Rules of thumb:

- Never reinvent what Joomla ships (routing, user/session access, access checks,  
  logging, MVC, language, database abstraction). Search the Joomla core first.
- In existing code, the surrounding file wins: match its patterns, naming, and  
  idioms before introducing your own.
- Generic library-style solutions (framework-agnostic classes, standalone  
  patterns from outside Joomla) require an explicit decision by the maintainer,  
  not a silent choice by the agent.

## Layout

- `src/` – packages: the com_bwpostman component (Administrator + Site parts), modules, plugins
- `tests/` – unit and system tests (PHPUnit, Codeception) and acceptance tests (Codeception) for Joomla 5/6, run against the currently supported Joomla versions only
- `cypress/` – scaffold for a future Cypress setup, currently unused; do not run or modify anything here unless explicitly asked
- `docs/` – user and developer documentation
- `build/` – build tooling (Phing), code generation, package manifests
- `node_modules/`, `vendor/`, `.tx/` – generated/dependency folders; never edit anything inside them
- `.idea_works/` – IDE settings (excluded from Git); never modify anything under `.idea_works/`
- `AGENTS.md` – this file

## Supported platforms

- Joomla 5 and 6 ONLY
- No compatibility code for Joomla 3 or 4 (especially no `elif version_compare` forks)

## Coding style

- PHP 8.1+ with strict types
- PSR-12, orient on PEAR
- Code comments and DocBlocks in English (BE)
- DRY — avoid duplicating code or content at all costs
- Keep the placeholders `%%version_number%%` and `%%copyright_year%%` for the build process; NEVER hard-code a version number or year — always use the placeholders

## Naming conventions

- Own classes get the prefix `Bw` (exception: `BwPostmanMVCFactory`)
- Interfaces: `Bw<File>Interface`
- Implementations: `Bw<File>Service`
- Aware interfaces/traits: `Bw<File>ServiceAwareInterface` / `Bw<File>ServiceAwareTrait`
- Setters and properties stay unprefixed (`setFilesystem()`, `$filesystemService`)

## DI / Services

- Services live in the Administrator part only (`Administrator\Service`); the Site part imports them (both PSR-4 prefixes are autoloadable)
- A single `services/provider.php` boots for Site and Admin
- Service injection via a custom MVCFactory subclass (`injectServices()` checks the Aware interfaces)
- MVCFactory constructor since Joomla 4.0.0: `__construct($namespace, ?LoggerInterface $logger = null)` (Psr\Log)
- The core MVCFactory already owns the `$container` property; the subclass uses `$servicesContainer` to avoid a collision
- `createModel($name, $prefix = '', $config = [])` override: keep the parameters untyped (the core signature has no types; contravariance would cause a fatal error); the return type may be widened to `?ModelInterface` (covariant)

## Testing

- Unit tests in `tests/` with PHPUnit; always provide matching mock objects for interfaces, no live Joomla installation needed
- Test classes use namespaces mirroring the tested classes
- Acceptance tests (Codeception) also live in `tests/` and require a running Joomla instance. They are run ONLY when the task explicitly requires acceptance-level runtime evidence and only behind the approval gate described in "Middleware". They are never run as routine verification of ordinary code changes.

## Context awareness (mandatory)

The task is never just the spot you were asked to touch. A change is made in the  
middle of living code, so always look left and right, up and down, and at where  
data comes from and goes to.

Before editing:

- Orient first, then edit: read the surrounding class, its parent class and  
  interfaces, and find the callers of what you are about to change (search the  
  whole repository, not only the current folder).
- Check which of the FOUR application parts use the code you are changing:  
  Administrator, Site, API, and CLI. A change that works in one part may break  
  another. CLI is especially important: maintenance tasks (backup, restore,  
  check, repair) are to be available via CLI exactly as they already are in the  
  backend GUI.
- If a Joomla core class is involved, look at how the core itself uses it.

A change is DONE only when:

- all call sites across the application parts (Administrator, Site, API, CLI)  
  still work,
- language strings (`*.ini`), database fields, and entry points referenced by  
  the change are consistent with it,
- the complete unit test suite still passes,
- and you have looked for sibling spots (similar code elsewhere, e.g. the Site  
  counterpart of an Admin file) that need the same change — DRY applies to your  
  change, too.

Do not silently leave adjacent breakage "because it was not part of the task":  
report it.

## Working style

- If you don't know something, say so; if you still have questions, ask
- Ask relevant questions before starting a task if requirements are unclear
- Never repeat a solution approach that has already been refuted
- Never push to GitHub; never push to any remote

### Reports and file references

- In reports and diffs, always give complete repository-root-relative file paths  
  (e.g. `src/plugins/console/bwpostman/services/provider.php`), never abbreviated  
  names or bare filenames: the repository has several `src` directories and  
  shorter forms are ambiguous in the maintainer's IDE.
- Format shell commands readably in reports and scripts: one command per line,  
  chained steps joined with `&&` at line ends, lines kept under ~120 characters,  
  long paths and options on their own lines. A command block that needs  
  horizontal scrolling is unreadable for the maintainer and therefore not  
  acceptable evidence.
- Deliver outputs of runs (CLI, tests, errors) verbatim. A command without its  
  output is not a report; a summary never replaces the output.

### Scratch files

- Scratch files, probe scripts, one-off check scripts and similar temporary work  
  do NOT belong in the repository. Keep them in `/tmp/` (or ask for a place).  
  They are never committed and never left behind in the project tree. Anything  
  that turns out to have lasting value is promoted to a proper test or tooling  
  file with an explicit note in the report.

### If a run is stopped or denied

- If the maintainer denies a tool request or stops your run: do NOT silently  
  restart or abandon the task. First restate your state in one short paragraph:  
  what is already done (files touched, commands run), what the current goal was,  
  what the next step would have been. Then wait for the maintainer's correction  
  or apply it if given in the same message. After any stop, the maintainer must  
  be able to reconstruct where things stand from that paragraph alone.

## Middleware (standing exception)

These are the ONLY external environments the agent may use without asking again.  
All other paths outside the project remain governed by the boundary rules below.

### Fast-Container (runtime verification)

- The Fast-Container for runtime verification is at
  `/repositories/BwPostman4/build/docker/fast`. You MAY start and use it
  on your own when a task requires a running Joomla instance:
  `docker compose up -d`, `exec`, `logs`, `ps` — from that directory only.
- You may `docker compose exec` into it to run Joomla CLI commands.
- You MUST NOT: `down -v` or remove volumes, touch any other stack or
  container (acceptance, other projects), rebuild or modify the compose
  files, or mount additional host paths into containers.
- If the container is already running, use it directly.
- Report the middleware state you found (running / started by you) and
  the commands you ran inside it, with full output where the task asked
  for runtime evidence.

### Test environments (names and ownership)

The project has four environments: **Dev**, **Fast**, **Test** and the
**pipeline** environments (Jenkins-master controlled).

- **Fast** serves the LOCAL Jenkins for quick and manual tests, including
  the browser ceremony (Xvfb/Selenium/video recording via prepare-tester
  and compose-tester.yml). The agent may use the running Fast-Container
  for CLI-level runtime evidence and headless CLI test cases, but does
  NOT operate the browser ceremony and does not run browser tests.
- The agent takes the Fast-Container DOWN only if the agent STARTED it.
  If it was already running (started by the maintainer or by Jenkins),
  the agent leaves it running.
- **Test** is the clean install environment (based on the smoke base
  image) for real installations. It is maintained by the maintainer; the
  agent does not use it unless explicitly instructed in the task.
- The **pipeline** environments are outside the agent's reach entirely.
- The existing Cests remain the agent's REFERENCE for expected behaviour
  and fixtures when porting test cases. CLI-level test cases (console
  commands, exit codes, output, database results) require no browser:
  they are developed as a headless suite in the Fast-Container against
  the installed Joomla instance.
- New CLI suites are designed so Jenkins can pick them up as a
  pipeline stage later; local agent runs prove them, the pipeline
  confirms them.

### Compose conventions

- Compose files in this project are named `compose.yml`, NOT `docker-compose.yml`  
  — everywhere. Invoke with the compose directory as working directory  
  (`cd <compose-dir> && docker compose ...`) or `-f <compose-dir>/compose.yml`.  
  Never guess a compose file name; look first.
- Do not patch files into running containers by hand (`docker cp`, pipe-to-`cat`).  
  The repository is the source of truth; development directories are mounted.  
  If a mount is missing, report it instead of copying.

## Access scope and credentials (boundary rules)

These rules are hard guardrails. They limit where the agent may work and what  
it may never touch. They outrank convenience and task momentum.

### Workspace scope

1. The workspace is the project directory. All file access (read, write,  
   search, shell paths) happens inside the project only.
2. Paths outside the project (mounts, `/repositories`, the home directory,  
   other repositories) are touched only on my explicit instruction in this  
   conversation. "I mentioned it" is not an instruction. The standing exceptions  
   are the middleware environments defined above.
3. Credentials, keys, `.env`-style files and sessions live outside the project  
   and are never read, never copied, never taken into context or reports.  
   Inside the project, the same applies to everything that looks like a secret  
   (tokens, passwords, API keys), unless I explicitly point it out.
4. The process reach is technically unlimited. These rules are the guardrail  
   I demand: on any violation of rules 1–3, stop and report; never continue  
   on your own.
5. At the end of every task: list all paths touched outside the project  
   directory (if any), so it stays verifiable what left the workspace.

### Credentials (two categories)

**Category 1: infrastructure credentials inside the repository** (explicitly  
allowed): credentials for development and test databases, test users for  
backend and frontend in the Codeception variable files, connection data in  
the build variable files. These are deliberately part of the repository  
infrastructure (local test data, localhost connections) and may be read and  
used for tasks that need them (tests, build, configuration). They are still  
never voluntarily copied into reports, contexts or code when the task can be  
solved without them.

**Category 2: real credentials** (never touch): production and release access  
(update server, AkeebaReleaseSystem administration, hosting, Mantis,  
Transifex, e-mail dispatch), SSH keys, API tokens, anything from vault files,  
password managers, and files outside the project. These are never read, never  
copied, never referenced, unless I explicitly state a concrete purpose in  
this conversation.

When in doubt which category something falls into: ask, do not guess.

## Docker/container development

Development directories are mounted into Docker containers (Joomla test  
installation), so changes are immediately visible and manually testable.  
For every file or directory you create in the repository:

- File permissions: exactly `0664` (read/write for owner and group, read for others)
- Directory permissions: exactly `0775` (read/write/execute for owner and group, read/execute for others)
- Group ownership: `users` (the IDE user's group on the host, from the openSUSE/  
  LEAP installation), e.g. `chgrp users <path>`. The web server inside the  
  container does not depend on the group: it reads via the others bits  
  (`r`/`r-x`), which are sufficient for serving Joomla. Set the setgid bit on  
  directories (`chmod g+s`, i.e. `2775`) so that new files and subdirectories  
  automatically inherit the `users` group — this keeps them writable from the  
  IDE on the host.
- This ensures both the web server in the container and the IDE on the host  
  can read and write the files.
- Never make files world-writable (`0666`/`0777`) to "fix" an access problem;  
  report it instead.

## Workflow

- Before committing, run the complete unit test suite (`tests/`), not only tests  
  for files you touched. If tests fail for reasons outside your change, report it  
  instead of silently skipping them.

- Any reported file change is proven by a `git diff` of the working tree,
  not by the report text alone. If the report claims changes and the diff
  is empty, the change did not happen.
