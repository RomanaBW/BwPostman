# BwPostman – Agent Instructions

Instructions for AI coding agents working on the BwPostman Joomla component.

## Project layout

- `.idea_works/`  – JetBrains IDEA project files (excluded from Git)
- `.tx/`          – configuration for Transifex (translation service)
- `build/`        – build scripts, playbooks and other stuff
- `cypress/`      - acceptance tests (Cypress)
- `docs/`         – documentation
- `node_modules/` – node modules (Cypress and others)
- `playground/`   – playground for development
- `src/`          – source files (com_bwpostman: Administrator + Site parts), modules, plugins, api, cli
- `code/`         – component source (com_bwpostman: Administrator + Site parts)
- `tests/`        – unit tests (PHPUnit) and acceptance tests for Joomla 5/6
- `tests4/`       - unit tests (PHPUnit) and acceptance tests for Joomla 4
- `updateservers/`– update server files
- `vendor/`       – Composer dependencies

## Arbeitsweise

- Wenn du etwas nicht weißt oder unsicher bist: Sage es sofort und direkt
- Wenn du Fragen hast, die für die Lösung relevant sind: Stelle sie klar und präzise
- Wiederhole keine Lösungsansätze, die bereits als falsch identifiziert wurden
- Kein Push nach GitHub

## Target platforms

Joomla 5 and 6 ONLY (currently supported major versions). Do not add
compatibility code for Joomla 3/4.

## Naming conventions

- Namespace: `BoldtWebservice\Component\BwPostman\Administrator\...` / `...\Site\...`
- Custom classes carry the prefix `Bw` (exception: `BwPostmanMVCFactory`).
- Setter and property names stay unprefixed (`setFilesystem`, `$filesystemService`).
- Service naming scheme (do NOT confuse these):
    * Service interface:     `Bw<File>Interface`          (e.g. `BwLoggerInterface`)
    * Implementation:        `Bw<File>Service`             (e.g. `BwLoggerService`)
    * Aware interface:       `Bw<File>ServiceAwareInterface`
    * Aware trait:           `Bw<File>ServiceAwareTrait`

## DI service architecture

- Services live ONLY in the Administrator part (`Administrator\Service`).
  Site classes import them via the Administrator namespace. Never duplicate
  a Service folder into the Site part (DRY).
- Services are registered in `services/provider.php`, always keyed by
  the interface (not the implementation), so implementations can be swapped.
- The custom MVC factory (`BwPostmanMVCFactory`) injects services into MVC
  objects by checking the Aware interfaces in `injectServices()`.
- ACL checks belong in the controllers, NEVER solely in shared services.

## Verified Joomla 5/6 API facts

- `MVCFactory::__construct($namespace, ?LoggerInterface $logger = null)`
  – unchanged since Joomla 4.0.0 (Psr\Log\LoggerInterface).
- The core `MVCFactory` already owns a property named `$container`; a subclass
  must use a different name (this project uses `$servicesContainer`).
- `MVCFactory::createModel($name, $prefix = '', $config = [])` has NO parameter
  type declarations. Overrides must not add parameter types (contravariance,
  fatal PHP error), but MAY add the return type `?ModelInterface`.
- `Factory::getSession()` is deprecated in 5/6; use
  `Factory::getApplication()->getSession()`.

## Code style

- Comments and DocBlocks in English (BE).
- PSR-compliant, DRY, no deviations from PSR.
- File headers: BwPostman-style DocBlock with `@version %%version_number%%`,
  `@package BwPostman-Admin`/`-Site`, `@author`, `@copyright (C) %%copyright_year%%`,
  `@support`, GPL licence text. Keep the placeholders for the build process.
- Joomla DocBlock style for classes/methods/properties (`@since`, aligned
  `@param`/`@return`).

## Testing

- Unit tests must not bootstrap Joomla, touch the filesystem or a session:
  mock the service interfaces (`Bw...Interface`) and inject the mocks via the
  Aware setters. Classes wrapping Joomla APIs (e.g. `BwFilesystemService`)
  are covered by integration tests, not unit tests.
