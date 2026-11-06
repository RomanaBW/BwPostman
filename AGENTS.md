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

- `src/` – packages: the com\_bwpostman component (Administrator + Site parts), modules, plugins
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
- MVCFactory constructor since Joomla 4.0.0: `__construct($namespace, ?LoggerInterface $logger = null)` (Psr\\Log)
- The core MVCFactory already owns the `$container` property; the subclass uses `$servicesContainer` to avoid a collision
- `createModel($name, $prefix = '', $config = [])` override: keep the parameters untyped (the core signature has no types; contravariance would cause a fatal error); the return type may be widened to `?ModelInterface` (covariant)

## Testing

- Unit tests in `tests/` with PHPUnit; always provide matching mock objects for interfaces, no live Joomla installation needed
- Test classes use namespaces mirroring the tested classes
- Acceptance tests (Codeception) also live in `tests/` and require a running Joomla instance; run them only when explicitly asked, not as part of code-change verification

## Working style

- If you don't know something, say so; if you still have questions, ask
- Ask relevant questions before starting a task if requirements are unclear
- Never repeat a solution approach that has already been refuted
- Never push to GitHub; never push to any remote

## Workflow

- Before committing, run the complete unit test suite (`tests/`), not only tests  
  for files you touched. If tests fail for reasons outside your change, report it  
  instead of silently skipping them.
