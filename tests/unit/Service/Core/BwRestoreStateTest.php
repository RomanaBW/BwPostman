<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests for BwRestoreState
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

use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwRestoreState;
use PHPUnit\Framework\TestCase;

/**
 * Test class for BwRestoreState.
 *
 * @since  4.4.0
 */
class BwRestoreStateTest extends TestCase
{
	/**
	 * Test that default state values are initialized correctly.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testDefaultValues(): void
	{
		$state = new BwRestoreState();

		$this->assertEquals(1, $state->currentStep);
		$this->assertIsArray($state->parsedTableNames);
		$this->assertEmpty($state->parsedTableNames);
		$this->assertIsArray($state->neededTables);
		$this->assertEmpty($state->neededTables);
		$this->assertIsArray($state->skippedTables);
		$this->assertEmpty($state->skippedTables);
		$this->assertEquals(0, $state->tablesTotal);
		$this->assertEquals(0, $state->tablesDone);
		$this->assertEquals(0, $state->currentTableIndex);
		$this->assertEquals('', $state->currentTable);
		$this->assertEquals('', $state->tmpFile);
		$this->assertEquals('', $state->dest);
		$this->assertIsArray($state->errors);
		$this->assertEmpty($state->errors);
	}

	/**
	 * Test that copy creates an independent copy.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testCopyCreatesIndependentCopy(): void
	{
		$state = new BwRestoreState();
		$state->currentStep = 5;
		$state->parsedTableNames = ['#__bwpostman_table1', '#__bwpostman_table2'];
		$state->tablesTotal = 10;

		$copy = $state->copy();

		// Verify copy has same values
		$this->assertEquals(5, $copy->currentStep);
		$this->assertEquals(['#__bwpostman_table1', '#__bwpostman_table2'], $copy->parsedTableNames);
		$this->assertEquals(10, $copy->tablesTotal);

		// Modify copy and verify original is unchanged
		$copy->currentStep = 6;
		$copy->parsedTableNames[] = '#__bwpostman_table3';

		$this->assertEquals(5, $state->currentStep);
		$this->assertCount(2, $state->parsedTableNames);
		$this->assertEquals(10, $state->tablesTotal);
	}

	/**
	 * Test that arrays are copied by value (not by reference).
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testArrayCopyIsByValue(): void
	{
		$state = new BwRestoreState();
		$state->skippedTables = [
			['table' => '#__bwpostman_skip1', 'reason' => 'test']
		];

		$copy = $state->copy();

		// Add to copy's array
		$copy->skippedTables[] = ['table' => '#__bwpostman_skip2', 'reason' => 'test2'];

		// Original should not be affected
		$this->assertCount(1, $state->skippedTables);
		$this->assertCount(2, $copy->skippedTables);
	}

	/**
	 * Test setting table-related properties.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testTableProperties(): void
	{
		$state = new BwRestoreState();

		$state->parsedTableNames = ['#__bwpostman_campaigns', '#__bwpostman_subscribers'];
		$state->neededTables = ['#__bwpostman_campaigns'];
		$state->tablesTotal = 2;
		$state->tablesDone = 1;
		$state->currentTable = '#__bwpostman_campaigns';
		$state->currentTableIndex = 0;

		$this->assertCount(2, $state->parsedTableNames);
		$this->assertCount(1, $state->neededTables);
		$this->assertEquals(2, $state->tablesTotal);
		$this->assertEquals(1, $state->tablesDone);
		$this->assertEquals('#__bwpostman_campaigns', $state->currentTable);
		$this->assertEquals(0, $state->currentTableIndex);
	}

	/**
	 * Test setting file-related properties.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testFileProperties(): void
	{
		$state = new BwRestoreState();

		$state->tmpFile = '/tmp/bwpostman_tmp.sql';
		$state->dest = '/tmp/bwpostman_dest.zip';

		$this->assertEquals('/tmp/bwpostman_tmp.sql', $state->tmpFile);
		$this->assertEquals('/tmp/bwpostman_dest.zip', $state->dest);
	}

	/**
	 * Test error tracking.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testErrorTracking(): void
	{
		$state = new BwRestoreState();

		$state->errors[] = ['code' => 3100, 'message' => 'Test error 1'];
		$state->errors[] = ['code' => 3101, 'message' => 'Test error 2'];

		$this->assertCount(2, $state->errors);
		$this->assertEquals(3100, $state->errors[0]['code']);
		$this->assertEquals('Test error 1', $state->errors[0]['message']);
		$this->assertEquals(3101, $state->errors[1]['code']);
		$this->assertEquals('Test error 2', $state->errors[1]['message']);
	}

	/**
	 * Test step progression.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testStepProgression(): void
	{
		$state = new BwRestoreState();

		$state->currentStep = 1;
		$this->assertEquals(1, $state->currentStep);

		$state->currentStep = 7;
		$this->assertEquals(7, $state->currentStep);

		$state->currentStep = 12;
		$this->assertEquals(12, $state->currentStep);
	}

	/**
	 * Test that the backup context fields (steps 4-12) have correct defaults.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testBackupContextDefaults(): void
	{
		$state = new BwRestoreState();

		$this->assertIsArray($state->generals);
		$this->assertEmpty($state->generals);
		$this->assertEquals('', $state->backupVersion);
		$this->assertIsArray($state->comAssets);
		$this->assertEmpty($state->comAssets);
		$this->assertIsArray($state->userGroups);
		$this->assertEmpty($state->userGroups);
		$this->assertIsArray($state->modifiedAssets);
		$this->assertEmpty($state->modifiedAssets);
		$this->assertIsArray($state->neededTableObjects);
		$this->assertEmpty($state->neededTableObjects);
		$this->assertIsArray($state->installedTableNames);
		$this->assertEmpty($state->installedTableNames);
		$this->assertFalse($state->restorePointCreated);
	}

	/**
	 * Test setting the backup context fields (steps 4-12).
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testBackupContextProperties(): void
	{
		$state = new BwRestoreState();

		$tableObject = new \stdClass();
		$tableObject->name = '#__bwpostman_campaigns';

		$state->generals = ['BwPostmanVersion' => '4.4.0', 'SaveDate' => '2026-11-28_10:00'];
		$state->backupVersion = '4.4.0';
		$state->comAssets = [['name' => 'com_bwpostman', 'rules' => '{}']];
		$state->userGroups = [['id' => 8, 'title' => 'Administrator']];
		$state->modifiedAssets = ['#__bwpostman_campaigns' => [['rules' => '{}']]];
		$state->neededTableObjects = [$tableObject];
		$state->installedTableNames = ['#__bwpostman_campaigns', '#__bwpostman_subscribers'];
		$state->restorePointCreated = true;

		$this->assertEquals('4.4.0', $state->generals['BwPostmanVersion']);
		$this->assertEquals('2026-11-28_10:00', $state->generals['SaveDate']);
		$this->assertEquals('4.4.0', $state->backupVersion);
		$this->assertCount(1, $state->comAssets);
		$this->assertCount(1, $state->userGroups);
		$this->assertCount(1, $state->modifiedAssets);
		$this->assertSame($tableObject, $state->neededTableObjects[0]);
		$this->assertCount(2, $state->installedTableNames);
		$this->assertTrue($state->restorePointCreated);
	}

	/**
	 * Test that copy() also copies the backup context fields by value.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testCopyIncludesBackupContext(): void
	{
		$state = new BwRestoreState();
		$state->generals = ['BwPostmanVersion' => '4.4.0'];
		$state->backupVersion = '4.4.0';
		$state->comAssets = [['name' => 'com_bwpostman']];
		$state->userGroups = [['id' => 8]];
		$state->modifiedAssets = ['t' => ['a']];
		$state->neededTableObjects = [new \stdClass()];
		$state->installedTableNames = ['#__bwpostman_campaigns'];
		$state->restorePointCreated = true;

		$copy = $state->copy();

		$this->assertEquals('4.4.0', $copy->backupVersion);
		$this->assertEquals(['BwPostmanVersion' => '4.4.0'], $copy->generals);
		$this->assertEquals([['name' => 'com_bwpostman']], $copy->comAssets);
		$this->assertEquals([['id' => 8]], $copy->userGroups);
		$this->assertEquals(['t' => ['a']], $copy->modifiedAssets);
		$this->assertCount(1, $copy->neededTableObjects);
		$this->assertEquals(['#__bwpostman_campaigns'], $copy->installedTableNames);
		$this->assertTrue($copy->restorePointCreated);

		// Modify copy, original must stay unchanged
		$copy->comAssets[] = ['name' => 'other'];
		$copy->installedTableNames[] = '#__bwpostman_subscribers';
		$copy->restorePointCreated = false;

		$this->assertCount(1, $state->comAssets);
		$this->assertCount(1, $state->installedTableNames);
		$this->assertTrue($state->restorePointCreated);
	}
}
