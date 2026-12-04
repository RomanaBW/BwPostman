<?php
/**
 * BwPostman Component
 *
 * Unit tests for the CLI exit code mapping in BwPostmanErrorCodes.
 *
 * @version %%version_number%%
 * @package BwPostman-Unit
 * @subpackage Service
 *
 * @since 4.4.0
 */

namespace BoldtWebservice\Component\BwPostman\Unit\Service;

use BoldtWebservice\Component\BwPostman\Administrator\Exception\BwPostmanRestoreException;
use BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwException;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwPostmanErrorCodes;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Tests for BwPostmanErrorCodes::toExitCodeForThrowable() and the exit code
 * constants: 0 success, 1 expected validation/domain errors (incl. restore
 * core 3100/3101 and BwException 1010-1370), 254 init errors, 255 fatal.
 *
 * @since 4.4.0
 */
class BwPostmanErrorCodesExitMappingTest extends TestCase
{
	/**
	 * Restore core exceptions (codes 3100-3199) are expected domain errors -> exit 1.
	 *
	 * @return void
	 *
	 * @since 4.4.0
	 */
	public function testRestoreCoreExceptionMapsToFunctionalError(): void
	{
		$this->assertSame(
			BwPostmanErrorCodes::EXIT_FUNCTIONAL_ERROR,
			BwPostmanErrorCodes::toExitCodeForThrowable(new BwPostmanRestoreException('no tables in backup', 3100))
		);
		$this->assertSame(
			BwPostmanErrorCodes::EXIT_FUNCTIONAL_ERROR,
			BwPostmanErrorCodes::toExitCodeForThrowable(new BwPostmanRestoreException('no needed tables', 3101))
		);
	}

	/**
	 * BwException with internal domain codes (1010-1370, 2001-2005) -> exit 1.
	 *
	 * @return void
	 *
	 * @since 4.4.0
	 */
	public function testBwExceptionDomainCodesMapToFunctionalError(): void
	{
		foreach ([1010, 1370, 2004] as $code) {
			$this->assertSame(
				BwPostmanErrorCodes::EXIT_FUNCTIONAL_ERROR,
				BwPostmanErrorCodes::toExitCodeForThrowable(new BwException('domain error', $code)),
				"Internal code $code must map to exit 1"
			);
		}
	}

	/**
	 * BwException with a non-domain code -> exit 255 (fatal, self-caught).
	 *
	 * @return void
	 *
	 * @since 4.4.0
	 */
	public function testUnknownBwExceptionCodeMapsToFatal(): void
	{
		$this->assertSame(
			BwPostmanErrorCodes::EXIT_FATAL_ERROR,
			BwPostmanErrorCodes::toExitCodeForThrowable(new BwException('unexpected', 9999))
		);
	}

	/**
	 * BwException code 10199 (temp buffer file, thrown by MaintenanceModel::getBufferFile())
	 * lies outside the 1000-2999 range but is a functional error -> exit 1.
	 * The thrown code itself is NOT changed.
	 *
	 * @return void
	 *
	 * @since 4.4.0
	 */
	public function testBwExceptionBufferFileCode10199MapsToFunctionalError(): void
	{
		$this->assertSame(
			BwPostmanErrorCodes::EXIT_FUNCTIONAL_ERROR,
			BwPostmanErrorCodes::toExitCodeForThrowable(new BwException('buffer file not writable', 10199))
		);
	}

	/**
	 * Any other throwable -> exit 255. An unhandled throwable would land at the
	 * process as exit 1 (Joomla console maps 0 to 1), so the driver must map
	 * fatal cases to 255 itself.
	 *
	 * @return void
	 *
	 * @since 4.4.0
	 */
	public function testGenericThrowableMapsToFatal(): void
	{
		$this->assertSame(
			BwPostmanErrorCodes::EXIT_FATAL_ERROR,
			BwPostmanErrorCodes::toExitCodeForThrowable(new RuntimeException('boom'))
		);
	}

	/**
	 * The exit code constants and the int-based toExitCode() stay consistent.
	 *
	 * @return void
	 *
	 * @since 4.4.0
	 */
	public function testExitCodeConstantsAndToExitCode(): void
	{
		$this->assertSame(0, BwPostmanErrorCodes::EXIT_SUCCESS);
		$this->assertSame(1, BwPostmanErrorCodes::EXIT_FUNCTIONAL_ERROR);
		$this->assertSame(254, BwPostmanErrorCodes::EXIT_INIT_ERROR);
		$this->assertSame(255, BwPostmanErrorCodes::EXIT_FATAL_ERROR);

		$this->assertSame(BwPostmanErrorCodes::EXIT_FUNCTIONAL_ERROR, BwPostmanErrorCodes::toExitCode(1010));
		$this->assertSame(BwPostmanErrorCodes::EXIT_FUNCTIONAL_ERROR, BwPostmanErrorCodes::toExitCode(2004));
		$this->assertSame(BwPostmanErrorCodes::EXIT_FUNCTIONAL_ERROR, BwPostmanErrorCodes::toExitCode(3100));
	}
}
