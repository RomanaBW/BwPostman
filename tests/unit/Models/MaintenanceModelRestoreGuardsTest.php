<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests for the null-safety guards of the MaintenanceModel restore tree
 * (reWriteTablesNeutral, healAssetUserGroupsNeutral, anewBwPostmanTablesNeutral
 * and the GUI wrappers healAssetUserGroups / parseTablesData).
 *
 * @version %%version_number%%
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENSE.txt
 */

namespace BoldtWebservice\Component\BwPostman\Unit\Models;

use BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwException;
use BoldtWebservice\Component\BwPostman\Administrator\Model\MaintenanceModel;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwRestoreState;
use BoldtWebservice\Component\BwPostman\Tests\Unit\Mocks\MockLogger;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseDriver;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\DatabaseQuery;
use Joomla\DI\Container;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the restore-step guards against count()-on-null TypeErrors,
 * missing buffer files and missing state keys.
 *
 * The Text mock returns the language key itself, so messages are asserted
 * against the key names.
 *
 * @since   %%version_number%%
 */
class MaintenanceModelRestoreGuardsTest extends TestCase
{
	/**
	 * The model under test
	 *
	 * @var MaintenanceModel
	 */
	private MaintenanceModel $model;

	/**
	 * Mocked database driver
	 *
	 * @var DatabaseDriver|MockObject
	 */
	private $dbMock;

	/**
	 * Mock logger capturing the model's log calls
	 *
	 * @var MockLogger
	 */
	private MockLogger $logger;

	/**
	 * Temporary buffer files to remove in tearDown()
	 *
	 * @var string[]
	 */
	private array $tempFiles = [];

	/**
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->dbMock = $this->createMock(DatabaseDriver::class);
		$this->dbMock->method('getQuery')
			->willReturnCallback(fn ($new = false) => new DatabaseQuery($this->dbMock));
		$this->dbMock->method('getPrefix')->willReturn('jos_');
		$this->dbMock->method('getTableColumns')->willReturn(['id' => 'INT', 'name' => 'VARCHAR', 'rules' => 'TEXT']);

		$container = new Container();
		$container->set(DatabaseInterface::class, $this->dbMock);
		Factory::$container = $container;

		// Reset the static user state of the application mock
		$userStateProp = new \ReflectionProperty(CMSApplication::class, 'userState');
		$userStateProp->setAccessible(true);
		$userStateProp->setValue(null, []);

		$this->logger = new MockLogger();
		$this->model  = new MaintenanceModel();
		$this->model->setDbo($this->dbMock);
		$this->model->setLogger($this->logger);
	}

	/**
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	protected function tearDown(): void
	{
		foreach ($this->tempFiles as $tempFile)
		{
			if (file_exists($tempFile))
			{
				unlink($tempFile);
			}
		}

		Factory::$container = null;

		parent::tearDown();
	}

	/**
	 * Creates a temporary buffer file with the given content and registers it for cleanup.
	 *
	 * @param   string  $content  The file content
	 *
	 * @return  string  The path of the created file
	 *
	 * @since   %%version_number%%
	 */
	private function createBufferFile(string $content): string
	{
		$tempFile          = tempnam(sys_get_temp_dir(), 'bwpm_guard_test_');
		file_put_contents($tempFile, $content);
		$this->tempFiles[] = $tempFile;

		return $tempFile;
	}

	/**
	 * Task 5: a missing buffer file in reWriteTablesNeutral must fail visibly
	 * (ok=false, translated message, logged error) instead of silent ok=true.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testReWriteTablesNeutralMissingBufferFileFailsVisibly(): void
	{
		$state          = new BwRestoreState();
		$state->tmpFile = '/nonexistent/bwpm-no-such-buffer-file';

		$result = $this->model->reWriteTablesNeutral('#__bwpostman_campaigns', false, $state);

		$this->assertFalse($result['ok']);
		$this->assertSame('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_ERROR_NO_TMP_FILE', $result['message']);

		$errorEntries = array_filter($this->logger->entries, fn ($e) => $e['type'] === 'error');
		$this->assertNotEmpty($errorEntries, 'the missing buffer file must be logged as error');
	}

	/**
	 * Task 2: a table dimension missing in the buffer must not throw a TypeError
	 * (key_exists on null); isset guards the count() call.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testReWriteTablesNeutralMissingTableDimensionDoesNotThrow(): void
	{
		// Buffer contains another table, not the requested one
		$buffer = $this->createBufferFile(serialize(['#__bwpostman_mailinglists' => ['table_data' => []]]));

		// Make getBaseAssetFromTable() return false so the model takes the early error return
		$this->dbMock->method('loadAssoc')->willReturn(false);

		$state          = new BwRestoreState();
		$state->tmpFile = $buffer;

		$result = $this->model->reWriteTablesNeutral('#__bwpostman_campaigns', false, $state);

		// With the old key_exists guard this call would fatal with a TypeError before returning
		$this->assertIsArray($result);
		$this->assertFalse($result['ok']);
	}

	/**
	 * Task 1: when the modifiedAssets state has no key for the current table, the
	 * buffered table_assets must be kept (no overwrite with null), a warning must
	 * be logged naming table and state key, and count() must never see null.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testReWriteTablesNeutralAbsentStateKeyKeepsBufferedAssetsAndLogsWarning(): void
	{
		$this->dbMock->method('execute')->willReturn(true);

		$tables = [
			'#__bwpostman_campaigns' => [
				'table_data'   => [],
				'table_assets' => [['name' => 'com_bwpostman.campaign', 'rules' => '{}']],
			],
		];
		$buffer = $this->createBufferFile(serialize($tables));

		// State key absent for the table
		$state                 = new BwRestoreState();
		$state->tmpFile        = $buffer;
		$state->modifiedAssets = [];
		$state->comAssets      = [['name' => 'com_bwpostman.campaign', 'rules' => '{}']];

		$result = $this->model->reWriteTablesNeutral('#__bwpostman_campaigns', false, $state);

		// With the old guard the overwrite wrote null and count(null) fataled (TypeError)
		$this->assertTrue($result['ok']);

		$warningEntries = array_filter($this->logger->entries, fn ($e) => $e['type'] === 'warning');
		$this->assertNotEmpty($warningEntries, 'a missing state key must be logged as warning');
		$this->assertSame('COM_BWPOSTMAN_MAINTENANCE_RESTORE_ASSET_STATE_MISSING', (string) reset($warningEntries)['message']);
	}

	/**
	 * Task 1 revision: a table with a base asset whose buffer entry has no table_assets,
	 * while the (normalized) state entry is an empty array, must not get a table_assets
	 * element created — the buffer-side outer if gates the whole block, so the asset
	 * inserting branch never reads the first element of an empty array.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testReWriteTablesNeutralEmptyStateEntryCreatesNoTableAssetsElement(): void
	{
		// Execute() is only called when assets are written; it must never be called here
		$this->dbMock->expects($this->never())->method('execute');

		// Buffer entry has no table_assets
		$tables = [
			'#__bwpostman_campaigns' => ['table_data' => []],
		];
		$buffer = $this->createBufferFile(serialize($tables));

		// The normalized population writes an empty array as the state entry
		$state                 = new BwRestoreState();
		$state->tmpFile        = $buffer;
		$state->modifiedAssets = ['#__bwpostman_campaigns' => []];
		$state->comAssets      = [['name' => 'com_bwpostman.campaign', 'rules' => '{}']];

		$result = $this->model->reWriteTablesNeutral('#__bwpostman_campaigns', false, $state);

		$this->assertTrue($result['ok']);

		// Buffer has no table_assets: the count() guard falls back to an empty list and
		// logs a warning naming the table (no fatal, no table_assets element created)
		$warningEntries = array_filter($this->logger->entries, fn ($e) => $e['type'] === 'warning');
		$this->assertCount(1, $warningEntries);
		$this->assertSame('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLE_ASSETS_MISSING', (string) reset($warningEntries)['message']);
	}

	/**
	 * Task 1 revision, contamination case: the state carries real assets from another
	 * restore while the current buffer has no table_assets for the table. The buffer is
	 * authoritative, so the stale state assets must not be written into the fresh table.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testReWriteTablesNeutralStaleStateAssetsDoNotOverrideMissingBufferAssets(): void
	{
		// Execute() is only called when assets are written; it must never be called here
		$this->dbMock->expects($this->never())->method('execute');

		// Buffer entry has no table_assets
		$tables = [
			'#__bwpostman_campaigns' => ['table_data' => []],
		];
		$buffer = $this->createBufferFile(serialize($tables));

		// Cross-run contamination: state entry contains real assets
		$state                 = new BwRestoreState();
		$state->tmpFile        = $buffer;
		$state->modifiedAssets = ['#__bwpostman_campaigns' => [['name' => 'com_bwpostman.campaign', 'rules' => '{"1":1}']]];
		$state->comAssets      = [['name' => 'com_bwpostman.campaign', 'rules' => '{}']];

		$result = $this->model->reWriteTablesNeutral('#__bwpostman_campaigns', false, $state);

		$this->assertTrue($result['ok']);

		// Buffer has no table_assets: nothing is written, and the count() guard logs
		// the missing asset section as a warning naming the table
		$warningEntries = array_filter($this->logger->entries, fn ($e) => $e['type'] === 'warning');
		$this->assertCount(1, $warningEntries);
		$this->assertSame('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLE_ASSETS_MISSING', (string) reset($warningEntries)['message']);
	}

	/**
	 * Task 3: the population loop of healAssetUserGroupsNeutral must write an entry
	 * for every table in table_names (buffered assets if present, empty array
	 * otherwise) and must not throw on a table dimension missing in the buffer.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testHealAssetUserGroupsNeutralPopulatesEntryForEveryTable(): void
	{
		// Mailinglists has no table_assets in the buffer; newsletters is missing entirely
		$tables = [
			'#__bwpostman_campaigns'    => ['table_assets' => [['name' => 'a']]],
			'#__bwpostman_mailinglists' => ['table_data' => []],
		];
		$buffer = $this->createBufferFile(serialize($tables));

		$state          = new BwRestoreState();
		$state->tmpFile = $buffer;

		$result = $this->model->healAssetUserGroupsNeutral(
			['#__bwpostman_campaigns', '#__bwpostman_mailinglists', '#__bwpostman_newsletters'],
			$state
		);

		$this->assertTrue($result['ok']);
		$this->assertSame(
			[
				'#__bwpostman_campaigns'    => [['name' => 'a']],
				'#__bwpostman_mailinglists' => [],
				'#__bwpostman_newsletters'  => [],
			],
			$state->modifiedAssets
		);
	}

	/**
	 * Task 4: parseTablesData must rethrow the BwException from the Neutral call
	 * unchanged AND still execute the UserState write-backs (finally block).
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testParseTablesDataRethrowsAndStillWritesBackState(): void
	{
		$exception = null;

		try
		{
			$this->model->parseTablesData('/nonexistent/bwpm-no-such-backup.xml');
		}
		catch (BwException $e)
		{
			$exception = $e;
		}

		$this->assertInstanceOf(BwException::class, $exception, 'the BwException must propagate unchanged');
		$this->assertSame(1012, $exception->getCode());

		$app = Factory::getApplication();
		$this->assertNotNull($app->getUserState('com_bwpostman.maintenance.generals'), 'generals write-back must run in finally');
		$this->assertNotNull($app->getUserState('com_bwpostman.maintenance.com_assets'), 'com_assets write-back must run in finally');
		$this->assertNotNull($app->getUserState('com_bwpostman.maintenance.usergroups'), 'usergroups write-back must run in finally');
		$this->assertNotNull($app->getUserState('com_bwpostman.maintenance.tmp_file'), 'tmp_file write-back must run in finally');
	}

	/**
	 * Task 4 (happy path): the healAssetUserGroups wrapper writes the normalized
	 * modifiedAssets state (one entry per table) back to UserState.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testHealAssetUserGroupsWritesBackNormalizedState(): void
	{
		$result = $this->model->healAssetUserGroups(['#__bwpostman_campaigns']);

		$this->assertTrue($result);

		$app = Factory::getApplication();
		$this->assertSame(
			['#__bwpostman_campaigns' => []],
			$app->getUserState('com_bwpostman.maintenance.modifiedAssets')
		);
		$this->assertNotNull($app->getUserState('com_bwpostman.maintenance.com_assets'));
		$this->assertNotNull($app->getUserState('com_bwpostman.maintenance.usergroups'));
	}

	/**
	 * Task 6: a missing buffer file in anewBwPostmanTablesNeutral must return
	 * ok=false with a translated message instead of a raw PHP warning/TypeError.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testAnewBwPostmanTablesNeutralMissingBufferFile(): void
	{
		$state          = new BwRestoreState();
		$state->tmpFile = '/nonexistent/bwpm-no-such-buffer-file';

		$result = $this->model->anewBwPostmanTablesNeutral(['#__bwpostman_campaigns'], $state);

		$this->assertFalse($result['ok']);
		$this->assertSame('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_ERROR_NO_TMP_FILE', $result['message']);
	}

	/**
	 * Task 6: a buffer file whose content cannot be unserialized must return
	 * ok=false with a translated message (silenced unserialize + false check).
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testAnewBwPostmanTablesNeutralUnserializeFailure(): void
	{
		$buffer = $this->createBufferFile('this is not serialized data {{{');

		$state          = new BwRestoreState();
		$state->tmpFile = $buffer;

		$result = $this->model->anewBwPostmanTablesNeutral(['#__bwpostman_campaigns'], $state);

		$this->assertFalse($result['ok']);
		$this->assertSame('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_TMPFILE_UNSERIALIZE_ERROR', $result['message']);

		$errorEntries = array_filter($this->logger->entries, fn ($e) => $e['type'] === 'error');
		$this->assertNotEmpty($errorEntries, 'the unserialize failure must be logged as error');
	}
}
