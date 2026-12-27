# AGENTS.md — tests/

> This file EXTENDS the root AGENTS.md. All its rules apply here; only
> folder-specific additions are listed below.

- The unit test suite (`PHPUnit`, `phpunit.xml` in the repo root) must pass
  COMPLETE before every commit — the whole suite, never only the tests for
  files you touched (root rule; restated because it is enforced by the git
  hook).
- Do not weaken, skip, or delete assertions or tests to make the suite green.
  If a test fails for reasons outside your change, report it (root rule) —
  your change is not "done" until the suite passes without touching the
  tests' meaning.
- New public methods of new service/core classes ship WITH unit tests:
  happy path, error path (exception throwing), and boundary cases where
  applicable. Tests use mocks for interfaces, no live Joomla installation.
- Test classes live in namespaces mirroring the tested classes; test file
  names follow `*Test.php`, method names `test<CamelCase>`.
- Test fixtures live in `tests/unit/Fixtures/`, documented by the
  `README.md` in that folder: when you add a fixture, register it in the
  README (file name, what it is, which tests use it). An undocumented
  fixture is a defect.
- XML test fixtures MUST match the REAL backup structure: in real backups
  the `<database>` contains one `<tables>` element PER TABLE (each wrapping
  exactly that table's `table_structure`/`table_data`/`table_assets`). A
  fixture may shrink the content (fewer tables, fewer rows), but it must
  never BEND the structure (e.g. collecting several tables into one single
  `<tables>` element that real backups do not contain). When in doubt,
  derive fixtures from a real backup file and reduce it.
- Acceptance tests, helpers, and page classes are documented by
  `tests/acceptance-inventory.md`: when you add or change any of them under
  `tests/`, register the file in the inventory in the same change. An
  unregistered file is a defect (same rule as the unit fixtures above).
- Browser-based tests (Codeception/Selenium, Xvfb, video) run in the
  Jenkins machinery (FAST / PIPELINE): the agent NEVER executes them —
  currently not in the FAST container either; execution is ALWAYS the
  maintainer's job (root rule, restated as the current standing decision).
- The agent MAY help DEVELOP browser tests when asked: registering new
  tests in the test runner and commenting tests in/out (write access to
  the test runner only). Triggering or running them stays with the
  maintainer.
- A migration of the acceptance tests to Cypress (on Drone) was considered
  but NOT decided; Selenium/Codeception is the current machinery. Do not
  plan, prepare, or silently prefer Cypress-based solutions in reports or
  code until the maintainer decides otherwise.
- Test outputs and suite evidence go to `reports/<date>/` with version
  suffixes on revision (root rule: the reports section applies to test
  output, too). 
- - New acceptance tests (Cests) and fixture changes to existing Cests are smoke-tested in the fast tester before their first pipeline push. Only the affected suite category is required (for example `frontend_single`). Runs go through the parametrized Jenkins job, because Jenkins owns the browser acceptance machinery. When you add or change an acceptance test, add its `bwpm_test_runner.sh` entry in the same change, like the inventory registration above. Runner changes that add new entries are committed and pushed; plain comment toggles for skipping tests stay local. A green fast run is a pre-check; the live proof stays with the pipeline.
  
  
