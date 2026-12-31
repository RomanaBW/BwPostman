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
4. **Shell commands are read by a human.** Every command you present for
   approval is multi-line: break BEFORE `&&`, `||`, `;`, and `|` (always, no
   matter how short), and NEVER prefix with `cd <project root>` when the
   session runs in the project folder. Details in "Shell commands:
   readability".
5. **Longer outputs go to `reports/`, never into the chat.** Details in
   "Docker/container development" and "Scratch area `tmp/`".
6. **Only the maintainer commits, tags, and closes an acceptance.**
   Never self-commit, never `git add -A`; staging is explicit by path,
   only the files belonging to the current request. The agent never
   reports "acceptance completed" — it may only request it.
   (escalated 23 Nov 2026, observed during the log restoration week)
7. **Before every command and every proposal, answer four questions:**
   Where does this physically run? Where does the number or fact come
   from? Is this asserted or evidenced? Who closes the acceptance
   (only the maintainer)?
   (escalated 23 Nov 2026, observed during the log restoration week)
8. **Before changing any class loading mechanism or initialization,
   present a lifecycle inventory** (install/update/uninstall/GUI/CLI,
   all loading sites, as a table). A solution counts as understood only
   with a complete inventory.
   (escalated 23 Nov 2026, observed: smoke tier fatal — the installer
   had loaded the tmp copy of a class, the provider loaded the final
   copy in the same process)
9. Every response starts with the line `CONFIRMED AGENTS.md.` verbatim,
   including the trailing period.
   (introduced 24 Nov 2026 as canary: the file is not auto-loaded at
   session start; this line proves and maintains rule visibility.
   Sharpened 27 Nov 2026, decay series: models dropped the trailing
   period or, in one case, the whole line while quoting the rule
   correctly — the prefix is therefore spelled out verbatim here.)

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
- **Path convention (mandatory):** The repo root is the project folder; the
  whole Joomla tree lives UNDER `src/`. There are TWO different `src/`
  meanings: repo-level `<project>/src/` (deployment root, e.g.
  `src/administrator/components/com_bwpostman/...`) and the component's own
  PSR-4 root `<project>/src/administrator/components/com_bwpostman/src/...`
  (the one the manifest `<namespace path="src">` maps). Legacy folders like
  the component's `Libraries/` sit directly at the component root, OUTSIDE the
  component's `src/`. In ALL reports, diff lists, and commands use FULL paths
  from the repo root, never deployment-relative paths. When unsure of your
  current working directory, check it with `pwd` before running anything.
- `tests/` – unit and system tests (PHPUnit, Codeception) and acceptance tests (Codeception) for Joomla 5/6, run against the currently supported Joomla versions only
- `cypress/` – scaffold for a future Cypress setup, currently unused; do not run or modify anything here unless explicitly asked
- `docs/` – user and developer documentation
- `build/` – build and infrastructure tooling: Ansible playbooks, templates (`*.j2`), and variables files. Package building and environment provisioning run through Ansible; the former Phing setup is RETIRED (a "build topic" is a sub-playbook, e.g. `check-package.yml`, not a Phing target). NEVER edit generated output files (e.g. rendered `compose.yml`); change their templates or playbooks instead — generated state is regenerated by the playbooks and is not tracked in Git.
- `src/media/` – deployed extension assets (`media/com_bwpostman`, `media/mod_*`, `media/plg_*`), mounted into the containers. Every extension part owns exactly its matching media folder; keep manifest references and the actual folder structure in sync. `media/` is delivery content only: never place working files, scratch artifacts, test leftovers, or helper scripts there.
- `node_modules/`, `vendor/`, `.tx/` – generated/dependency folders; never edit anything inside them
- `.idea_works/` – IDE settings (excluded from Git); never modify anything under `.idea_works/`
- `AGENTS.md` – this file

## Supported platforms

- Joomla 5 and 6 ONLY
- No compatibility code for Joomla 3 or 4 (especially no `elif version_compare` forks)

## Coding style

- PHP 8.1+ with strict types
- PSR-12, orient on PEAR
- Code comments and DocBlocks in American English (AE)
- DRY — avoid duplicating code or content at all costs
- Keep the placeholders `%%version_number%%` and `%%copyright_year%%` for the build process; NEVER hard-code a version number or year — always use the placeholders
- Indentation is TABS, not spaces (Joomla heritage; the repo ruleset enforces
  tabs). Match the tab indent of the file you edit; new files use tabs.
- Always instantiate with brackets: `new Foo()`, even without constructor
  arguments. PSR-12/PER is the Joomla standard since 4.2; bracket-less
  `new Foo` is pre-4.2 legacy and NOT wanted here.
- Use the SHORT type forms everywhere, in signatures AND in DocBlocks
  (`@param int`, `@return bool`, `@var string`): `int`, `bool` — never
  `integer`, `boolean`. (Same for `float`, `string` etc.)
- Acronyms keep their uppercase form in prose, reports, and comments
  (CSV, XML, CLI, GPL), and in language strings you write. In CLASS names,
  follow the surrounding repo naming style (first-letter capitalization like
  the Joomla core: `HtmlHelper` style), matching existing classes — do not
  invent a different convention.

### Exceptions

- Every public method whose execution can let an exception escape documents
  it with an `@throws` tag naming the exception class and a short reason —
  including methods that merely forward the exception from a called method.
  "The method I copied the call from did not have one" is not an argument.
- A catch block that does not use the exception object omits the variable:
  `catch (\Exception)`. An unused `$e` is a finding.
- Every referenced exception class is imported with a `use` statement in
  the file that references it (code OR DocBlock). An `@throws` tag naming
  a class the file never imported is an error, not documentation.

## Code style enforcement (phpcs)

- The repository ruleset `phpcs.xml.dist` (repo root) defines the project
  standard. Run `phpcs`/`phpcbf` WITHOUT `--standard`: the ruleset file is
  found automatically. NEVER run a bare phpcs/phpcbf with a different or
  default standard (the default PEAR or nightly standards rewrite indentation
  and DocBlocks and are wrong for this project).
- The ruleset extends the Joomla standard with five deliberate exclusions,
  each documented with a justification comment in the file (instantiation
  brackets, author email, copyright year placeholder, long-form return types,
  long-form var types). These are maintainer decisions: never remove or
  extend them silently; if new sniffs produce mass findings, report them with
  sniff code (`phpcs -s`) and a concrete example instead of acting alone.
- Do NOT mass-reformat existing files to satisfy a sniff you just learned
  about; report first.

## Language strings

- Spelling convention for English content is **American English (AE)**. `en-GB` remains the Joomla language TAG and file name (the locale tag does NOT mean British spelling). No bulk rewrites of existing strings: AE applies to new content and to strings you touch anyway.
- `.ini` comment lines are developer-facing, so they are in English like code comments; the string VALUES stay in their target language (de-DE German, en-GB American English).
- Update-screen strings (`COM_BWPOSTMAN_INSTALLATION_UPDATE_*`) are release-relative: each release carries only the difference to the previous version. During development the AGENT maintains draft texts derived from the commit messages; the FINAL texts are written by the maintainer at release time.
- Blocks subject to this split carry a STATUS comment (`; STATUS: ENTWURF — agent maintains` / `; STATUS: FINALE — maintainer, agent does not touch`). The agent edits a block ONLY while its status is ENTWURF; FINALE blocks are never modified, only reported on.
- Special notes (`*_SPECIAL_NOTE_*`) are persistent: install notes are append-only; version-dependent notes (e.g. "CLI commands require Joomla 5.1+") carry an implicit expiry and are removed once the version requirement is dropped — flag them in reports so they do not outlive their purpose.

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
- Test classes use namespaces mirroring the TESTED class's location, WITHOUT a Tests segment:
  unit tests live under BoldtWebservice\Component\BwPostman\Unit\<Mirror>, e.g. a test for
  src/.../Service/BwLoggerService.php in tests/unit/Service/ carries the namespace
  BoldtWebservice\Component\BwPostman\Unit\Service. A test for a Libraries class
  (e.g. Libraries/BwLogger.php) belongs in tests/unit/Libraries/ with namespace
  ...\Unit\Libraries. This is the established repo convention; do NOT invent a
  ...\Tests\Unit\... namespace.
- Unit tests require no Joomla installation: they run against the mocks and real
  service implementations loaded by tests/bootstrap.php (see its STEP comments). If a class
  you need is neither mocked nor loaded there (e.g. a missing PSR value class), extend the
  bootstrap in the same style as the existing STEP blocks instead of loading real
  Joomla core classes.
- Acceptance tests (Codeception) also live in `tests/` and require a running Joomla instance; run them only when explicitly asked, not as part of code-change verification
- **Acceptance ensemble** (escalated 23 Nov 2026, log restoration week):
  CLI fault-injection run in the FAST Joomla container, GUI fault-injection
  run performed manually by the maintainer, log proof via `tail` on the
  component log. The final acceptance seal belongs exclusively to the
  maintainer; the agent never reports "acceptance completed", it may only
  request it.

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
- **Class loading and initialization: inventory before change** (escalated
  23 Nov 2026). Before any change to a class loading mechanism or
  initialization: inventory of ALL loading sites and lifecycle contexts
  (install, update, uninstall, GUI, CLI) across the whole package, presented
  as a table (location, mechanism, path, context). A `require_once` guards
  one path, not a class: two physical copies of a class in one process are
  a fatal error, and only the lifecycle inventory reveals the second loading
  site. A solution counts as understood only with a complete inventory.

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

Sweeps and scope:

- When a task says "everywhere", "all occurrences", "project-wide", the
  scope is ALL maintained content of the repository: the source folders
  (`src/`, `tests/`, `cypress/`, `docs/`, `build/`) AND files directly at
  the repo root, because maintained files live there, too (e.g. LICENSE.txt,
  AGENTS.md). Verify with a repo-wide search (`grep -rn` from the root),
  never a hand-picked window of files. Choosing your own smaller scope is
  a defect, even if every single fix inside that window is correct.
- OUT of scope for sweeps, always: `reports/` (evidence and history — never
  rewrite them), `logs/`, `tmp/`, and generated/dependency folders
  (`node_modules/`, `vendor/`, `.tx/`).
- The follow-up check (e.g. the grep that must return empty afterwards) is
  PART OF the task, not optional polish; include its output in the evidence.
- IDE inspection findings supplied by the maintainer (file + line + message)
  are review items, not noise or opinions. Work through them point by point
  and show the corrected spot for each.

## Research and assumptions

- Research ONLY against the supported versions: Joomla 5 and 6. Primary sources:
  api.joomla.org and manual.joomla.org (always the latest version), and the
  Joomla CMS repository (branches for 5.x / 6.x).
- Explicitly disregard sources targeting Joomla 1–4: old StackOverflow answers,
  extension tutorials, blog posts, and books. If a source does not state
  the Joomla version it was written for, treat it as outdated until verified.
- Every API fact must be verified against Joomla 5 or 6 before it is used in
  code. "It worked in Joomla 3/4" is not evidence.
- Never fill gaps with assumptions. If behavior, signature, file location, or
  parameter usage is not verified, say so explicitly and ask — do not guess and
  do not copy a pattern from an old example.

### Local Joomla CMS sources

- Local unpacked copies of the Joomla CMS sources live under
  `/home/container-files/j<version>/` (one folder per Joomla version,
  e.g. `j621`, `j5411`). Use these for source-level verification of
  Joomla APIs. Do not run host-wide searches (`find` over `/home`,
  `/srv`, `/var/www`, ...) to locate Joomla sources.
- The symlinks `/home/container-files/j6current` and
  `/home/container-files/j5previous` in the same directory point to
  the newest installed Joomla 6 and Joomla 5 versions. They move
  whenever the maintainer updates Joomla: always resolve them at read
  time and state in your report which version you actually read from.
  Never hardcode the version numbers.
- The extracted full/update packages under `/Support` (NFS share) are
  not for agent use.
- These paths are outside this repository, so every read there requires
  a separate user approval. That is expected; go to these paths directly
  instead of searching around.

## Protected files

The following files are stable and battle-tested. NEVER modify them without an
explicit request, and never "modernize", reorder, reformat, or restructure them
as a side effect of another task:

- The extension manifest (`com_bwpostman.xml`) — has worked unchanged since
  Joomla 4; changes here affect installation and updates of every existing
  installation.

## Shell commands: readability

Commands you present for approval or execution are read by a human, not only
run by a machine. Make them easy to read and verify:

- Break long commands into multiple lines with `\` line continuation.
- ALWAYS break BEFORE combining operators (`&&`, `||`, `;`), no matter how
  short the command is, so each logical step stands on its own line.
- Do not prefix commands with `cd <project root> &&` when the session already
  runs in the project folder; run the command directly.
- Long argument lists: group related arguments one per line or per block
  (e.g. one line per file, or paths together, flags together).
- When a command sequence has distinct steps, precede each step with a short
  comment line (a comment must NEVER sit inside a `\` continuation — it would
  break the command) saying what the step does and why.
- NEVER chain destructive operations (`reset --hard`, `tag -d`, `rm -rf`)
  together with unrelated steps in one line; keep each destructive step as its
  own, commented step so the human can review exactly what will be destroyed.
- Do not abbreviate just to keep a command short — clarity beats brevity.

Example — instead of:

    cd /home/romana/PhpstormProjects/BwPostman_J4 && git reset --hard HEAD~1 && git tag -d Build1260 2>/dev/null; echo "Reset durchgeführt"

write:

    cd /home/romana/PhpstormProjects/BwPostman_J4 \
        && git reset --hard HEAD~1 \
        && git tag -d Build1260

    # Discards the last commit including the working tree and removes the
    # obsolete build tag.

    echo "Reset durchgeführt"

## Git conventions

- **Git discipline** (escalated 23 Nov 2026, log restoration week): commits,
  tags, and history changes are made exclusively by the maintainer. No
  self-initiated commit, no `git reset`, no history rewriting without
  explicit approval. `git add -A` is forbidden; staging is done explicitly
  by path, only the files belonging to the current request.
- "Commits after date X" ALWAYS means after the END of day X: filter with
  `--since="<X+1 day> 00:00"` (e.g. "after 31.10.2026" → `--since="2026-11-01"`),
  never `--since=X`, which would include all of day X.
- Commit overviews ALWAYS include date AND time in ISO format
  (`YYYY-MM-DD HH:MM`), e.g. `--pretty=format:'%h %ci %s'` (or `%cd` with
  `--date=format-local:'%Y-%m-%d %H:%M'`). ISO dates are preferred over German
  date notation: clearer and sortable.
- Commit messages are in **English** (American English), like code comments:
  commit messages outlive their author and must remain readable when the
  project is handed over. German commit text is retired (existing history
  stays as-is and is never rewritten). This applies to the subject line AND
  the body.
- Git hooks are NEVER bypassed (`git commit --no-verify`, `--no-verify` on
  push, HOOK=false or similar) — not for convenience, not for time pressure.
  If a hook blocks and you believe the blocking condition is false, report the
  situation and wait for the maintainer's explicit instruction.

## Simplicity / over-engineering

- Use the simplest tool that solves the task. If an existing tool can produce
  the result directly (git, its diff/stat/format options, standard filters),
  NEVER write a helper script or parser around it.
- Author report/document content with your file-editing tools. Do NOT generate
  documents via shell `echo` pipelines, and never create helper scripts by
  piping heredocs into files (e.g. `cat > /tmp/x.sh << 'EOF'`).
- If a script is genuinely necessary, create it as a reviewable file in the
  scratch area `tmp/` (project root, git-ignored) — do not hide it in the
  system /tmp.
- Anything a bash script cannot do (understanding, summarizing, judging) is
  YOUR job, not the script's. Never put a placeholder where your own analysis
  belongs.

## Scratch area `tmp/`

- `tmp/` (project root, git-ignored) is YOUR scratch area: helper scripts,
  intermediate artifacts, extracted data. Creating and modifying files there
  needs no justification.
- Scripts in `tmp/` are auto-allowed ONLY if they are non-destructive: they
  may read repository files, and write exclusively inside `tmp/`, `reports/`,
  and `logs/`.
- ALWAYS ask for approval, no matter what: anything that writes, deletes, or
  modifies outside `tmp/`, `reports/`, `logs/`; every destructive operation
  (`rm`, `git reset --hard`, `git clean`, database access, installers); and
  every `git commit`/`git add`.
- Approval behavior itself is governed by the IDE client settings, not by
  this file: if the client still asks for writes inside `tmp/`, that is fine.

## Evidence

- Every change you claim is proven by REAL output: complete `git diff` /
  `git show` output for file changes, actual command output for runtime
  behavior. NEVER abbreviate diffs with placeholders like `// rest unchanged`
  or present a made-up diff for an existing file — if you cannot show the
  real diff, say so.
- A runtime claim ("the command works", "the plugin registers") requires the
  REAL execution output (e.g. the actual `list bwpostman` output from the
  container). A self-written script that pattern-matches source code is NOT
  a runtime proof; neither is an assertion without output.
- **`php -l` for EVERY changed PHP file is part of the delivery** (escalated
  23 Nov 2026). Evidence from the agent: actual `git diff` as text plus
  `php -l` per changed file. Review by the maintainer: IDE split view.
  Neither form replaces the other.
- **Joomla facts are verified against the original source code, never
  asserted from memory** (escalated 23 Nov 2026, observed: invented Joomla
  Log priority values). API signatures, constant VALUES, and class
  visibility are checked against the real source; cite it when quoting
  values. A "fact" without its source is an assumption and must be labeled
  as one.
- **Numbers reported as facts are taken literally from command output**
  (added 27 Nov 2026, decay series: a model miscounted 80 files as 81 and
  asserted the wrong sum as "consistent"). Counts and totals are produced
  by a command (e.g. `find ... | wc -l`), never by recounting by hand or
  by mental arithmetic over group subtotals. If you group a list, the
  group subtotals and the grand total must each come from real output.
- **Code claims in reports and summaries carry their evidence inline**
  (added 27 Nov 2026, decay series: plausible-looking but unverified line
  citations). Cite the file and line range you actually READ, verified with
  `grep -n` or equivalent. An unverified citation is a violation of this
  rule even when the surrounding statement is true; if you did not open
  the spot, say so instead of citing.
- Ad-hoc verification/check scripts belong in `tmp/` only: never committed,
  never left anywhere else in the repo tree, never presented as a substitute
  for the real thing.
- A claim of "done" requires MORE than your memory of having done it: show
  the real diff, the real output, or an empty follow-up grep AS PART OF the
  delivery. "Already correct" is a claim you must verify and show, not a
  shortcut.
- If a check cannot be performed with the tools at hand (e.g. phpcs and
  `php -l` cannot see unpaired symbols inside comments), the tool verdict
  "nothing found" is NOT a result. State the limitation in the report and ask
  the maintainer for the source of the finding (usually the IDE inspection
  list with file and line). A "not found" from an unsuitable tool is false,
  not negative.
- Before delivering, cross-check PAIRED artifacts against each other: a call
  site against the actual method/setter names of the trait or class it calls
  (e.g. a factory injection against the Aware trait it targets), a patch file
  against the content it claims to deliver, and the numbers in your report
  (test counts, assertion counts) against the real outputs you attach. A
  mismatched pair is a defect even when each half looks fine on its own.
- Never deliver empty or stub evidence: a zero-byte patch, a missing fixture,
  or a "trimmed" test output is no proof. Deliver the real, complete artifact
  or state plainly that it does not exist.
- Justifications must be verifiable: a technical claim in a comment, report,
  or justification ("X does not support Y") that is false or unverified is a
  defect of the delivery, even if the code change itself works. Check the
  claim against the real interface before writing it.
- Shared building blocks (base traits, base services with multiple consumers
  inside or OUTSIDE the repository, e.g. the Weg-B traits used via shims) are
  never modified as a side effect of another task. If you believe a shared
  change is needed, state it in the report and wait for an explicit decision.
- Every report ends with a final section titled `**Open questions for the
  product owner:**` (the title up to the colon rendered in bold, like other
  report headings); when there are none, the section contains exactly the
  word `none`.

## Working style

- **Read-only work inside the project root requires no confirmation and no
  question** (added 27 Nov 2026, decay series: a model asked for permission
  to read in 3 of 5 orders). Reading files, `grep`, `find`, `git log`,
  `git diff`, `git status`, and similar read-only commands are run directly,
  not announced or asked about. Ask ONLY before writing outside
  `tmp/`/`reports/`/`logs/`, before destructive operations, and before
  `git add`/`git commit` — see the approval rules in "Scratch area `tmp/`".
- **Four questions before every command and every proposal**
  (escalated 23 Nov 2026, log restoration week):
  1. Where does what I am invoking physically run?
  2. Where does the number or fact I am using come from?
  3. Is this asserted or evidenced?
  4. Who closes the acceptance? (Only the maintainer.)
- If the maintainer re-issues a task, ALWAYS actually run it again against the
  CURRENT requirements. NEVER declare an existing result sufficient without
  executing it anew or verifying every requirement of the current request;
  state explicitly what you verified and how. "Already done correctly" is not
  a substitute for doing it.
- After a denial or an interrupt (STOP button): do not silently continue or
  restart the plan. First RESTATE in one short paragraph where the work stands
  (what was done, what was next), then apply the correction the maintainer
  gave.
- Maintain your report PARALLEL to the work, not at the end: keep the current
  state and the open points in the report file at all times, so an interrupt
  (deny, STOP button, time limit) loses nothing. "The full report follows
  shortly" produced in the final minutes is a defect: a partial delivery
  without an up-to-date report is not accepted.
- If you don't know something, say so; if you still have questions, ask
- Ask relevant questions before starting a task if requirements are unclear
- Never repeat a solution approach that has already been refuted
- NEVER tag or push on your own initiative; never to GitHub or any other
  remote. Tagging and pushing happen ONLY on the maintainer's explicit
  instruction, as separate approval requests (tag first with its exact
  text, then the push) — details in the subfolder file `build/AGENTS.md`;
  that file is the lead rule for the flow.

## Docker/container development

Development directories are mounted into Docker containers (Joomla test
installation), so changes are immediately visible and manually testable. For
every file or directory you create in the repository:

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
- Exception `logs/` (project root, git-ignored): the directory belongs to the
  container web server user, owner `33`, group `users`, mode `2775` — the web
  server writes via the owner bits, the maintainer via the group bits. If this
  directory is missing, recreate it exactly like this BEFORE starting the
  containers, never let Docker create it.
- Newly created files and directories in the mounted web root (anything the
  web server must read): PHP runs as UID 33 (www-data) inside the container,
  and require operations have failed in practice when the owner was the
  IDE/agent user. New files get owner `33`, group `users`, mode `0664`; new
  directories get owner `33`, group `users`, mode `2775` (0775 + setgid) — the
  same shape as the `logs/` exception above. When you cannot `chown`
  (it requires root):
  1. Set mode and group yourself (a file created as `0600` is a defect).
  2. List EVERY new file and directory at the TOP of your report under
     "Ownership fix required", so the maintainer can chown them.
  3. Never run a runtime test before this is settled — a "Permission denied"
     page invalidates the test result.
- Longer outputs (overviews, analyses, commit reports — more than roughly 50
  lines) are NEVER dumped into the chat. Write the full output to
  `reports/<YYYY-MM-DD>/<topic>.md` (a subfolder per day, git-ignored) and give
  only a short summary in the chat. For a revision of an existing report, add
  a version suffix (`<topic>-v2.md`) in the SAME day folder — never silently
  overwrite, never write across day folders. The maintainer works on a COPY of
  the report file, so never modify a report file after writing it — write a
  new one instead.
- For change reviews covering MANY files, do NOT write one huge report.
  Write ONE report file per reviewed file into the day folder, named after the
  file path with `/` replaced by `--` and extension `.md` (e.g.
  `src--administrator--...--MaintenanceModel.md`). Each per-file report
  contains: your summary of what changed and why, the net diff, and the list
  of commits that touched the file. Add an `_index.md` with a table
  (file → short description → commit count) for navigation. In the chat: file
  count and at most the five largest changes, no full lists.
- Never make files world-writable (`0666`/`0777`) to "fix" an access problem;
  report it instead.

## Environments and infrastructure

- Environment names (maintainer's vocabulary, use THESE, do not invent others):
  **DEV** (development installations, current/previous), **FAST** (locally
  Jenkins-fed quick-test environment with Selenium/Xvfb/video; also the
  container where the agent runs CLI runtime proofs), **TEST** (clean
  installation environment for real installs without destruction risk),
  **PIPELINE** (controlled by the Jenkins master, independent test
  environments per suite).
- Browser acceptance tests (Selenium, Xvfb, video recording) belong to the
  Jenkins machinery — the QUICK tester as well as the PIPELINE testers. The
  agent NEVER operates them and never tries to reproduce them. CLI tests are
  designed headless and run in the FAST container.
- Compose files are named `compose.yml` (never `docker-compose.yml`);
  invoke them as `docker compose -f <path>/compose.yml`.
- Container state changes are NEVER made by the agent without explicit
  approval: no `docker compose down/stop`, no container removal or
  recreation, no writes through `docker exec`, and especially NO `docker cp`
  into a running container. Mounts are the only delivery path; `docker cp`
  creates invisible drift that dies at the next rebuild.
- Scoped exception: for the Docker playground environments "playground-acceptance" and "playground-install" see build/AGENTS.md.
- The container web root (`/var/www/html`) and many paths under it are BIND
  MOUNTS of host/repo directories. Writes inside the container land on the
  host (e.g. as www-data, UID 33) and are not container-private. Never "fix"
  files inside a container — fix them in the repo; the mount delivers.
- The repository is the single source of truth. Environments are reprovisioned
  by Ansible playbooks from repo sources (templates, variables), and the
  pipeline regenerates its state before using it. A change that exists only
  in a container, an IDE copy, or a generated file does not exist.

## Workflow

- Format every command that needs the maintainer's approval READABLY, because
  the maintainer can only judge what they can parse at the prompt: one logical
  action per line, line continuations instead of long one-liner `&&` chains,
  absolute paths instead of `cd` prefixes, and short comments decomposing
  complex parts (especially sed patterns vs. replacements). An unreadable
  approval request is a defect even when the command itself is correct.
- Approval requests to the maintainer must each be ONE complete, self-consistent
  step. Never split a single logical change (e.g. two edits that belong to the
  same migration in one file) across multiple approval requests.
- When the maintainer DENIES an approval request, STOP the entire remaining
  plan immediately and wait for corrected instructions. Never continue the
  queued plan unchanged after a denial.
- Project version numbers are NEVER invented or guessed. The current version
  and its predecessors live in the Ansible variables file
  `general_joomla_versions.yml` (on the maintainer's machine at
  `/home/romana/PhpstormProjects/SystemScripts/Ansible/general_vars/general_joomla_versions.yml`,
  mirrored at `/repositories/systemscripts/Ansible/general_vars/general_joomla_versions.yml`):
  read `bwpm_project_version` (released) and `bwpm_project_previous_version`
  from there. Deprecations name the real upcoming version; a removal target is
  the next major version, not a made-up one.
- When diagnosing a reported error, ALWAYS establish the trigger context first:
  where it occurs (Administrator, Site, module, plugin, CLI) and which action
  causes it. If the maintainer's report does not say, ASK — never assume a
  context, and never start root-cause analysis from your default assumption
  (e.g. the admin/Provider view).
- To inspect runtime state, do not ask the maintainer for debugger output.
  Instead add temporary logging (e.g. via the logger service or `\var_export()`)
  or write a small CLI test driver, let the maintainer run the manual test in the
  development installation, then read the output yourself. Remove the debug
  output once the issue is understood.
- Debug logs go to `logs/` at the project root (Joomla's default log path,
  bind-mounted into the container, git-ignored). Use the file
  `logs/bwpostman-debug.log` for temporary debug output; never write debug logs
  to any other location.
- Before committing, run the complete unit test suite (`tests/`), not only tests
  for files you touched. If tests fail for reasons outside your change, report it
  instead of silently skipping them.
- Present every approval request inside a fenced code block (` ``` `), so the
  line breaks survive the chat transport. An approval request that arrives
  as one long single line is unreadable and will be denied on format alone.
<!-- Sharpened 2026-11-19, maintainer-approved: coding style decisions (tabs, brackets, short types, acronyms), exception contract, phpcs ruleset section, evidence rules, sweep scope, hook bypass ban. -->
<!-- Sharpened 2026-11-20, maintainer-approved: interrupt-safe reporting, ownership rule for new files (33:users), paired-artifact cross-checks, shared building blocks protection, fenced code blocks for approvals. -->
<!-- Sharpened 2026-11-23, maintainer-approved: log restoration week escalations — priority items 6-8 (maintainer-only commits/acceptance seal, four questions, lifecycle inventory), acceptance ensemble in Testing, loading-site inventory in Context awareness, git discipline in Git conventions, php -l + IDE review + verified Joomla facts in Evidence. -->
<!-- Sharpened 2026-11-24, maintainer-approved: canary rule 9 — every RESPONSE starts with the CONFIRMED AGENTS.md line (was: report); response widens the prefix duty to every reply, not only reports. Wording per maintainer's manual repo edit ("starts", with canary annotation kept in the rule text); Vibe central copy synced to the repo wording — repo is the lead. -->
<!-- Sharpened 2026-11-27, maintainer-approved: decay-series findings — rule 9 prefix spelled out verbatim including the trailing period; Evidence: numbers literally from command output (no hand-counted totals); Evidence: citation duty (grep -n-verified line ranges, unverified citation is a violation); Working style: read-only commands in the project root run directly without asking. -->
<!-- Added 2026-11-28, maintainer-approved: section "Local Joomla CMS sources" (local source copies under /home/container-files/j<version>/, symlinks j6current/j5previous, /Support excluded). -->
