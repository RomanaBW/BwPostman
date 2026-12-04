<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests for BwMaintenanceRestoreCoreService
 *
 * @version %%version_number%%
 * @package BwPostman-Admin
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENSE.txt
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

namespace BwPostmanTests\Unit\Service\Core;

use BoldtWebservice\Component\BwPostman\Administrator\Exception\BwPostmanRestoreException;
use BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwException;
use BoldtWebservice\Component\BwPostman\Administrator\Model\MaintenanceModel;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwMaintenanceRestoreCoreService;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwRestoreState;
use Joomla\Database\DatabaseDriver;
use Joomla\Database\DatabaseQuery;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Test class for BwMaintenanceRestoreCoreService.
 *
 * Uses injectable collaborators (mock DatabaseDriver) instead of Reflection.
 *
 * @since  4.4.0
 */
class BwMaintenanceRestoreCoreServiceTest extends TestCase
{
	/** @var DatabaseDriver|MockObject */
	private $dbMock;

	/** @var BwMaintenanceRestoreCoreService */
	private $service;

	/** @var MaintenanceModel|MockObject */
	private $modelMock;

	/**
	 * Set up test fixtures.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	protected function setUp(): void
	{
		parent::setUp();

		// Use the actual mock DatabaseDriver which has all required methods
		// This is a concrete class in the Mocks directory, not a PHPUnit mock
		$this->dbMock = new DatabaseDriver();

		$this->service = new BwMaintenanceRestoreCoreService($this->dbMock);

		// Steps 4-12 delegate to the neutral variants of the maintenance model
		$this->modelMock = $this->createMock(MaintenanceModel::class);
		$this->service->setMaintenanceModel($this->modelMock);
	}

	/**
	 * Test that the service is constructable with a database driver.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testServiceIsConstructable(): void
	{
		$this->assertInstanceOf(
			BwMaintenanceRestoreCoreService::class,
			$this->service
		);
	}

	/**
	 * Test step 1: Parse backup file.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep1ParseBackup(): void
	{
		$state = new BwRestoreState();
		$progressMessages = [];

		$this->service->setProgressCallback(function ($data) use (&$progressMessages) {
			$progressMessages[] = $data;
		});

		$result = $this->service->runStep(1, $state);

		$this->assertEquals(2, $result->currentStep);
		$this->assertNotEmpty($progressMessages);

		// Check that we got step_start and step_complete messages
		$messageTypes = array_column($progressMessages, 'context');
		$this->assertContains('step_start', $messageTypes);
		$this->assertContains('step_complete', $messageTypes);
	}

	/**
	 * Test step 2: Parse tables with empty parsedTableNames throws exception.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep2EmptyTablesThrowsException(): void
	{
		$state = new BwRestoreState();
		// parsedTableNames is empty by default

		$this->expectException(BwPostmanRestoreException::class);
		$this->expectExceptionCode(3100);

		$this->service->runStep(2, $state);
	}

	/**
	 * Test step 2: Parse tables with data.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep2ParseTables(): void
	{
		$state = new BwRestoreState();
		$state->parsedTableNames = ['#__bwpostman_campaigns', '#__bwpostman_subscribers'];

		$progressMessages = [];

		$this->service->setProgressCallback(function ($data) use (&$progressMessages) {
			$progressMessages[] = $data;
		});

		$result = $this->service->runStep(2, $state);

		$this->assertEquals(3, $result->currentStep);
		$this->assertCount(2, $result->parsedTableNames);
	}

	/**
	 * Test step 3: Reduce tables with no parsed tables throws exception.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep3NoParsedTablesThrowsException(): void
	{
		$state = new BwRestoreState();
		// parsedTableNames is empty

		$this->expectException(BwPostmanRestoreException::class);
		$this->expectExceptionCode(3101);

		$this->service->runStep(3, $state);
	}

	/**
	 * Test step 4: delegates to healAssetUserGroupsNeutral with the table names from state.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep4DelegatesToModelNeutral(): void
	{
		$state = new BwRestoreState();
		$state->neededTables = ['#__bwpostman_campaigns'];

		$this->modelMock->expects($this->once())
			->method('healAssetUserGroupsNeutral')
			->with($state->neededTables, $state)
			->willReturn(['ok' => true, 'message' => 'done']);

		$result = $this->service->runStep(4, $state);

		$this->assertEquals(5, $result->currentStep);
	}

	/**
	 * Test step 4: model failure maps to BwException code 1040 (GUI code).
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep4FailureThrows1040(): void
	{
		$state = new BwRestoreState();
		$state->neededTables = ['#__bwpostman_campaigns'];

		$this->modelMock->method('healAssetUserGroupsNeutral')
			->willReturn(['ok' => false, 'message' => 'boom']);

		try {
			$this->service->runStep(4, $state);
			$this->fail('Expected BwException');
		} catch (BwException $e) {
			$this->assertSame(1040, $e->getCode());
		}
	}

	/**
	 * Test step 5: sets restorePointCreated on success.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep5SetsRestorePointCreated(): void
	{
		$state = new BwRestoreState();

		$this->modelMock->expects($this->once())
			->method('createRestorePointNeutral')
			->willReturn(['ok' => true, 'message' => '']);

		$result = $this->service->runStep(5, $state);

		$this->assertEquals(6, $result->currentStep);
		$this->assertTrue($result->restorePointCreated);
	}

	/**
	 * Test step 5: model failure maps to BwException code 1360.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep5FailureThrows1360(): void
	{
		$state = new BwRestoreState();

		$this->modelMock->method('createRestorePointNeutral')
			->willReturn(['ok' => false, 'message' => 'nope']);

		try {
			$this->service->runStep(5, $state);
			$this->fail('Expected BwException');
		} catch (BwException $e) {
			$this->assertSame(1360, $e->getCode());
		}

		$this->assertFalse($state->restorePointCreated);
	}

	/**
	 * Test step 6: delegates to deleteSubAssetsNeutral and healAssetsTableNeutral.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep6DelegatesBothModelCalls(): void
	{
		$state = new BwRestoreState();

		$this->modelMock->expects($this->once())->method('deleteSubAssetsNeutral')
			->willReturn(['ok' => true, 'message' => '']);
		$this->modelMock->expects($this->once())->method('healAssetsTableNeutral')
			->willReturn(['ok' => true, 'message' => '']);

		$result = $this->service->runStep(6, $state);

		$this->assertEquals(7, $result->currentStep);
	}

	/**
	 * Test step 6: failure of deleteSubAssets maps to 1060, of healAssetsTable to 1061.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep6FailureCodes(): void
	{
		$state = new BwRestoreState();

		$this->modelMock->method('deleteSubAssetsNeutral')
			->willReturn(['ok' => false, 'message' => 'del failed']);

		try {
			$this->service->runStep(6, $state);
			$this->fail('Expected BwException');
		} catch (BwException $e) {
			$this->assertSame(1060, $e->getCode());
		}

		$state2 = new BwRestoreState();
		$model2 = $this->createMock(MaintenanceModel::class);
		$service2 = new BwMaintenanceRestoreCoreService($this->dbMock);
		$service2->setMaintenanceModel($model2);
		$model2->method('deleteSubAssetsNeutral')->willReturn(['ok' => true, 'message' => '']);
		$model2->method('healAssetsTableNeutral')->willReturn(['ok' => false, 'message' => 'heal failed']);

		try {
			$service2->runStep(6, $state2);
			$this->fail('Expected BwException');
		} catch (BwException $e) {
			$this->assertSame(1061, $e->getCode());
		}
	}

	/**
	 * Test step 7: rewrites all tables, updates progress per table, fires table_progress
	 * per table and exactly ONE step_complete at the end of the step (a step-level
	 * progress bar must see one completion per step, not one per table).
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep7RewritesAllTablesWithProgressPerTable(): void
	{
		$state = new BwRestoreState();
		$state->neededTables = ['#__bwpostman_campaigns', '#__bwpostman_subscribers'];
		$state->tablesTotal = 2;

		$progress = [];
		$this->service->setProgressCallback(function ($data) use (&$progress) {
			$progress[] = $data;
		});

		$this->modelMock->expects($this->once())->method('anewBwPostmanTablesNeutral')
			->willReturn(['ok' => true, 'message' => '']);
		$this->modelMock->expects($this->exactly(2))->method('reWriteTablesNeutral')
			->willReturn(['ok' => true, 'message' => 'table stored']);

		$result = $this->service->runStep(7, $state);

		$this->assertEquals(8, $result->currentStep);
		$this->assertEquals(2, $result->tablesDone);
		$this->assertEquals(2, $result->currentTableIndex);
		$this->assertEquals('#__bwpostman_subscribers', $result->currentTable);

		$tableProgress = array_filter($progress, static fn ($p) => ($p['context'] ?? '') === 'table_progress');
		$this->assertCount(2, $tableProgress, 'table_progress must fire once per table in step 7');

		$completes = array_filter($progress, static fn ($p) => ($p['context'] ?? '') === 'step_complete');
		$this->assertCount(1, $completes, 'step_complete must fire exactly once at the end of step 7');
	}

	/**
	 * Test step 7 fault injection: Functional errors in reWriteTables triggers the
	 * rollback via restoreRestorePointNeutral (restore point exists), the original
	 * exception (1071) is rethrown, state->errors is filled.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep7FaultTriggersRollbackAndRethrows(): void
	{
		$state = new BwRestoreState();
		$state->neededTables = ['#__bwpostman_campaigns'];
		$state->tablesTotal = 1;
		$state->restorePointCreated = true;

		$this->modelMock->method('anewBwPostmanTablesNeutral')
			->willReturn(['ok' => true, 'message' => '']);
		$this->modelMock->method('reWriteTablesNeutral')
			->willReturn(['ok' => false, 'message' => 'rewrite boom']);
		$this->modelMock->expects($this->once())->method('restoreRestorePointNeutral')
			->willReturn(['ok' => true, 'message' => '']);

		try {
			$this->service->runStep(7, $state);
			$this->fail('Expected BwException');
		} catch (BwException $e) {
			$this->assertSame(1071, $e->getCode());
		}

		$this->assertNotEmpty($state->errors, 'rollback result must land in state->errors');
		$this->assertFalse($state->restorePointCreated);
	}

	/**
	 * Test step 7 fault injection with failing rollback: loud inconsistency warning
	 * in state->errors (code 3102), original functional exception still rethrown.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep7RollbackFailureIsLoudAndOriginalExceptionRethrown(): void
	{
		$state = new BwRestoreState();
		$state->neededTables = ['#__bwpostman_campaigns'];
		$state->restorePointCreated = true;

		$this->modelMock->method('anewBwPostmanTablesNeutral')
			->willReturn(['ok' => true, 'message' => '']);
		$this->modelMock->method('reWriteTablesNeutral')
			->willReturn(['ok' => false, 'message' => 'rewrite boom']);
		$this->modelMock->method('restoreRestorePointNeutral')
			->willReturn(['ok' => false, 'message' => 'rollback boom']);

		$progress = [];
		$this->service->setProgressCallback(function ($data) use (&$progress) {
			$progress[] = $data;
		});

		try {
			$this->service->runStep(7, $state);
			$this->fail('Expected BwException');
		} catch (BwException $e) {
			$this->assertSame(1071, $e->getCode(), 'original functional exception must be rethrown');
		}

		$codes = array_column($state->errors, 'code');
		$this->assertContains(3102, $codes, 'failed rollback must add the loud 3102 entry to state->errors');

		$errorCallbacks = array_filter($progress, static fn ($p) => ($p['type'] ?? '') === 'error');
		$this->assertNotEmpty($errorCallbacks, 'failed rollback must fire an error callback');
	}

	/**
	 * Test that no rollback happens when the restore point was not created, or the
	 * code is outside the rollback ranges (1060-1200, 1340-1399).
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testNoRollbackWithoutRestorePointOrOutsideRollbackRange(): void
	{
		// Case 1: no restore point created
		$state = new BwRestoreState();
		$state->restorePointCreated = false;
		$this->modelMock->method('deleteSubAssetsNeutral')->willReturn(['ok' => false, 'message' => 'x']);
		$this->modelMock->expects($this->never())->method('restoreRestorePointNeutral');

		try {
			$this->service->runStep(6, $state);
			$this->fail('Expected BwException');
		} catch (BwException $e) {
			$this->assertSame(1060, $e->getCode());
		}

		// Case 2: restore point exists, but code 1015 is outside the rollback ranges
		$service2 = new BwMaintenanceRestoreCoreService($this->dbMock);
		$model2 = $this->createMock(MaintenanceModel::class);
		$service2->setMaintenanceModel($model2);

		$state2 = new BwRestoreState();
		$state2->neededTables = []; // step 7 throws 1015 before touching the model
		$state2->restorePointCreated = true;
		$model2->expects($this->never())->method('restoreRestorePointNeutral');

		try {
			$service2->runStep(7, $state2);
			$this->fail('Expected BwException');
		} catch (BwException $e) {
			$this->assertSame(1015, $e->getCode());
		}

		$this->assertTrue($state2->restorePointCreated, 'restorePointCreated stays true when no rollback ran');
	}

	/**
	 * Test step 8: installed table names land in the state.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep8CollectsInstalledTableNames(): void
	{
		$state = new BwRestoreState();

		$this->modelMock->method('getTableNamesFromDBNeutral')
			->willReturn([
				'ok' => true,
				'message' => '',
				'tables' => [
					['tableNameDb' => 'jos_bwpostman_campaigns', 'tableNameGeneric' => '#__bwpostman_campaigns'],
					['tableNameDb' => 'jos_bwpostman_subscribers', 'tableNameGeneric' => '#__bwpostman_subscribers'],
				],
			]);

		$result = $this->service->runStep(8, $state);

		$this->assertEquals(9, $result->currentStep);
		$this->assertEquals(['#__bwpostman_campaigns', '#__bwpostman_subscribers'], $result->installedTableNames);
	}

	/**
	 * Test step 8: model failure maps to BwException code 1080.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep8FailureThrows1080(): void
	{
		$state = new BwRestoreState();

		$this->modelMock->method('getTableNamesFromDBNeutral')
			->willReturn(['ok' => false, 'message' => 'db down', 'tables' => []]);

		try {
			$this->service->runStep(8, $state);
			$this->fail('Expected BwException');
		} catch (BwException $e) {
			$this->assertSame(1080, $e->getCode());
		}
	}

	/**
	 * Test step 9: needed table objects land in the state, checkTableNames delegates.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep9ChecksTableNames(): void
	{
		$state = new BwRestoreState();
		$state->installedTableNames = ['#__bwpostman_campaigns'];

		$tableObject = new \stdClass();
		$tableObject->name = '#__bwpostman_campaigns';

		$this->modelMock->method('getNeededTablesNeutral')
			->willReturn(['ok' => true, 'message' => '', 'tables' => [$tableObject]]);
		$this->modelMock->expects($this->once())->method('checkTableNamesNeutral')
			->with([$tableObject], $state->installedTableNames, 'check', $state)
			->willReturn(['ok' => true, 'message' => 'ok']);

		$result = $this->service->runStep(9, $state);

		$this->assertEquals(10, $result->currentStep);
		$this->assertSame([$tableObject], $result->neededTableObjects);
	}

	/**
	 * Test step 9: failure maps to BwException code 1090.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep9FailureThrows1090(): void
	{
		$state = new BwRestoreState();

		$this->modelMock->method('getNeededTablesNeutral')
			->willReturn(['ok' => true, 'message' => '', 'tables' => []]);
		$this->modelMock->method('checkTableNamesNeutral')
			->willReturn(['ok' => false, 'message' => 'names differ']);

		try {
			$this->service->runStep(9, $state);
			$this->fail('Expected BwException');
		} catch (BwException $e) {
			$this->assertSame(1090, $e->getCode());
		}
	}

	/**
	 * Test step 10: backup newer than installed version skips the column check with
	 * a warning only (same version gate as the GUI).
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep10SkipsColumnCheckWhenBackupNewer(): void
	{
		$state = new BwRestoreState();
		$state->backupVersion = '9.9.9';
		$tableObject = new \stdClass();
		$tableObject->name = '#__bwpostman_campaigns';
		$state->neededTableObjects = [$tableObject];

		$progress = [];
		$this->service->setProgressCallback(function ($data) use (&$progress) {
			$progress[] = $data;
		});

		$this->modelMock->method('getBwPostmanVersion')->willReturn('4.4.0');
		$this->modelMock->expects($this->never())->method('checkTableColumnsNeutral');

		$result = $this->service->runStep(10, $state);

		$this->assertEquals(11, $result->currentStep);

		$warnings = array_filter($progress, static fn ($p) => ($p['type'] ?? '') === 'warning');
		$this->assertNotEmpty($warnings, 'skipping the column check must fire a warning');
	}

	/**
	 * Test step 10: backup not newer than installed version checks all columns.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep10ChecksColumnsWhenBackupNotNewer(): void
	{
		$state = new BwRestoreState();
		$state->backupVersion = '4.4.0';
		$tableObject = new \stdClass();
		$tableObject->name = '#__bwpostman_campaigns';
		$state->neededTableObjects = [$tableObject];

		$this->modelMock->method('getBwPostmanVersion')->willReturn('4.4.0');
		$this->modelMock->expects($this->once())->method('checkTableColumnsNeutral')
			->willReturn(['ok' => true, 'message' => 'Column check finished']);

		$result = $this->service->runStep(10, $state);

		$this->assertEquals(11, $result->currentStep);
	}

	/**
	 * Test step 10: column check failure maps to BwException code 1100.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep10FailureThrows1100(): void
	{
		$state = new BwRestoreState();
		$state->backupVersion = '4.4.0';
		$tableObject = new \stdClass();
		$tableObject->name = '#__bwpostman_campaigns';
		$state->neededTableObjects = [$tableObject];

		$this->modelMock->method('getBwPostmanVersion')->willReturn('4.4.0');
		$this->modelMock->method('checkTableColumnsNeutral')
			->willReturn(['ok' => false, 'message' => 'Obsolete Columns Error']);

		try {
			$this->service->runStep(10, $state);
			$this->fail('Expected BwException');
		} catch (BwException $e) {
			$this->assertSame(1100, $e->getCode());
		}
	}

	/**
	 * Test step 11: failures are warnings, not errors (GUI parity) — no exception.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep11FailuresAreWarningsOnly(): void
	{
		$state = new BwRestoreState();

		$progress = [];
		$this->service->setProgressCallback(function ($data) use (&$progress) {
			$progress[] = $data;
		});

		$this->modelMock->method('checkAssetIdNeutral')->willReturn(['ok' => false, 'message' => 'a', 'messages' => []]);
		$this->modelMock->method('checkAssetParentIdNeutral')->willReturn(['ok' => false, 'message' => 'b']);
		$this->modelMock->method('checkUserIdsNeutral')->willReturn(['ok' => false, 'message' => 'c']);

		$result = $this->service->runStep(11, $state);

		$this->assertEquals(12, $result->currentStep);

		$warnings = array_filter($progress, static fn ($p) => ($p['type'] ?? '') === 'warning');
		$this->assertCount(3, $warnings, 'each failing check must fire one warning');
	}

	/**
	 * Test step 12: deleteRestorePoint failure is a warning only (GUI parity),
	 * recorded in state->errors with code 1370, restorePointCreated reset.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStep12DeleteRestorePointFailureIsWarningOnly(): void
	{
		$state = new BwRestoreState();
		$state->restorePointCreated = true;

		$this->modelMock->method('deleteRestorePointNeutral')
			->willReturn(['ok' => false, 'message' => 'drop failed']);

		$result = $this->service->runStep(12, $state);

		$this->assertEquals(13, $result->currentStep);
		$this->assertFalse($result->restorePointCreated);
		$this->assertContains(1370, array_column($result->errors, 'code'));
	}

	/**
	 * Test that steps 4-12 fail loudly when the model wiring is missing.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testRunStepWithoutModelThrowsRuntimeException(): void
	{
		$service = new BwMaintenanceRestoreCoreService($this->dbMock);
		$state = new BwRestoreState();
		$state->neededTables = ['#__bwpostman_campaigns'];

		$this->expectException(RuntimeException::class);

		$service->runStep(4, $state);
	}

	/**
	 * Test progress callback receives expected data.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testProgressCallbackReceivesData(): void
	{
		$state = new BwRestoreState();
		$state->currentStep = 5;
		$state->tablesTotal = 10;
		$state->tablesDone = 3;

		$receivedData = null;

		$this->service->setProgressCallback(function ($data) use (&$receivedData) {
			$receivedData = $data;
		});

		// Trigger a progress callback via step 1
		$this->service->runStep(1, $state);

		// After step 1, step should be 5 (the state's currentStep is passed through)
		$this->assertEquals(5, $receivedData['currentStep']);
		$this->assertEquals(12, $receivedData['totalSteps']);
		$this->assertArrayHasKey('message', $receivedData);
		$this->assertArrayHasKey('type', $receivedData);
		$this->assertArrayHasKey('context', $receivedData);
	}
}
