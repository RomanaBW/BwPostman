<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests for BwPostmanHelper::logException() — trace gating by effective log level.
 *
 * @version %%version_number%%
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENSE.txt
 */

namespace BoldtWebservice\Component\BwPostman\Unit\Helper;

use BoldtWebservice\Component\BwPostman\Administrator\Helper\BwPostmanHelper;
use BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwLogger;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\Registry\Registry;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Tests the REAL BwPostmanHelper::logException() (bootstrap STEP 6 loads the real
 * Helper class). The BwLogger mock records the entries passed to addEntry(); the
 * component parameter "loglevel" is simulated via ComponentHelper::$paramsOverride.
 *
 * Contract under test: the message with exception class, text, file and line is
 * ALWAYS in the entry; the trace is only appended when the effective log level is
 * at least BW_DEBUG (shared read via BwLogText::getLogLevel()).
 *
 * @since %%version_number%%
 */
class BwPostmanHelperLogExceptionTest extends TestCase
{
	protected function setUp(): void
	{
		parent::setUp();

		BwLogger::resetEntries();
	}

	protected function tearDown(): void
	{
		ComponentHelper::$paramsOverride = null;
		BwLogger::resetEntries();

		parent::tearDown();
	}

	/**
	 * At the default level BW_ERROR the entry keeps class, message, file and line
	 * but contains NO trace.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testLogExceptionWithoutTraceAtBwError(): void
	{
		ComponentHelper::$paramsOverride = new Registry(['loglevel' => 'BW_ERROR']);

		BwPostmanHelper::logException(new RuntimeException('boom'), 'TestCategory');

		$entry = BwLogger::$lastEntry;

		$this->assertNotNull($entry, 'logException must add exactly one entry');
		$this->assertStringContainsString('RuntimeException boom', $entry->message);
		$this->assertStringContainsString('in file ', $entry->message);
		$this->assertStringContainsString(' at line ', $entry->message);
		$this->assertStringNotContainsString('Trace:', $entry->message);
	}

	/**
	 * At BW_DEBUG the trace is appended.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testLogExceptionWithTraceAtBwDebug(): void
	{
		ComponentHelper::$paramsOverride = new Registry(['loglevel' => 'BW_DEBUG']);

		BwPostmanHelper::logException(new RuntimeException('boom'), 'TestCategory');

		$entry = BwLogger::$lastEntry;

		$this->assertNotNull($entry);
		$this->assertStringContainsString('RuntimeException boom', $entry->message);
		$this->assertStringContainsString('in file ', $entry->message);
		$this->assertStringContainsString(' at line ', $entry->message);
		$this->assertStringContainsString('Trace:', $entry->message);
	}

	/**
	 * At BW_DEVELOPMENT the trace is appended as well (level above BW_DEBUG).
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testLogExceptionWithTraceAtBwDevelopment(): void
	{
		ComponentHelper::$paramsOverride = new Registry(['loglevel' => 'BW_DEVELOPMENT']);

		BwPostmanHelper::logException(new RuntimeException('boom'), 'TestCategory');

		$this->assertStringContainsString('Trace:', BwLogger::$lastEntry->message);
	}

	/**
	 * At BW_INFO (below BW_DEBUG) there is still no trace.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testLogExceptionWithoutTraceAtBwInfo(): void
	{
		ComponentHelper::$paramsOverride = new Registry(['loglevel' => 'BW_INFO']);

		BwPostmanHelper::logException(new RuntimeException('boom'), 'TestCategory');

		$this->assertStringNotContainsString('Trace:', BwLogger::$lastEntry->message);
	}

	/**
	 * The preMessage is kept in front of the exception message.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testLogExceptionKeepsPreMessage(): void
	{
		ComponentHelper::$paramsOverride = new Registry(['loglevel' => 'BW_ERROR']);

		BwPostmanHelper::logException(new RuntimeException('boom'), 'TestCategory', BwLogger::BW_ERROR, 'Pre message');

		$this->assertStringStartsWith('Pre message RuntimeException boom', BwLogger::$lastEntry->message);
	}

	/**
	 * The severity must reach the log sink as int BwLogger::BW_ERROR — both via the
	 * default and via an explicit level argument. assertSame() checks the TYPE as
	 * well, so a reintroduced string coercion of the severity (int constant typed as
	 * string parameter) fails this test.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testLogExceptionPassesSeverityAsIntBwErrorToLogEntry(): void
	{
		ComponentHelper::$paramsOverride = new Registry(['loglevel' => 'BW_ERROR']);

		// Default level (call sites with two arguments, e.g. MaintenancejsonController)
		BwPostmanHelper::logException(new RuntimeException('boom'), 'TestCategory');

		// Explicit level (call sites in the restore error path, e.g. MaintenanceModel)
		BwPostmanHelper::logException(new RuntimeException('boom'), 'TestCategory', BwLogger::BW_ERROR);

		$this->assertCount(2, BwLogger::$entries);
		$this->assertSame(BwLogger::BW_ERROR, BwLogger::$entries[0]->priority);
		$this->assertSame(BwLogger::BW_ERROR, BwLogger::$entries[1]->priority);
	}
}
