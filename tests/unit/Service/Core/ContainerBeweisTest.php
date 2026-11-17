<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests for container resolution proof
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

use BoldtWebservice\Component\BwPostman\Administrator\Exception\BwPostmanRestoreException;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwMaintenanceRestoreCoreService;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwMaintenanceRestoreCoreServiceInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwRestoreState;
use PHPUnit\Framework\TestCase;

/**
 * Test class for container resolution proof.
 *
 * This test verifies that the service classes can be properly instantiated
 * and that the autoloader correctly loads them.
 *
 * @since  4.4.0
 */
class ContainerBeweisTest extends TestCase
{
	/**
	 * Test that BwRestoreState class exists and can be instantiated.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testBwRestoreStateClassExists(): void
	{
		$this->assertTrue(
			class_exists(BwRestoreState::class),
			"Class BwRestoreState should exist"
		);

		$state = new BwRestoreState();
		$this->assertInstanceOf(BwRestoreState::class, $state);
	}

	/**
	 * Test that BwRestoreState has all required properties.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testBwRestoreStateHasRequiredProperties(): void
	{
		$state = new BwRestoreState();

		$requiredProperties = [
			'currentStep',
			'parsedTableNames',
			'neededTables',
			'skippedTables',
			'tablesTotal',
			'tablesDone',
			'currentTableIndex',
			'currentTable',
			'tmpFile',
			'dest',
			'errors',
		];

		foreach ($requiredProperties as $property) {
			$this->assertTrue(property_exists($state, $property), "Property $property should exist");
		}
	}

	/**
	 * Test that BwRestoreState copy method works.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testBwRestoreStateCopyMethod(): void
	{
		$state = new BwRestoreState();
		$state->currentStep = 5;

		$copy = $state->copy();

		$this->assertEquals(5, $copy->currentStep);
		$this->assertNotSame($state, $copy);
	}

	/**
	 * Test that BwMaintenanceRestoreCoreServiceInterface exists.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testBwMaintenanceRestoreCoreServiceInterfaceExists(): void
	{
		$this->assertTrue(
			interface_exists(BwMaintenanceRestoreCoreServiceInterface::class),
			"Interface BwMaintenanceRestoreCoreServiceInterface should exist"
		);
	}

	/**
	 * Test that BwMaintenanceRestoreCoreService class exists.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testBwMaintenanceRestoreCoreServiceClassExists(): void
	{
		$this->assertTrue(
			class_exists(BwMaintenanceRestoreCoreService::class),
			"Class BwMaintenanceRestoreCoreService should exist"
		);
	}

	/**
	 * Test that BwMaintenanceRestoreCoreService implements the interface.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testBwMaintenanceRestoreCoreServiceImplementsInterface(): void
	{
		$reflection = new \ReflectionClass(BwMaintenanceRestoreCoreService::class);

		$this->assertTrue(
			$reflection->implementsInterface(BwMaintenanceRestoreCoreServiceInterface::class),
			"BwMaintenanceRestoreCoreService should implement BwMaintenanceRestoreCoreServiceInterface"
		);
	}

	/**
	 * Test that BwMaintenanceRestoreCoreService has required methods.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testBwMaintenanceRestoreCoreServiceHasRequiredMethods(): void
	{
		$reflection = new \ReflectionClass(BwMaintenanceRestoreCoreService::class);

		$requiredMethods = ['setProgressCallback', 'runStep'];

		foreach ($requiredMethods as $method) {
			$this->assertTrue(
				$reflection->hasMethod($method),
				"BwMaintenanceRestoreCoreService should have method {$method}"
			);
		}
	}

	/**
	 * Test that BwPostmanRestoreException class exists.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testBwPostmanRestoreExceptionClassExists(): void
	{
		$this->assertTrue(
			class_exists(BwPostmanRestoreException::class),
			"Class BwPostmanRestoreException should exist"
		);
	}

	/**
	 * Test that BwPostmanRestoreException extends Exception.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testBwPostmanRestoreExceptionExtendsException(): void
	{
		$reflection = new \ReflectionClass(BwPostmanRestoreException::class);

		$this->assertTrue(
			$reflection->isSubclassOf(\Exception::class),
			"BwPostmanRestoreException should extend Exception"
		);
	}

	/**
	 * Test that all classes are in the correct namespace.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testClassesAreInCorrectNamespace(): void
	{
		// Test BwRestoreState
		$reflection = new \ReflectionClass(BwRestoreState::class);
		$this->assertStringStartsWith(
			'BoldtWebservice\\Component\\BwPostman\\Administrator\\Service\\Core',
			$reflection->getNamespaceName()
		);

		// Test BwMaintenanceRestoreCoreServiceInterface
		$reflection = new \ReflectionClass(BwMaintenanceRestoreCoreServiceInterface::class);
		$this->assertStringStartsWith(
			'BoldtWebservice\\Component\\BwPostman\\Administrator\\Service\\Core',
			$reflection->getNamespaceName()
		);

		// Test BwMaintenanceRestoreCoreService
		$reflection = new \ReflectionClass(BwMaintenanceRestoreCoreService::class);
		$this->assertStringStartsWith(
			'BoldtWebservice\\Component\\BwPostman\\Administrator\\Service\\Core',
			$reflection->getNamespaceName()
		);

		// Test BwPostmanRestoreException
		$reflection = new \ReflectionClass(BwPostmanRestoreException::class);
		$this->assertStringStartsWith(
			'BoldtWebservice\\Component\\BwPostman\\Administrator\\Exception',
			$reflection->getNamespaceName()
		);
	}

	/**
	 * Test that service can be instantiated with a mock database driver.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testServiceCanBeInstantiatedWithMockDatabase(): void
	{
		$mockDb = $this->createMock(\Joomla\Database\DatabaseDriver::class);

		$service = new BwMaintenanceRestoreCoreService($mockDb);

		$this->assertInstanceOf(BwMaintenanceRestoreCoreService::class, $service);
		$this->assertInstanceOf(BwMaintenanceRestoreCoreServiceInterface::class, $service);
	}
}
