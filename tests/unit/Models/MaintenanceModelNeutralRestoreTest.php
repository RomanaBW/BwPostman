<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests for the neutral restore variants of MaintenanceModel (no echo at
 * contract level, no UserState, no session) with a mocked database driver.
 *
 * @version %%version_number%%
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENSE.txt
 */

namespace BoldtWebservice\Component\BwPostman\Unit\Models;

use BoldtWebservice\Component\BwPostman\Administrator\Model\MaintenanceModel;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwRestoreState;
use BoldtWebservice\Component\BwPostman\Tests\Unit\Mocks\MockLogger;
use BoldtWebservice\Component\BwPostman\Tests\Unit\Mocks\MockXmlParser;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseDriver;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\DatabaseQuery;
use Joomla\DI\Container;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use SimpleXMLElement;

/**
 * Unit tests for the neutral (*Neutral) restore variants of MaintenanceModel.
 *
 * The variants must not touch UserState or the session; the database is a mock.
 */
class MaintenanceModelNeutralRestoreTest extends TestCase
{
	private MaintenanceModel $model;

	/** @var DatabaseDriver|MockObject */
	private $dbMock;

	protected function setUp(): void
	{
		parent::setUp();

		$this->dbMock = $this->createMock(DatabaseDriver::class);
		$this->dbMock->method('getQuery')
			->willReturnCallback(fn ($new = false) => new DatabaseQuery($this->dbMock));
		$this->dbMock->method('getPrefix')->willReturn('jos_');

		// getGenericTableName() resolves the DB prefix via Factory::getContainer()
		$container = new Container();
		$container->set(DatabaseInterface::class, $this->dbMock);
		Factory::$container = $container;

		$this->model = new MaintenanceModel();
		$this->model->setDbo($this->dbMock);
	}

	protected function tearDown(): void
	{
		Factory::$container = null;

		parent::tearDown();
	}

	/**
	 * Happy path: getTableNamesFromDBNeutral returns the tables (generic #__ names),
	 * skips _tmp tables and non-BwPostman tables, and sets the model property.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testGetTableNamesFromDBNeutralHappyPath(): void
	{
		// The real query filters with LIKE '<prefix>bwpostman%'; the mock returns
		// what the driver would return after that filter (plus a _tmp table)
		$this->dbMock->method('loadColumn')
			->willReturn(['jos_bwpostman_campaigns', 'jos_bwpostman_campaigns_tmp']);

		$state = new BwRestoreState();
		$result = $this->model->getTableNamesFromDBNeutral(false, $state);

		$this->assertTrue($result['ok']);
		$this->assertCount(1, $result['tables']);
		$this->assertSame('#__bwpostman_campaigns', $result['tables'][0]['tableNameGeneric']);
		$this->assertSame('jos_bwpostman_campaigns', $result['tables'][0]['tableNameDb']);

		// The model property tableNames is set as before (used by other methods)
		$property = new \ReflectionProperty(MaintenanceModel::class, 'tableNames');
		$property->setAccessible(true);
		$this->assertCount(1, $property->getValue($this->model));
	}

	/**
	 * Error path: a DB error in getTableNamesFromDBNeutral returns ok=false.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testGetTableNamesFromDBNeutralErrorPath(): void
	{
		$this->dbMock->method('loadColumn')
			->willThrowException(new RuntimeException('SHOW TABLES failed'));

		$state = new BwRestoreState();
		$result = $this->model->getTableNamesFromDBNeutral(false, $state);

		$this->assertFalse($result['ok']);
		$this->assertSame([], $result['tables']);
		$this->assertNotEmpty($result['message']);
	}

	/**
	 * Happy path: deleteSubAssetsNeutral deletes and returns ok=true.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testDeleteSubAssetsNeutralHappyPath(): void
	{
		$this->dbMock->method('execute')->willReturn(true);

		$state = new BwRestoreState();
		$result = $this->model->deleteSubAssetsNeutral($state);

		$this->assertTrue($result['ok']);
	}

	/**
	 * Error path: a DB error in deleteSubAssetsNeutral returns ok=false.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testDeleteSubAssetsNeutralErrorPath(): void
	{
		$this->dbMock->method('execute')
			->willThrowException(new RuntimeException('DELETE failed'));

		$state = new BwRestoreState();
		$result = $this->model->deleteSubAssetsNeutral($state);

		$this->assertFalse($result['ok']);
		$this->assertNotEmpty($result['message']);
	}

	/**
	 * Happy path: createRestorePointNeutral copies all affected tables
	 * (BwPostman tables + usergroups + assets) to _tmp tables, ok=true.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testCreateRestorePointNeutralHappyPath(): void
	{
		$this->dbMock->method('loadColumn')->willReturn(['jos_bwpostman_campaigns']);
		$this->dbMock->method('execute')->willReturn(true);

		$state = new BwRestoreState();
		$result = $this->model->createRestorePointNeutral($state);

		$this->assertTrue($result['ok']);
	}

	/**
	 * Error path: a DB error while creating the restore point returns ok=false.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testCreateRestorePointNeutralErrorPath(): void
	{
		$this->dbMock->method('loadColumn')->willReturn(['jos_bwpostman_campaigns']);

		$call = 0;
		$this->dbMock->method('execute')
			->willReturnCallback(function () use (&$call) {
				$call++;

				if ($call === 2)
				{
					throw new RuntimeException('CREATE TABLE failed');
				}

				return true;
			});

		$state = new BwRestoreState();
		$result = $this->model->createRestorePointNeutral($state);

		$this->assertFalse($result['ok']);
		$this->assertNotEmpty($result['message']);
	}

	/**
	 * Happy path: deleteRestorePointNeutral drops the _tmp tables, ok=true.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testDeleteRestorePointNeutralHappyPath(): void
	{
		$this->dbMock->method('loadColumn')->willReturn(['jos_bwpostman_campaigns']);
		$this->dbMock->method('execute')->willReturn(true);

		$state = new BwRestoreState();
		$result = $this->model->deleteRestorePointNeutral($state);

		$this->assertTrue($result['ok']);
	}

	/**
	 * Happy path: restoreRestorePointNeutral renames the _tmp tables back, ok=true.
	 * The _tmp tables must exist (SHOW TABLE STATUS -> loadResult truthy).
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testRestoreRestorePointNeutralHappyPath(): void
	{
		$this->dbMock->method('loadColumn')->willReturn(['jos_bwpostman_campaigns']);
		$this->dbMock->method('loadResult')->willReturn('jos_bwpostman_campaigns_tmp');
		$this->dbMock->method('execute')->willReturn(true);

		$state = new BwRestoreState();
		$result = $this->model->restoreRestorePointNeutral($state);

		$this->assertTrue($result['ok']);
	}

	/**
	 * Log level mapping: the per-table rollback warning of restoreRestorePointNeutral
	 * is a restore error-path event and must be logged as 'error' (BW_ERROR) with the
	 * new table-specific key — not as 'info' (BW_INFO).
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testRestoreRestorePointNeutralLogsPerTableRollbackWarningAsError(): void
	{
		$this->dbMock->method('loadColumn')->willReturn(['jos_bwpostman_campaigns']);
		$this->dbMock->method('loadResult')->willReturn('jos_bwpostman_campaigns_tmp');
		$this->dbMock->method('execute')->willReturn(true);

		$logger = new MockLogger();
		$this->model->setLogger($logger);

		$state  = new BwRestoreState();
		$result = $this->model->restoreRestorePointNeutral($state);

		$this->assertTrue($result['ok']);

		$errorEntries = array_values(array_filter($logger->entries, fn ($e) => $e['type'] === 'error'));
		$infoEntries  = array_values(array_filter($logger->entries, fn ($e) => $e['type'] === 'info'));

		// getAffectedTables(true) returns the bwpostman table plus #__usergroups and
		// #__assets => one per-table rollback warning per affected table, each logged
		// as error with the new table-specific key
		$this->assertCount(3, $errorEntries);
		// The Text mock returns the key itself (sprintf finds no %s in the key),
		// so every message must be exactly the new table-specific key
		foreach ($errorEntries as $entry) {
			$this->assertSame('COM_BWPOSTMAN_MAINTENANCE_RESTORE_POINT_RESTORED_WARNING_TABLE', $entry['message']);
		}
		$this->assertCount(0, $infoEntries, 'the rollback warning must not be logged as info anymore');
	}

	/**
	 * Error path: restoreRestorePointNeutral fails when a _tmp table is missing
	 * (e.g. second restore trial) — ok=false with the "second restore trial" message.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testRestoreRestorePointNeutralMissingTmpTable(): void
	{
		$this->dbMock->method('loadColumn')->willReturn(['jos_bwpostman_campaigns']);
		$this->dbMock->method('loadResult')->willReturn(null);

		$state = new BwRestoreState();
		$result = $this->model->restoreRestorePointNeutral($state);

		$this->assertFalse($result['ok']);
		$this->assertStringContainsString('second restore trial', $result['message']);
	}

	/**
	 * GUI wrapper: parseTablesData() must keep its old contract — returns the table
	 * names AND writes the parsed backup context to UserState (generals, com_assets,
	 * usergroups, tmp_file) for the GUI flow.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testParseTablesDataWrapperWritesUserStateAndReturnsTableNames(): void
	{
		$mockXmlParser = new MockXmlParser();
		$mockXmlParser->mockTables = [
			new SimpleXMLElement('<tables table="#__bwpostman_campaigns"><table_structure><table_name><name>#__bwpostman_campaigns</name></table_name></table_structure></tables>'),
		];
		$mockXmlParser->mockGeneralData = ['BwPostmanVersion' => '4.4.0', 'SaveDate' => '2026-11-28_10:00'];
		$mockXmlParser->mockComponentAssets = [['name' => 'com_bwpostman']];
		$mockXmlParser->mockUsergroups = [['id' => 8, 'title' => 'Administrator']];

		$this->model->setXmlParser($mockXmlParser);

		$tempFile = tempnam(sys_get_temp_dir(), 'bwpm_neutral_');
		file_put_contents($tempFile, '<mysqldump></mysqldump>');

		$app = Factory::getApplication();

		try
		{
			$tableNames = $this->model->parseTablesData($tempFile);

			$this->assertIsArray($tableNames);
			$this->assertSame(['#__bwpostman_campaigns'], $tableNames);
			$this->assertSame(
				['BwPostmanVersion' => '4.4.0', 'SaveDate' => '2026-11-28_10:00'],
				$app->getUserState('com_bwpostman.maintenance.generals'),
				'wrapper must write generals to UserState'
			);
			$this->assertSame(
				[['name' => 'com_bwpostman']],
				$app->getUserState('com_bwpostman.maintenance.com_assets'),
				'wrapper must write com_assets to UserState'
			);
			$this->assertSame(
				[['id' => 8, 'title' => 'Administrator']],
				$app->getUserState('com_bwpostman.maintenance.usergroups'),
				'wrapper must write usergroups to UserState'
			);
			$this->assertNotEmpty(
				$app->getUserState('com_bwpostman.maintenance.tmp_file'),
				'wrapper must write tmp_file to UserState'
			);
		}
		finally
		{
			@unlink($tempFile);
		}
	}

	/**
	 * The neutral variants must not touch UserState: with no restoreState set on
	 * the model and no UserState involved, deleteSubAssetsNeutral still works and
	 * the Factory application user state stays empty.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testNeutralVariantDoesNotTouchUserState(): void
	{
		$this->dbMock->method('execute')->willReturn(true);

		$app = Factory::getApplication();
		$app->setUserState('com_bwpostman.maintenance.tmp_file', 'SENTINEL');

		$state = new BwRestoreState();
		$result = $this->model->deleteSubAssetsNeutral($state);

		$this->assertTrue($result['ok']);
		$this->assertSame(
			'SENTINEL',
			$app->getUserState('com_bwpostman.maintenance.tmp_file'),
			'neutral variants must not read or write UserState'
		);
		$this->assertSame('', $state->tmpFile, 'state is not filled from UserState by neutral variants');
	}
}
