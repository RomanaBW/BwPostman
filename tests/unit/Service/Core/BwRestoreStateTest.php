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
 * @license GNU/GPL, see LICENCE.txt
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public Licence as published by
 * the Free Software Foundation, either version 3 of the Licence or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public Licence for more details.
 *
 * You should have received a copy of the GNU General Public Licence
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
}
