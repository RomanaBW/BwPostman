<?php
/**
 * BwPostman Newsletter Component
 *
 * BwPostman component restore state class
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

namespace BoldtWebservice\Component\BwPostman\Administrator\Service\Core;

/**
 * State carrier for the restore process.
 *
 * Contains all information that must persist between restore steps.
 * No session keys, no HTML strings.
 * All table names use abstract #__ prefix (not concrete database prefix).
 *
 * @since  4.4.0
 */
class BwRestoreState
{
	// ========== Progress ==========

	/**
	 * Current step number (1-12)
	 *
	 * @var   integer
	 *
	 * @since  4.4.0
	 */
	public int $currentStep = 1;

	// ========== Tables ==========

	/**
	 * All tables from the backup file (parsed in step 2)
	 * Abstract names with #__ prefix.
	 *
	 * @var   array<int, string>
	 *
	 * @since  4.4.0
	 */
	public array $parsedTableNames = [];

	/**
	 * Tables needed for restore (after reduction in step 3)
	 * Abstract names with #__ prefix.
	 *
	 * @var   array<int, string>
	 *
	 * @since  4.4.0
	 */
	public array $neededTables = [];

	/**
	 * Tables skipped during reduction with reason.
	 *
	 * @var   array<int, array{table: string, reason: string, extension?: string}>
	 *
	 * @since  4.4.0
	 */
	public array $skippedTables = [];

	/**
	 * Total number of tables to process (after reduction)
	 *
	 * @var   integer
	 *
	 * @since  4.4.0
	 */
	public int $tablesTotal = 0;

	/**
	 * Number of tables already processed
	 *
	 * @var   integer
	 *
	 * @since  4.4.0
	 */
	public int $tablesDone = 0;

	/**
	 * Current table index in step 7 loop
	 *
	 * @var   integer
	 *
	 * @since  4.4.0
	 */
	public int $currentTableIndex = 0;

	/**
	 * Name of the current table being processed
	 * Abstract name with #__ prefix.
	 *
	 * @var   string
	 *
	 * @since  4.4.0
	 */
	public string $currentTable = '';

	// ========== Files ==========

	/**
	 * Path to the temporary file with table data
	 *
	 * @var   string
	 *
	 * @since  4.4.0
	 */
	public string $tmpFile = '';

	/**
	 * Destination file (for ZIP extraction)
	 *
	 * @var   string
	 *
	 * @since  4.4.0
	 */
	public string $dest = '';

	// ========== Errors ==========

	/**
	 * List of errors during restore process.
	 *
	 * @var   array<int, array{code: int, message: string}>
	 *
	 * @since  4.4.0
	 */
	public array $errors = [];

	/**
	 * Create a copy of this state.
	 *
	 * @return  self
	 *
	 * @since  4.4.0
	 */
	public function copy(): self
	{
		$copy = new self();

		foreach (get_object_vars($this) as $key => $value)
		{
			$copy->{$key} = is_object($value) ? clone $value : $value;
		}

		return $copy;
	}
}
