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
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwMaintenanceRestoreCoreService;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwRestoreState;
use Joomla\Database\DatabaseDriver;
use Joomla\Database\DatabaseQuery;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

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
	 * Test that steps 4-12 increment currentStep.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testSteps4To12IncrementStep(): void
	{
		$state = new BwRestoreState();

		// Test each step from 4 to 12
		for ($step = 4; $step <= 12; $step++) {
			$result = $this->service->runStep($step, $state);
			$this->assertEquals($step + 1, $result->currentStep);
		}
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
