<?php
/**
 * BwPostman Newsletter Component
 *
 * BwPostman component restore core service interface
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

namespace BoldtWebservice\Component\BwPostman\Administrator\Service\Core;

use BoldtWebservice\Component\BwPostman\Administrator\Exception\BwPostmanRestoreException;

/**
 * Interface for the maintenance restore core service.
 *
 * This service provides the business logic for restoring BwPostman tables from backup files.
 *
 * @since  4.4.0
 */
interface BwMaintenanceRestoreCoreServiceInterface
{
	/**
	 * Set the progress callback for neutral messages.
	 *
	 * @param   callable $callback  The callback function
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function setProgressCallback(callable $callback): void;

	/**
	 * Run a single restore step.
	 *
	 * @param   int              $step   The step number to run (1-12)
	 * @param   BwRestoreState   $state  The current restore state
	 * @return  BwRestoreState  The updated state
	 * @throws  BwPostmanRestoreException  If no tables found in backup (step 2, code 3100) or no needed tables (step 3, code 3101)
	 *
	 * @since   4.4.0
	 */
	public function runStep(int $step, BwRestoreState $state): BwRestoreState;
}
