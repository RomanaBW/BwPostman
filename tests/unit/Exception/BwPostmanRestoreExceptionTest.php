<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests for BwPostmanRestoreException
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

namespace BwPostmanTests\Unit\Exception;

use BoldtWebservice\Component\BwPostman\Administrator\Exception\BwPostmanRestoreException;
use Exception;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Test class for BwPostmanRestoreException.
 *
 * @since  4.4.0
 */
class BwPostmanRestoreExceptionTest extends TestCase
{
	/**
	 * Test that exception can be instantiated with message and error code.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testExceptionInstantiation(): void
	{
		$exception = new BwPostmanRestoreException('Test error message', 3100);

		$this->assertInstanceOf(BwPostmanRestoreException::class, $exception);
		$this->assertInstanceOf(Exception::class, $exception);
		$this->assertInstanceOf(Throwable::class, $exception);
	}

	/**
	 * Test that exception has correct message.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testExceptionMessage(): void
	{
		$message = 'Restoration failed due to missing tables';
		$exception = new BwPostmanRestoreException($message, 3100);

		$this->assertEquals($message, $exception->getMessage());
	}

	/**
	 * Test that exception has correct error code.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testExceptionErrorCode(): void
	{
		$exception = new BwPostmanRestoreException('Test error', 3100);
		$this->assertEquals(3100, $exception->getErrorCode());

		$exception = new BwPostmanRestoreException('Another error', 3101);
		$this->assertEquals(3101, $exception->getErrorCode());
	}

	/**
	 * Test exception with previous throwable.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testExceptionWithPrevious(): void
	{
		$previous = new Exception('Previous error');
		$exception = new BwPostmanRestoreException('Current error', 3100, $previous);

		$this->assertSame($previous, $exception->getPrevious());
		$this->assertEquals('Current error', $exception->getMessage());
		$this->assertEquals(3100, $exception->getErrorCode());
	}

	/**
	 * Test exception with null previous.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testExceptionWithNullPrevious(): void
	{
		$exception = new BwPostmanRestoreException('Test error', 3100, null);

		$this->assertNull($exception->getPrevious());
	}

	/**
	 * Test error codes in the 3100-3199 range.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testErrorCodesInRange(): void
	{
		// Test boundary values
		$exception = new BwPostmanRestoreException('Test', 3100);
		$this->assertEquals(3100, $exception->getErrorCode());

		$exception = new BwPostmanRestoreException('Test', 3199);
		$this->assertEquals(3199, $exception->getErrorCode());

		// Test middle value
		$exception = new BwPostmanRestoreException('Test', 3150);
		$this->assertEquals(3150, $exception->getErrorCode());
	}

	/**
	 * Test that error code can be any integer.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testErrorCodeCanBeAnyInteger(): void
	{
		$exception = new BwPostmanRestoreException('Test', 0);
		$this->assertEquals(0, $exception->getErrorCode());

		$exception = new BwPostmanRestoreException('Test', 1000);
		$this->assertEquals(1000, $exception->getErrorCode());

		$exception = new BwPostmanRestoreException('Test', 9999);
		$this->assertEquals(9999, $exception->getErrorCode());
	}

	/**
	 * Test exception string representation.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testExceptionStringRepresentation(): void
	{
		$exception = new BwPostmanRestoreException('Test error', 3100);

		$string = (string) $exception;
		$this->assertStringContainsString('Test error', $string);
	}

	/**
	 * Test that exception class has correct namespace.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testExceptionNamespace(): void
	{
		$reflection = new \ReflectionClass(BwPostmanRestoreException::class);

		$this->assertEquals(
			'BoldtWebservice\\Component\\BwPostman\\Administrator\\Exception',
			$reflection->getNamespaceName()
		);
	}

	/**
	 * Test that exception class extends Exception.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testExceptionExtendsException(): void
	{
		$reflection = new \ReflectionClass(BwPostmanRestoreException::class);

		$this->assertTrue($reflection->isSubclassOf(Exception::class));
	}

	/**
	 * Test that exception has the errorCode property.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testExceptionHasErrorCodeProperty(): void
	{
		$reflection = new \ReflectionClass(BwPostmanRestoreException::class);

		$property = $reflection->getProperty('errorCode');
		$property->setAccessible(true);

		$exception = new BwPostmanRestoreException('Test', 3100);
		$errorCode = $property->getValue($exception);

		$this->assertEquals(3100, $errorCode);
	}

	/**
	 * Test that errorCode property is private.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testErrorCodePropertyIsPrivate(): void
	{
		$reflection = new \ReflectionClass(BwPostmanRestoreException::class);

		$property = $reflection->getProperty('errorCode');

		$this->assertTrue($property->isPrivate());
	}

	/**
	 * Test exception chaining.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function testExceptionChaining(): void
	{
		$rootCause = new Exception('Root cause');
		$middleCause = new BwPostmanRestoreException('Middle cause', 3100, $rootCause);
		$topCause = new BwPostmanRestoreException('Top cause', 3101, $middleCause);

		// Check that we can traverse the chain
		$this->assertSame($middleCause, $topCause->getPrevious());
		$this->assertSame($rootCause, $middleCause->getPrevious());
		$this->assertNull($rootCause->getPrevious());
	}
}
