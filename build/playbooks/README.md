# Running the deployment pipeline

These playbooks are part of the deployment pipeline.

The pipeline runs in Jenkins. First of all Jenkins checks out the gitlab repository to the workspace defined in Jenkins.
Then thr following steps of the Jenkinsfile are executed.

## build_package.yml
This is the first step of the pipeline. Here the installation package is build.The first step is to inject the
current version number including the build number to the code.

Next step is to build packages of all parts of BwPostman, that means packages for the component, the modules and
the plugins.

Last step is to build the overall installation package of all these packages.

Naturally there is some work to do to get this main job done, which can be seen in the playbook.

### Variables needed

All variables are submitted by the Jenkinsfile.
 
* __project_base_dir__, normally the workspace of Jenkins
* __version_number__, the new/next version number of the project. This is really a variable
* __build__, submitted by Jenkins, running number for the current build/pipeline
* __mb4_support__, normally set to true

## insert_version_number.yml
Now I don't know if this playbook is ever used or if I've written this only for testing purpose…

## Do tests

This playbook has to
 
* start the tester VM at the __physical host__ where the VM should run (delegate_to…)
* start the webdriver at VM
* start the recording at VM
* do the tests at VM
* stop the recording at VM
* destroy the tester VM at the __physical host__ where the VM should run (delegate_to…)

### Variables needed

* __host_for_tester_vm__, the physical host where the VM should run, for now mostly localhost
* __log_path__, path for log files for (only important in case of problems concerning running webdriver or recording)
    * webdriver
    * recording
* __record_path__ path for recorded videos (very important for debugging)
* __test_src__, path where the tests reside, normally a sub folder of the workspace
* __test_suite__, the suite of tests to run (installation, lists, …), submitted by 
specific Jenkins job

I think, it would be best to hold log files and recorded videos at artifacts because they are 
produced and part of the current run. If I would do this really professional, I should archive 
these files, especially the videos, per build…

The test suites are collections of acceptance tests, where the collections are composed to spread the sum of acceptance 
tests to multiple VMs to reduce and balance runtime.

__Except installation and deinstallation tests all test suites need to import test data!__ 

# Withdraw test data
This playbook has to be used each change of month, because the test data contains values, which should match current and 
previous months.

There have to be some tasks:
* Ensure the test data of the used middleware are on initial state (rebase)
* Do backup of current backups with past month in name
  * Backup of the component as XML and zip
  * Dump of the database
* Do switch of the test data to new month
* Do backup of the component as XML and zip
* Do dump of the database
* Ensure, current dev middlewares are equipped with the new test data

All this has to be done for the current and previous Joomla! versions

## License

MIT/BSD

## Author Information

This playbook was created in 2018 by [Romana Boldt](https://www.boldt-webservice.de/).

---

# Playbooks reference (English documentation)

> **Maintenance note:** Whoever changes a playbook, role, task, template, or variable file updates this documentation in the same change.

All playbooks run against `hosts: localhost` with `connection: local`. Invocation uses the shared inventory:

```
ansible-playbook -i build/playbooks/inventory/hosts build/playbooks/<playbook>.yml --extra-vars '...'
```

The exact `--extra-vars` per pipeline stage are quoted below from `build/docker/templates/JenkinsfileContainer.j2`
(rendered to `JenkinsfileContainer` in the repository root by `build/docker/create-jenkinsfile.yml`); the CI
pipeline (Jenkins, PIPELINE) is the caller for those.

## Playbooks

| Playbook | Purpose | Dependencies | Called by / exact command |
|---|---|---|---|
| `build_package.yml` | First pipeline step: injects version/build number, builds all extension packages (component, modules, plugins) and the overall package | roles `romanabw.inject-current-build-variables`, `romanabw.build-jcomponent-package`, `romanabw.build-jmodule-package`, `romanabw.build-jplugin-package`, `romanabw.build-jpackage-package` (in `roles/`); `vars/vars.yml` | CI pipeline: `ansible-playbook -i ${WORKSPACE}/build/playbooks/inventory/hosts ${WORKSPACE}/build/playbooks/build_package.yml --extra-vars 'project_base_dir=${WORKSPACE} version_number=${BWPM_VERSION} build=${BUILD_NUMBER} mb4_support=true replace_vars=true'` |
| `build_package_only.yml` | Same package build without the surrounding pipeline steps | same package-build roles, `vars/vars.yml` | human / ad-hoc |
| `run-smoke-tests.yml` | Starts smoke test containers (db, webserver, tester) and runs the smoke suite against the current or previous Joomla version | `vars/codecept_paths.yml`, `vars/fast-test-vars.yml`, `vars/tester-test-vars.yml`, `vars/tests.yml`; templates `templates/bwpm-tester-fast.yml.j2`, `templates/codeception-fast.yml.j2`, `templates/acceptance-fast*.j2`, `templates/do-tests.sh.j2` | CI pipeline (current and previous): `ansible-playbook -i .../inventory/hosts .../run-smoke-tests.yml --extra-vars 'project_base_dir=${WORKSPACE} do_record=${DO_RECORD_SMOKE} ${VERSIONS_EXTRA_VAR_CURRENT}'` (and `_PREVIOUS`) |
| `run-cli-tests.yml` | Runs the CLI test suite `cli1` in the Fast containers; modeled on `run-acceptance-tests.yml` with its own subnet computation (the acceptance regexes would produce an invalid subnet for `cli1`) | same vars/templates family as smoke | CI pipeline (current and previous): `... run-cli-tests.yml --extra-vars 'project_base_dir=${WORKSPACE} test_suite=cli1 ${VERSIONS_EXTRA_VAR_CURRENT}'` (and `_PREVIOUS`) |
| `run-acceptance-tests.yml` | Starts acceptance test containers and runs one acceptance suite (`accept1`–`accept4`, `rights1`–`rights4`) per invocation, current and previous Joomla | `vars/codecept_paths.yml`, `vars/fast-test-vars.yml`, `vars/tester-test-vars.yml`, `vars/tests.yml`; templates as for smoke | CI pipeline: `... run-acceptance-tests.yml --extra-vars 'project_base_dir=${WORKSPACE} test_suite=<suite> do_record=${DO_RECORD_n} ${VERSIONS_EXTRA_VAR_CURRENT}'` (and `_PREVIOUS`) |
| `push-smoke-testers.yml` | Pushes the smoke test containers/images to the registry and copies misc files to the webserver | external role `romanabw.push-complete-infrastructure`, `vars/codecept_paths.yml`, `files/misc/` | CI pipeline: `... push-smoke-testers.yml --extra-vars '${VERSIONS_EXTRA_VAR_CURRENT}'` |
| `stop-smoke-tests.yml` | Removes all smoke test containers and the network | external role `romanabw.remove-complete-infrastructure` | CI pipeline: `... stop-smoke-tests.yml --extra-vars '${VERSIONS_EXTRA_VAR_CURRENT}'` |
| `remove-smoke-images.yml` | Removes smoke source and target images | external role `romanabw.remove-infrastructure-images` | CI pipeline: `... remove-smoke-images.yml --extra-vars 'test_suite=accept1 ${VERSIONS_EXTRA_VAR_CURRENT}'` |
| `stop-acceptance-tests.yml` | Removes acceptance test containers and network per suite | external role `romanabw.remove-complete-infrastructure` | CI pipeline: `... stop-acceptance-tests.yml --extra-vars 'test_suite=<suite> ${VERSIONS_EXTRA_VAR_CURRENT}'` |
| `remove-acceptance-images.yml` | Removes acceptance source images | external role `romanabw.remove-infrastructure-images` | CI pipeline: `... remove-acceptance-images.yml --extra-vars 'project_base_dir=${WORKSPACE} test_suite=accept1 ${VERSIONS_EXTRA_VAR_CURRENT}'` |
| `start-local-fast-withdraw.yml` | Prepares the monthly test-data withdraw on the local Fast environment: syncs playbook/docker var files to the repo, sets date vars for the previous month, includes previous-Joomla vars | `tasks/handle_date_vars.yml`, `tasks/include_previous_vars.yml`, `vars/general-withdraw-vars.yml`, `vars/current-withdraw-vars.yml`, `vars/previous-withdraw-vars.yml`, `../docker/vars/vars_previous_*.yml` | human (maintainer), monthly |
| `run-local-fast-withdraw.yml` | Executes the withdraw on local Fast (rebase middleware, run withdraw SQL, backups) | `tasks/rebase_middleware.yml`, `tasks/do_withdraw_testdata.yml`, `tasks/do_bwpostman_backups.yml`, `tasks/copy_existing_backups.yml`, `tasks/move_new_XML_backups.yml`, `tasks/move_new_ZIP_backups.yml` | human (maintainer), monthly |
| `prepare-tester.yml` / `prepare-tester4.yml` | Prepares the tester environment (artifacts paths, rebase command, failure file) before a test run; `prepare-tester4.yml` is the Joomla-4-era variant | `vars/tester-test-vars.yml`, `vars/codecept_paths.yml`, `vars/codecept_paths_J4.yml` | human / pipeline helper — unclear from the repository alone whether still called; treated as helper |
| `test-something.yml` | Distributes updated test data to the Dev middlewares for J6 and J5 (rebase) | `tasks/rebase_middleware.yml`, `tasks/include_previous_vars.yml`, `../docker/vars/vars_previous_*.yml` | human (ad-hoc) |
| `archive-pipeline-logs.yml` | Archives pipeline logs on the `server` host group | external roles `romanabw.get-pipeline-logs-folderlist`, `romanabw.pack-pipeline-logs` | human / Jenkins post-step (not referenced in `JenkinsfileContainer.j2`) |

## Roles

- `roles/romanabw.build-jcomponent-package`, `...-jmodule-package`, `...-jplugin-package`, `...-jpackage-package` — zip one extension part each (manifest list in `vars/vars.yml`).
- `roles/romanabw.inject-current-build-variables` — replaces `%%version_number%%` / `%%copyright_year%%` placeholders during package build.
- External roles (NOT in this repository, resolved via `roles_path` in `ansible.cfg` from `/repositories/systemscripts/Ansible/roles/roles`): `romanabw.push-complete-infrastructure`, `romanabw.remove-complete-infrastructure`, `romanabw.remove-infrastructure-images`, `romanabw.get-pipeline-logs-folderlist`, `romanabw.pack-pipeline-logs`.

## Test data and fixtures in this directory

- `files/joomla4/withdraw_testdata.sql` (plus `withdraw_testdata_back.sql`) — SQL for the monthly test-data withdraw; copied by `tasks/do_withdraw_testdata.yml` to `/home/container-files/artifacts/withdraw_testdata.sql` and piped into the Fast database via `sql_withdraw_command`.
- `vars/general-withdraw-vars.yml`, `vars/current-withdraw-vars.yml`, `vars/previous-withdraw-vars.yml` — withdraw/test-run variables (DB credentials `tester`/`barbamama`/`joomlatest`, rebase and withdraw commands against `build/docker/fast` and `build/docker/fast-previous`, `additional_rebase_paths: dev/J<x>x`). Note: `build/docker/dev/` itself is a generated, git-ignored artifact tree (`.gitignore:51`); these vars only reference the path where `tasks/rebase_middleware.yml` starts the Dev middleware to rebase its DB.
- `vars/tester-image-base.yml` (generated by `build/docker/create-current-test.yml`), `vars/tester-image-vars.yml`, `vars/tester-test-vars.yml`, `vars/fast-test-vars.yml`, `vars/fast-test-vars-previous.yml`, `vars/codecept_paths*.yml`, `vars/tests.yml` — tester image tags, container IPs, Codeception paths, suite lists.
- `vars/vault.yml` — Ansible-Vault encrypted secrets (vault password file configured in `ansible.cfg`).
- `vars/vars.yml` — package build variables; points `test_data_path` at `/repositories/BwPostman4/tests/data` (the Codeception data lives in the repo under `tests/_data`).

### Source chains for the test-data artifacts (traced across files)

- **Withdraw SQL:** tracked source `files/joomla4/withdraw_testdata.sql` → copied by `tasks/do_withdraw_testdata.yml` to `/home/container-files/artifacts/withdraw_testdata.sql` → piped into the Fast DB via `sql_withdraw_command` (defined in `vars/current-withdraw-vars.yml` / `vars/previous-withdraw-vars.yml`).
- **DB dumps / rebase:** dumps live under `artifacts_base` = `/home/container-files/artifacts/default` (`vars/general-withdraw-vars.yml`); `build/docker/create-*-fast.yml` copies `bwpm_dump_previous` to `bwpm_dump_current`; `tasks/rebase_middleware.yml` imports `{{ artifacts_path }}/backups/{{ project_name }}.sql`; `tasks/copy_existing_backups.yml` archives dumps and XML/ZIP backups with a year-month suffix.
- **BwPostman table backups (XML/ZIP):** produced at runtime by the BwPostman backup function in the tester container into `{{ backup_dir }}/output` (the tester compose renders `build/docker/fast/bwpm-tester-fast-withdraw.yml` from `templates/bwpm-tester-fast.yml.j2` via `tasks/prepare_tests.yml`; `tasks/do_bwpostman_backups.yml` runs it) → `tasks/move_new_XML_backups.yml` / `tasks/move_new_ZIP_backups.yml` move them to `repo_data_dir` = `/repositories/artifacts/bwpostman4/data` as `BwPostman_<version>_Tables.xml[.zip]`. The `backup_tables/` folders under `build/docker/dev/J<x>x/` are only a bind-mount target (`build/docker/templates/compose-ide.yml.j2:96-97`) for that runtime output — generated, not a source.
- **Seed users/groups:** the tracked source is `build/docker/files/adjustdb_bwpm.php` (embedded SQL, run by `build/docker/files/docker-entrypoint_config.sh`); the `*.sql` files under `build/docker/dev/J52x/files/` are unreferenced leftovers inside the ignored tree.

## Legacy (VM era, kept for reference, no role in the Docker build)

- `pipeline2_obsolete/` — old pipeline-2 variables with VM paths (`/vms/dockers`, `/vhosts/dev`).
- `start-local-fast-withdraw_old.yml` — previous withdraw variant.
- `templates/bwpm-tester-fast-J4_obsolete.yml.j2`, `...-J5_obsolete.yml.j2`, `...-J6_obsolete.yml.j2` — per-Joomla tester templates, replaced by `templates/bwpm-tester-fast.yml.j2`.
- `templates/compose-tester.yml.j2`, `templates/compose-tester4.yml.j2` — old tester compose templates (the active one is rendered from `bwpm-tester-fast.yml.j2`).
- `README.md` section "Do tests" describes starting tester VMs on a physical host; current runs use Docker containers (`ansible_connection=docker` in `inventory/hosts`).

## Playground create playbooks

The playground create playbooks (`create-playground-acceptance.yml`, `create-playground-install.yml`)
live in `build/docker/playground/` together with their tester vars (`vars/playground-acceptance-test-vars.yml`
current, `vars/playground-acceptance-test-vars-previous.yml` previous); they render the playground
environments under `/local_data/vibe_playground/` and pull images, never start containers. They are imported
by `build/docker/create-current.yml` and `create-previous.yml` after the push step. Purpose, layout, sync
and reset commands are documented in `build/docker/playground/README.md`; the agent operation scope is
defined in `build/AGENTS.md`.

