<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit test: com_bwpostmanInstallerScript (install.bwpostman.php) must run
 * install()/update() without throwing per active application client. In the
 * api and cli clients no finish screen may be emitted; in the site and
 * administrator clients the finish screen must stay unchanged.
 *
 * @version %%version_number%%
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENSE.txt
 */

namespace BoldtWebservice\Component\BwPostman\Unit\InstallerScripts;

use Joomla\CMS\Application\AdministratorApplication;
use Joomla\CMS\Application\ApiApplication;
use Joomla\CMS\Application\ConsoleApplication;
use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Factory;
use PHPUnit\Framework\TestCase;

/**
 * Pins the future behavior of com_bwpostmanInstallerScript::install() and
 * ::update() for each Joomla application client. The REAL installer script
 * class is loaded from src/administrator/components/com_bwpostman/install.bwpostman.php;
 * the active application is simulated via Factory::$application with client
 * mocks. The api and cli mocks route through the ApiRouter mock, which has no
 * build() method like the real one.
 *
 * Current state (red acceptance evidence): with the api or cli client active,
 * install()/update() abort in showFinished() at Route::_() with the fatal
 * "Call to undefined method Joomla\CMS\Router\ApiRouter::build()".
 *
 * @since %%version_number%%
 */
class InstallBwpostmanScriptTest extends TestCase
{
	/**
	 * Load the real installer script class once per test.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	protected function setUp(): void
	{
		parent::setUp();

		require_once BWPOSTMAN_PROJECT_ROOT . '/src/administrator/components/com_bwpostman/install.bwpostman.php';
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
	 * The four Joomla application clients with the expected finish screen
	 * behavior: api and cli must NOT emit the finish screen, site and
	 * administrator must keep emitting it.
	 *
	 * @return  array
	 *
	 * @since   %%version_number%%
	 */
	public function provideApplicationClients(): array
	{
		return [
			'api client'           => ['api', false],
			'cli client'           => ['cli', false],
			'site client'          => ['site', true],
			'administrator client' => ['admin', true],
		];
	}

	/**
	 * Activate the mocked application for the given client via the static
	 * Factory::getApplication() access used by the installer script.
	 *
	 * @param   string  $client  One of api|cli|site|admin
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	private function activateClient(string $client): void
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
	}

	/**
	 * Run the callback and return its captured output. The output buffer is
	 * always cleaned up, also when the callback throws (the fatal error in
	 * the api/cli clients must surface as the test error, not corrupt the
	 * PHPUnit output).
	 *
	 * @param   callable  $callback  The code to run
	 *
	 * @return  string
	 *
	 * @since   %%version_number%%
	 */
	private function captureOutput(callable $callback): string
	{
		ob_start();
		try
		{
			$callback();
		}
		finally
		{
			$output = ob_get_clean();
		}

		return $output;
	}

	/**
	 * install() must complete without throwing; with the api or cli client
	 * active it must not emit the finish screen, with the site or
	 * administrator client the finish screen must stay unchanged.
	 *
	 * @param   string  $client               The application client key
	 * @param   bool    $expectFinishScreen   Whether the finish screen is expected
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 *
	 * @dataProvider provideApplicationClients
	 */
	public function testInstallWithApplicationClient(string $client, bool $expectFinishScreen): void
	{
		$this->activateClient($client);
		$script = new \com_bwpostmanInstallerScript();

		$output = $this->captureOutput(function () use ($script) {
			$script->install();
		});

		if ($expectFinishScreen)
		{
			$this->assertStringContainsString(
				'com_bwp_install',
				$output,
				'With the ' . $client . ' client install() must keep emitting the finish screen'
			);
		}
		else
		{
			$this->assertStringNotContainsString(
				'com_bwp_install',
				$output,
				'With the ' . $client . ' client install() must not emit the finish screen'
			);
		}
	}

	/**
	 * update() must complete without throwing; with the api or cli client
	 * active it must not emit the finish screen, with the site or
	 * administrator client the finish screen must stay unchanged.
	 *
	 * @param   string  $client               The application client key
	 * @param   bool    $expectFinishScreen   Whether the finish screen is expected
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 *
	 * @dataProvider provideApplicationClients
	 */
	public function testUpdateWithApplicationClient(string $client, bool $expectFinishScreen): void
	{
		$this->activateClient($client);
		$script = new \com_bwpostmanInstallerScript();

		$output = $this->captureOutput(function () use ($script) {
			$script->update();
		});

		if ($expectFinishScreen)
		{
			$this->assertStringContainsString(
				'com_bwp_install',
				$output,
				'With the ' . $client . ' client update() must keep emitting the finish screen'
			);
		}
		else
		{
			$this->assertStringNotContainsString(
				'com_bwp_install',
				$output,
				'With the ' . $client . ' client update() must not emit the finish screen'
			);
		}
	}
}
