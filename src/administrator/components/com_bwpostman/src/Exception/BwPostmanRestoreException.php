<?php
/**
 * BwPostman Newsletter Component
 *
 * BwPostman component restore exception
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

namespace BoldtWebservice\Component\BwPostman\Administrator\Exception;

use Exception;
use Throwable;

/**
 * Exception for restore errors with error code.
 *
 * This exception is thrown by the restore core service when a non-recoverable error occurs.
 * Drivers catch this exception and map it to appropriate exit codes or error responses.
 *
 * Note: State context was removed from the exception design because:
 * - The state is already maintained in the BwRestoreState object held by the driver
 * - Including state in the exception would duplicate information
 * - The driver has access to the current state when catching the exception
 *
 * @since  4.4.0
 */
class BwPostmanRestoreException extends Exception
{
	/**
	 * The error code (from the 3100-3199 range for core restore errors).
	 *
	 * @var   integer
	 *
	 * @since  4.4.0
	 */
	private int $errorCode;

	/**
	 * Constructor.
	 *
	 * @param   string         $message    The error message (localized)
	 * @param   int            $errorCode  The error code (3100-3199 range)
	 * @param   Throwable|null $previous   The previous throwable used for exception chaining
	 *
	 * @since   4.4.0
	 */
	public function __construct(string $message, int $errorCode, ?Throwable $previous = null)
	{
		parent::__construct($message, $errorCode, $previous);
		$this->errorCode = $errorCode;
	}

	/**
	 * Get the error code.
	 *
	 * @return  integer
	 *
	 * @since  4.4.0
	 */
	public function getErrorCode(): int
	{
		return $this->errorCode;
	}
}
