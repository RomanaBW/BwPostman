# Welche Container verwenden welche Images und Volumes?


| Wer            | verwendet        | baut      | Volumes?                                                                                                     |
|----------------|------------------|-----------|--------------------------------------------------------------------------------------------------------------|
| Smoke          | bwpm-configured- | bwpm_enh_ | (eher nicht)                                                                                                 |
| Acceptance ff. | bwpm_enh_        |           | sicher nicht                                                                                                 |
| Dev            | bwpm-configured- |           | bwpm_dev_current_db                                                                                          |
|                |                  |           | externe Konfiguration /home/romana/PhpstormProjects/BwPostman_J4/build/docker/dev/J62x/configuration.php     |
|                |                  |           | und viele andere,bindet BwPostman aus der IDE ein                                                            |
| Test           | bwpm-configured- |           | bwpm_test_db_62                                                                                              |
|                |                  |           | bwpm-test-joomla_62                                                                                          |
|                |                  |           | externe Konfiguration /home/romana/PhpstormProjects/BwPostman_J4/build/docker/test_current/configuration.php |
|                |                  |           | externe Logs home/romana/PhpstormProjects/BwPostman_J4/build/docker/test_current/logs/bwpostman              |
| Fast           | bwpm_enh_        |           | bwpm_fast_current_db                                                                                         |
|                |                  |           | /home/container-files/j6current                                                                              |
|                |                  |           | externe Konfiguration /home/romana/PhpstormProjects/BwPostman_J4/build/docker/dev/J62x/configuration.php     |
|                |                  |           | und viele andere,bindet BwPostman aus der IDE ein                                                            |

## bwpm-configured-
Diese Images werden durch die Playbooks create-current.yml und create-previous.yml erzeugt.

Diese Playbooks werden üblicherweise dann laufen gelassen, wenn eine neue Version von Joomla veröffentlicht wurde oder
es eine neue Version von BwPostman gibt. Sie sind jeweils ein Sammel-Playbook, das die einzelnen Playbooks in der nötigen 
Reihenfolge ausführt. Die einzelnen Playbooks wiederum führen die erforderlichen Schritte für die Erstellung 
der diversen Test-Umgebungen durch. Wichtig sind hier vor allem die Compose-Dateien, die die Umgebungen konfigurieren.

## bwpm_enh_
Diese Images werden tatsächlich nur durch die Pipeline erzeugt. Bevor sie verwendet werden können, muss also die Pipeline 
einmal ausgeführt werden und Smoke muss grün sein.

---

# Playbooks and build assets (English documentation)

> **Maintenance note:** Whoever changes a playbook, template, or variable file updates this documentation in the same change.

The following sections describe the Docker build assets in this directory. The table at the top of this file
(which environment uses which images and volumes) is the authoritative reference for that topic and is not repeated here.

## Playbooks

All playbooks in this directory run against `hosts: localhost` with `connection: local`; no inventory is needed.
The usual invocation from this directory is `ansible-playbook <playbook>.yml`.

### Aggregator playbooks

| Playbook | Purpose | Dependencies | Called by |
|---|---|---|---|
| `0-synchronize-to-repositories.yml` | Copies `build/` to `/repositories/BwPostman4/build/` so the playbooks there are up to date | none | imported as first entry by both aggregators |
| `create-current.yml` | Aggregator for the current Joomla version: runs config → push → dev → fast → jenkinsfile → test in order | imports `0-synchronize-to-repositories.yml`, `create-current-config.yml`, `create-current-push.yml`, `create-current-dev.yml`, `create-current-fast.yml`, `create-jenkinsfile.yml`, `create-current-test.yml` | human (maintainer), typically when a new Joomla or BwPostman version is released: `ansible-playbook create-current.yml` |
| `create-previous.yml` | Same aggregator for the previous Joomla version | imports the `create-previous-*` counterparts and `0-synchronize-to-repositories.yml` | human (maintainer): `ansible-playbook create-previous.yml` |

No cron job calls these playbooks; there is no automated caller in the repository.

### Per-step playbooks

Each step playbook is invoked by its aggregator (`create-current.yml` / `create-previous.yml`), not directly by CI.

| Playbook | Purpose | Templates used | Variable files loaded |
|---|---|---|---|
| `create-current-config.yml` / `create-previous-config.yml` | Builds and commits the base images `bwpm-base-files` / `bwpm-base-tables` in `config-current/` / `config-previous/` (renders compose + Dockerfile + Joomla configuration, starts the middleware, runs `commit-bwpm-base-configured-images.sh`, shuts down) | `templates/compose-config.yml.j2`, `templates/Dockerfile-config.j2`, `templates/configuration.php.j2`, `templates/commit-bwpm-base-configured-images.sh.j2`; copies `files/docker-entrypoint_config.sh` and `files/{adjustdb_bwpm.php,boldt-webservice.png,boldt-webservice-text.png}` | `/repositories/systemscripts/Ansible/general_vars/general_bw_vault.yml`, `.../general_joomla_versions.yml`, `vars/vars_current_config.yml` (or `vars_previous_config.yml`), `vars/vars_current.yml` (or `vars_previous.yml`), `vars/vars_versions.yml` |
| `create-current-push.yml` / `create-previous-push.yml` | Renders the push middleware into `push-current/` / `push-previous/`, pushes `bwpm-configured-files/-tables` to registry `universe3:5000`, then removes the local images | `templates/compose-push.yml.j2`, `templates/Dockerfile-push.j2`, `templates/configuration.php.j2`, `templates/push-bwpm-configured-images.sh.j2` | same chain with `vars/vars_current_push.yml` / `vars_previous_push.yml` |
| `create-current-dev.yml` / `create-previous-dev.yml` | Renders the Dev environment compose file and Joomla configuration into `dev/J<Sub>x/` (per Joomla minor version) | `templates/compose-ide.yml.j2`, `templates/configuration.php.j2` | same chain with `vars/vars_current_dev.yml` / `vars_previous_dev.yml` |
| `create-current-fast.yml` / `create-previous-fast.yml` | Renders the Fast environment into `fast/` / `fast-previous/`; copies the current DB dump from `bwpm_dump_basepath` into place first | `templates/compose-fast.yml.j2`, `templates/configuration.php.j2` | same chain with `vars/vars_current_fast.yml` / `vars_previous_fast.yml` |
| `create-current-test.yml` / `create-previous-test.yml` | Renders the Test environment into `test_current/` / `test_previous/`; also renders `templates/tester-image-base.yml.j2` to `../playbooks/vars/tester-image-base.yml` (generated!) | `templates/compose-test.yml.j2`, `templates/Dockerfile_test.j2`, `templates/configuration_test.php.j2`, `templates/tester-image-base.yml.j2` | `vars/vars_current.yml`, `vars/vars_current_test.yml` (or previous counterparts), `vars/vars_versions.yml` |
| `create-jenkinsfile.yml` | Renders `templates/JenkinsfileContainer.j2` to `JenkinsfileContainer` in the repository root; the rendered file is what the CI pipeline (Jenkins, PIPELINE) actually executes | `templates/JenkinsfileContainer.j2` | `general_joomla_versions.yml`, `vars/vars_current_config.yml`, `vars/vars_current.yml`, `vars/vars_versions.yml` |

## Image building blocks

| Directory | Contents | Purpose |
|---|---|---|
| `apache/` | `Dockerfile71`, `Dockerfile73`, `Dockerfile.org`, `docker-php-ext-*`, `apache2-foreground`, `data/config/` (apache2, php.ini, vhost) | Customized official PHP/Apache images used as the base of the web images |
| `debian_base/` | `Dockerfile`, `DockerfilePhp`, `DockerfileMySQL`, `DockerfileMaria`, `DockerfileTester`, `DockerfileHeadless`, `DockerfileChromium`, `DockerfileAccept`, `data/*.sh`, `data/config/`, `data/scripts/start.sh` | Base images: PHP, MySQL/MariaDB, Selenium testers (Chromium, headless, video recording); install scripts for composer, xdebug, uopz, test tools |
| `mysqldb/` | `Dockerfile`, `DockerfileMaria`, `data/my.cnf` | Database images |
| `files/` | `db_password.txt`, `db_root_password.txt`, `j_root_password.txt`, `docker-entrypoint_config.sh`, `adjustdb_bwpm.php`, logos | Secrets and payload copied into `config-current/` / `config-previous/` by the config playbooks; the DB container reads the passwords via `MARIADB_*_PASSWORD_FILE` secrets, `adjustdb_bwpm.php` adjusts the DB after Joomla installation |

## Generated target directories (do NOT edit, not in version control)

These directories are rendered by the playbooks above and are regenerated at every Joomla/BwPostman version
change; hand edits are lost. Edit the template in `templates/` instead. They are also git-ignored
(`.gitignore` lines 51–54: `/build/docker/dev/`, `/build/docker/fast*/`, `/build/docker/test*/`,
`/build/docker/config*/`) — nothing inside them is a source file.

| Directory | Generated by |
|---|---|
| `config-current/`, `config-previous/` | `create-*-config.yml` |
| `push-current/`, `push-previous/` | `create-*-push.yml` |
| `dev/J44x/` … `dev/J62x/` | `create-*-dev.yml` renders `compose.yml` + `configuration.php` per Joomla minor version; everything else in these folders (SQL files, `backup_tables/`, `cache/`, `logs/`) is runtime output or manually placed leftovers, not produced by any tracked playbook |
| `fast/`, `fast-previous/` | `create-*-fast.yml` (plus `fast/bwpm-tester-fast-withdraw.yml`, rendered by `build/playbooks/tasks/prepare_tests.yml`) |
| `test_current/`, `test_previous/` | `create-*-test.yml` |

## Variable files (`vars/`)

| File | Holds |
|---|---|
| `vars_versions.yml` | Project version (`bwpm_project_version`), Joomla current/previous and PHP versions (from the external `general_joomla_versions.yml`), webroot names |
| `vars_current.yml` / `vars_previous.yml` | General values: xdebug client host/port/IDE key, maintainer, dump path |
| `vars_{current,previous}_{config,push,dev,fast,test}.yml` | Per environment and version stand: network name, subnet, container IPs, exposed ports, image tags, volumes, target path (`bwpm_base_path`) |

**Adding a new environment:** create a new `vars/vars_<stand>_<environment>.yml` (own subnet, IPs, ports, image tags,
`bwpm_base_path`), a new `create-<stand>-<environment>.yml` modeled on `create-current-fast.yml` (same `vars_files`
chain, matching `templates/compose-*.j2`), and add the import to the aggregator `create-<stand>.yml`.

## Test data: sources and generated artifacts

The whole `dev/` tree is a generated artifact (git-ignored, see above) — nothing under it is a source.
The actual sources of the test data and the chains that produce the artifacts are:

- **Seed users/groups (the real source is tracked, in this directory):** `files/adjustdb_bwpm.php` embeds the
  SQL ("Add users", "Add users to groups", "Add token for cron user") and is run at container start by
  `files/docker-entrypoint_config.sh`. Chain: `create-*-config.yml` copies it into `config-*/` →
  `templates/Dockerfile-config.j2` bakes it into the image at `/usr/src/files/adjustdb_bwpm.php` →
  `templates/compose-config.yml.j2` mounts it → entrypoint executes it. The `dev/J52x/files/*.sql` files
  visible in a Dev checkout are NOT referenced by any tracked playbook, task, or template (the only
  reference anywhere is a commented-out `sql_additional_files` entry in
  `build/playbooks/vars/tester-test-vars.yml`); they are manually placed leftovers inside the ignored
  tree, not a source location.
- **Table backups (`dev/J62x/backup_tables/`):** runtime output. `templates/compose-ide.yml.j2:96-97`
  mounts `{{ bwpm_base_path }}/backup_tables` to `/var/www/html/images/com_bwpostman/backup_tables`, where the
  BwPostman backup function writes. The canonical source of the table backups is outside this repository:
  `repo_data_dir` = `/repositories/artifacts/bwpostman4/data` (`build/playbooks/vars/general-withdraw-vars.yml`),
  holding `BwPostman_<version>_Tables.xml[.zip]`, moved there by `build/playbooks/tasks/move_new_XML_backups.yml`
  and `move_new_ZIP_backups.yml` from the tester's `{{ backup_dir }}/output`, and archived monthly by
  `build/playbooks/tasks/copy_existing_backups.yml`.
- **Database dumps:** produced under `bwpm_dump_basepath` = `/home/container-files/artifacts/default`
  (`vars/vars_current_fast.yml:26-27`, `vars/vars_previous_fast.yml:26-27`) as
  `<project>/backups/<project>.sql`; `create-*-fast.yml` copies `bwpm_dump_previous` to `bwpm_dump_current`,
  and `build/playbooks/tasks/rebase_middleware.yml` re-imports `{{ artifacts_path }}/backups/{{ project_name }}.sql`
  into a middleware DB.
- **Withdraw SQL (tracked source):** `build/playbooks/files/joomla4/withdraw_testdata.sql`, copied by
  `build/playbooks/tasks/do_withdraw_testdata.yml` to `/home/container-files/artifacts/withdraw_testdata.sql`.
- **Codeception fixtures (tracked):** `tests/_data/` (e.g. `import_demo.xml`, `import_demo.csv`, newsletter
  samples); pipeline paths point at `/repositories/BwPostman4/tests/data` (`build/playbooks/vars/vars.yml`)
  and `/repositories/artifacts/bwpostman4/data` (`build/playbooks/vars/codecept_paths.yml`).

## Playgrounds

`playground/` holds two on-demand playground environments (playground-acceptance, playground-install)
with their own create playbooks (`playground/create-playground-*.yml`, imported by `create-current.yml` /
`create-previous.yml` after the push step), tester vars (`playground/vars/`) and entry-point template
(`playground/templates/`); the compose templates stay in `templates/compose-playground-*.j2` and the
environment vars in `vars/playground-*.yml`. Rendered output goes to `/local_data/vibe_playground/`.
Purpose, layout, sync and reset commands are documented in `playground/README.md`; the agent operation
scope is defined in `build/AGENTS.md`.
