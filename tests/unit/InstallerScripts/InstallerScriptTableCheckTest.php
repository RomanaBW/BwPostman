<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit test: install() and update() of BOTH installer scripts
 * (src/administrator/components/com_bwpostman/install.bwpostman.php and
 * src/pkg_script.php) must run the check and repair tables routine on the
 * api and cli clients, because those clients never reach the maintenance
 * GUI post update flow. The check must be error isolated (never abort the
 * install/update, errors logged via the BwLoggerService) and must not leak
 * echo output into the api response or cli stream. The web clients (site,
 * administrator) must NOT run the check in the script, their check comes
 * with the existing post update flow.
 *
 * @version %%version_number%%
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENSE.txt
 */

namespace BoldtWebservice\Component\BwPostman\Unit\InstallerScripts;

use BoldtWebservice\Component\BwPostman\Tests\Unit\Mocks\TableCheckFakeComponent;
use BoldtWebservice\Component\BwPostman\Tests\Unit\Mocks\TableCheckSpyModel;
use Joomla\CMS\Application\AdministratorApplication;
use Joomla\CMS\Application\ApiApplication;
use Joomla\CMS\Application\ConsoleApplication;
use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Installer\Installer;
use Joomla\CMS\Installer\InstallerAdapter;
use PHPUnit\Framework\TestCase;

/**
 * Pins the post install/update table check of both installer scripts.
 *
 * @since %%version_number%%
 */
class InstallerScriptTableCheckTest extends TestCase
{
	/**
	 * Load the real installer script classes once per test.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	protected function setUp(): void
	{
		parent::setUp();

		require_once BWPOSTMAN_PROJECT_ROOT . '/src/administrator/components/com_bwpostman/install.bwpostman.php';
		require_once BWPOSTMAN_PROJECT_ROOT . '/src/pkg_script.php';
	}

	/**
	 * Reset the mocked active application so no state leaks into other tests.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	protected function tearDown(): void
	{
		Factory::$application = null;

		parent::tearDown();
	}

	/**
	 * Both installer scripts with their install/update entry points.
	 *
	 * @return  array
	 *
	 * @since   %%version_number%%
	 */
	public function provideScriptsAndActions(): array
	{
		return [
			'component install'  => ['component', 'install'],
			'component update'   => ['component', 'update'],
			'package install'    => ['package', 'install'],
			'package update'     => ['package', 'update'],
		];
	}

	/**
	 * Activate the mocked application for the given client.
	 *
	 * @param   string  $client  One of api|cli|site|admin
	 *
	 * @return  object  The activated application mock
	 *
	 * @since   %%version_number%%
	 */
	private function activateClient(string $client): object
	{
		switch ($client)
		{
			case 'api':
				Factory::$application = new ApiApplication();
				break;
			case 'cli':
				Factory::$application = new ConsoleApplication();
				break;
			case 'site':
				Factory::$application = new SiteApplication();
				break;
			case 'admin':
				Factory::$application = new AdministratorApplication();
				break;
			default:
				$this->fail('Unknown client: ' . $client);
		}

		return Factory::$application;
	}

	/**
	 * Attach the spy model as booted component to the active application.
	 *
	 * @param   object  $app   The active application mock
	 * @param   object  $spy   The spy model
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	private function attachSpy(object $app, object $spy): void
	{
		$app->bootedComponent = new TableCheckFakeComponent($spy);
	}

	/**
	 * Create the script instance for the given script key.
	 *
	 * @param   string  $script  component|package
	 *
	 * @return  object
	 *
	 * @since   %%version_number%%
	 */
	private function createScript(string $script): object
	{
		return $script === 'component'
			? new \com_bwpostmanInstallerScript()
			: new \Pkg_BwPostmanInstallerScript();
	}

	/**
	 * Build the mocked installer adapter the package script receives.
	 *
	 * @return  InstallerAdapter
	 *
	 * @since   %%version_number%%
	 */
	private function createInstallerAdapter(): InstallerAdapter
	{
		$manifest = new \SimpleXMLElement('<extension><version>4.4.1</version></extension>');

		return new InstallerAdapter(new Installer($manifest));
	}

	/**
	 * Invoke install() or update() on the script and return the captured output.
	 *
	 * @param   object  $script  The script instance
	 * @param   string  $scriptKey  component|package
	 * @param   string  $action  install|update
	 *
	 * @return  string
	 *
	 * @since   %%version_number%%
	 */
	private function runAction(object $script, string $scriptKey, string $action): string
	{
		$output = '';

		ob_start();
		try
		{
			if ($scriptKey === 'component')
			{
				$script->{$action}();
			}
			else
			{
				$script->{$action}($this->createInstallerAdapter());
			}
		}
		finally
		{
			$output = ob_get_clean();
		}

		return $output;
	}

	/**
	 * install() and update() of both installer scripts must run the check and
	 * repair tables routine (the neutral maintenance model methods) when the
	 * api or cli client is active.
	 *
	 * @param   string  $scriptKey  component|package
	 * @param   string  $action     install|update
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 *
	 * @dataProvider provideScriptsAndActions
	 */
	public function testTableCheckRunsOnInstallAndUpdateForNonWebClients(string $scriptKey, string $action): void
	{
		foreach (['api', 'cli'] as $client)
		{
			$app = $this->activateClient($client);
			$spy = new TableCheckSpyModel();
			$this->attachSpy($app, $spy);

			$script = $this->createScript($scriptKey);
			$this->runAction($script, $scriptKey, $action);

			// Exact ordered call set: step0 (XML backup of the tables) runs before
			// the restore point bracket, the bracket wraps the chain
			$this->assertSame(
				[
					'saveTablesNeutral',
					'createRestorePointNeutral',
					'getNeededTablesNeutral',
					'getTableNamesFromDBNeutral',
					'checkTableNamesNeutral',
					'checkTableColumnsNeutral',
					'checkAssetIdNeutral',
					'checkAssetParentIdNeutral',
					'checkUserIdsNeutral',
					'deleteRestorePointNeutral',
				],
				$spy->calls,
				$scriptKey . ' ' . $action . '() with the ' . $client . ' client must run step0 (saveTablesNeutral) before the restore point bracket around the whole chain, in this order'
			);
		}
	}

	/**
	 * createRestorePointNeutral returns ok=false: the whole check aborts
	 * (GUI precedent: tCheck step1, BwException 1300) — no chain method runs,
	 * no delete runs, the error is logged through the logger service, and
	 * install()/update() complete without exception.
	 *
	 * @param   string  $scriptKey  component|package
	 * @param   string  $action     install|update
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 *
	 * @dataProvider provideScriptsAndActions
	 */
	public function testCreateRestorePointFailureAbortsWholeCheck(string $scriptKey, string $action): void
	{
		foreach (['api', 'cli'] as $client)
		{
			$app = $this->activateClient($client);
			$spy = new TableCheckSpyModel();
			$spy->createRestorePointResult = ['ok' => false, 'message' => 'cannot create restore point'];
			$this->attachSpy($app, $spy);

			$script = $this->createScript($scriptKey);

			// Must not throw: the abort is isolated from the install/update
			$output = $this->runAction($script, $scriptKey, $action);

			$this->assertSame(
				['saveTablesNeutral', 'createRestorePointNeutral'],
				$spy->calls,
				$scriptKey . ' ' . $action . '() with the ' . $client . ' client must run step0 and then no chain method and no delete when the restore point fails'
			);

			$errorEntries = array_filter(
				$spy->logger->entries,
				static fn (array $entry): bool => $entry['type'] === 'error'
			);

			$this->assertNotEmpty($errorEntries, 'the failed restore point must be logged as error');
			$this->assertStringContainsString(
				'cannot create restore point',
				(string) reset($errorEntries)['message']
			);
			$this->assertStringNotContainsString('com_bwp_install', $output);
		}
	}

	/**
	 * The chain throws: deleteRestorePointNeutral must NOT run and no
	 * auto-restore happens (GUI parity); the error and a hint that a restore
	 * point (*_tmp tables) still exists are logged, and the scripts complete.
	 *
	 * @param   string  $scriptKey  component|package
	 * @param   string  $action     install|update
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 *
	 * @dataProvider provideScriptsAndActions
	 */
	public function testChainThrowKeepsRestorePointAndLogsHint(string $scriptKey, string $action): void
	{
		foreach (['api', 'cli'] as $client)
		{
			$app = $this->activateClient($client);
			$spy = new TableCheckSpyModel();
			$spy->throwIn = 'checkTableColumnsNeutral';
			$this->attachSpy($app, $spy);

			$script = $this->createScript($scriptKey);

			// Must not throw: the chain error is isolated from the install/update
			$this->runAction($script, $scriptKey, $action);

			$this->assertContains('createRestorePointNeutral', $spy->calls);
			$this->assertNotContains(
				'deleteRestorePointNeutral',
				$spy->calls,
				$scriptKey . ' ' . $action . '() with the ' . $client . ' client must not delete the restore point after a chain failure'
			);

			$messages = array_map(static fn (array $entry): string => (string) $entry['message'], $spy->logger->entries);

			$this->assertTrue(
				(bool) array_filter($messages, static fn (string $m): bool => str_contains($m, 'simulated failure in checkTableColumnsNeutral')),
				'the chain error must be logged'
			);
			$this->assertTrue(
				(bool) array_filter($messages, static fn (string $m): bool => str_contains($m, '_tmp') && str_contains($m, 'restore point')),
				'a hint that a restore point (*_tmp tables) exists must be logged'
			);
		}
	}

	/**
	 * deleteRestorePointNeutral returns ok=false after a successful chain: the
	 * failure is logged, the chain has run, and the scripts complete (the
	 * check counts as completed with a warning, GUI precedent step7/1370).
	 *
	 * @param   string  $scriptKey  component|package
	 * @param   string  $action     install|update
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 *
	 * @dataProvider provideScriptsAndActions
	 */
	public function testDeleteRestorePointFailureLogsErrorButChainRan(string $scriptKey, string $action): void
	{
		foreach (['api', 'cli'] as $client)
		{
			$app = $this->activateClient($client);
			$spy = new TableCheckSpyModel();
			$spy->deleteRestorePointResult = ['ok' => false, 'message' => 'cannot delete restore point'];
			$this->attachSpy($app, $spy);

			$script = $this->createScript($scriptKey);

			// Must not throw
			$this->runAction($script, $scriptKey, $action);

			$this->assertContains('checkUserIdsNeutral', $spy->calls, 'the chain must have run');
			$this->assertContains('deleteRestorePointNeutral', $spy->calls, 'the delete must have been attempted');

			$errorEntries = array_filter(
				$spy->logger->entries,
				static fn (array $entry): bool => $entry['type'] === 'error'
			);

			$this->assertNotEmpty($errorEntries, 'the failed delete must be logged as error');
			$this->assertStringContainsString(
				'cannot delete restore point',
				(string) reset($errorEntries)['message']
			);
		}
	}

	/**
	 * An error inside the table check must be caught and sent to the logger
	 * service, and the install/update itself must complete without throwing.
	 *
	 * @param   string  $scriptKey  component|package
	 * @param   string  $action     install|update
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 *
	 * @dataProvider provideScriptsAndActions
	 */
	public function testTableCheckErrorNeverAbortsInstallOrUpdate(string $scriptKey, string $action): void
	{
		foreach (['api', 'cli'] as $client)
		{
			$app = $this->activateClient($client);
			$spy = new TableCheckSpyModel();
			$spy->throwIn = 'getNeededTablesNeutral';
			$this->attachSpy($app, $spy);

			$script = $this->createScript($scriptKey);

			// Must not throw: the check error is isolated from the install/update
			$output = $this->runAction($script, $scriptKey, $action);

			$errorEntries = array_filter(
				$spy->logger->entries,
				static fn (array $entry): bool => $entry['type'] === 'error'
			);

			$this->assertNotEmpty(
				$errorEntries,
				$scriptKey . ' ' . $action . '() with the ' . $client . ' client must log the table check error via the logger service'
			);
			$this->assertStringContainsString(
				'simulated failure in getNeededTablesNeutral',
				(string) reset($errorEntries)['message']
			);
			$this->assertStringNotContainsString(
				'com_bwp_install',
				$output,
				$scriptKey . ' ' . $action . '() with the ' . $client . ' client must not emit the finish screen'
			);
		}
	}

	/**
	 * Residual echo output of the neutral methods must be buffered away, no
	 * HTML may land in the api response or cli stream.
	 *
	 * @param   string  $scriptKey  component|package
	 * @param   string  $action     install|update
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 *
	 * @dataProvider provideScriptsAndActions
	 */
	public function testNoEchoFromTableCheckLeaksIntoOutput(string $scriptKey, string $action): void
	{
		foreach (['api', 'cli'] as $client)
		{
			$app = $this->activateClient($client);
			$spy = new TableCheckSpyModel();
			$spy->echoMarker = 'BWPM-ECHO-LEAK-MARKER';
			$this->attachSpy($app, $spy);

			$script = $this->createScript($scriptKey);
			$output = $this->runAction($script, $scriptKey, $action);

			$this->assertContains('getNeededTablesNeutral', $spy->calls, 'sanity: the check ran');
			$this->assertStringNotContainsString(
				'BWPM-ECHO-LEAK-MARKER',
				$output,
				$scriptKey . ' ' . $action . '() with the ' . $client . ' client must not leak echo output'
			);
		}
	}

	/**
	 * saveTablesNeutral (step0, the XML backup before the restore point and the
	 * chain) returns ok=false: this is the soft layer with GUI parity to tCheck
	 * step0 (alertClass warning, check proceeds) — a WARNING (not an error) with
	 * the returned message is logged, the restore point is still created, the
	 * whole chain and the delete still run, and install()/update() complete
	 * without exception. The restore point stays the hard gate.
	 *
	 * @param   string  $scriptKey  component|package
	 * @param   string  $action     install|update
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 *
	 * @dataProvider provideScriptsAndActions
	 */
	public function testSaveTablesFailureContinuesWithWarning(string $scriptKey, string $action): void
	{
		foreach (['api', 'cli'] as $client)
		{
			$app = $this->activateClient($client);
			$spy = new TableCheckSpyModel();
			$spy->saveTablesResult = ['ok' => false, 'message' => 'backup could not be written'];
			$this->attachSpy($app, $spy);

			$script = $this->createScript($scriptKey);

			// Must not throw: the step0 failure is isolated from the install/update
			$this->runAction($script, $scriptKey, $action);

			// step0 first, then the restore point, the whole chain and the delete
			$this->assertSame(
				[
					'saveTablesNeutral',
					'createRestorePointNeutral',
					'getNeededTablesNeutral',
					'getTableNamesFromDBNeutral',
					'checkTableNamesNeutral',
					'checkTableColumnsNeutral',
					'checkAssetIdNeutral',
					'checkAssetParentIdNeutral',
					'checkUserIdsNeutral',
					'deleteRestorePointNeutral',
				],
				$spy->calls,
				$scriptKey . ' ' . $action . '() with the ' . $client . ' client must continue with restore point, chain and delete after a step0 failure'
			);

			$warningEntries = array_filter(
				$spy->logger->entries,
				static fn (array $entry): bool => $entry['type'] === 'warning'
			);

			$this->assertNotEmpty($warningEntries, 'the failed step0 backup must be logged as warning');
			$this->assertStringContainsString(
				'backup could not be written',
				(string) reset($warningEntries)['message']
			);

			$errorEntriesWithBackupMessage = array_filter(
				$spy->logger->entries,
				static fn (array $entry): bool => $entry['type'] === 'error' && str_contains((string) $entry['message'], 'backup could not be written')
			);

			$this->assertSame(
				[],
				array_values($errorEntriesWithBackupMessage),
				'the step0 failure must be logged as warning, not as error'
			);
		}
	}

	/**
	 * saveTablesNeutral (step0) returns ok=true: an info entry naming the backup
	 * file path is logged and the chain runs as before.
	 *
	 * @param   string  $scriptKey  component|package
	 * @param   string  $action     install|update
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 *
	 * @dataProvider provideScriptsAndActions
	 */
	public function testSaveTablesSuccessLogsInfoWithBackupPath(string $scriptKey, string $action): void
	{
		foreach (['api', 'cli'] as $client)
		{
			$app = $this->activateClient($client);
			$spy = new TableCheckSpyModel();
			$spy->saveTablesResult = ['ok' => true, 'message' => 'tables saved', 'path' => '/tmp/bwpm-spy/BwPostman_4_4_1_Tables_2026-12-27_13_00.xml'];
			$this->attachSpy($app, $spy);

			$script = $this->createScript($scriptKey);
			$this->runAction($script, $scriptKey, $action);

			$this->assertSame('saveTablesNeutral', $spy->calls[0], 'step0 must run first');
			$this->assertContains('deleteRestorePointNeutral', $spy->calls, 'the chain and the delete must have run');

			$infoEntries = array_filter(
				$spy->logger->entries,
				static fn (array $entry): bool => $entry['type'] === 'info'
			);

			$infoWithPath = array_filter(
				$infoEntries,
				static fn (array $entry): bool => str_contains((string) $entry['message'], '/tmp/bwpm-spy/BwPostman_4_4_1_Tables_2026-12-27_13_00.xml')
			);

			$this->assertNotEmpty($infoWithPath, 'a successful step0 backup must be logged as info naming the backup file path');
		}
	}

	/**
	 * The web clients (site, administrator) must NOT run the table check in
	 * the installer script — their check comes with the existing post update
	 * flow — and their finish screen must stay unchanged.
	 *
	 * @param   string  $scriptKey  component|package
	 * @param   string  $action     install|update
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 *
	 * @dataProvider provideScriptsAndActions
	 */
	public function testWebClientsDoNotRunTableCheckInScript(string $scriptKey, string $action): void
	{
		foreach (['site', 'admin'] as $client)
		{
			$app = $this->activateClient($client);
			$spy = new TableCheckSpyModel();
			$this->attachSpy($app, $spy);

			$script = $this->createScript($scriptKey);
			$output = $this->runAction($script, $scriptKey, $action);

			$this->assertSame(
				[],
				$spy->calls,
				$scriptKey . ' ' . $action . '() with the ' . $client . ' client must not run the table check in the script (web flow unchanged)'
			);
			$this->assertStringContainsString(
				'com_bwp_install',
				$output,
				$scriptKey . ' ' . $action . '() with the ' . $client . ' client must keep emitting the finish screen'
			);
		}
	}
}
