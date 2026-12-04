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
use BoldtWebservice\Component\BwPostman\Administrator\Model\MaintenanceModel;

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
	 * Set the maintenance model the core delegates to for steps 4-12.
	 *
	 * Deliberate circular wiring model <-> core: the model receives this core via
	 * the aware trait, the core receives the model here. Both directions are set in
	 * one place (BwPostmanMVCFactory::injectServices()), so GUI and CLI share the
	 * same pair and no second restore path can emerge.
	 *
	 * @param   MaintenanceModel  $maintenanceModel  The maintenance model
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function setMaintenanceModel(MaintenanceModel $maintenanceModel): void;

	/**
	 * Run a single restore step.
	 *
	 * @param   int              $step   The step number to run (1-12)
	 * @param   BwRestoreState   $state  The current restore state
	 * @return  BwRestoreState  The updated state
	 * @throws  BwPostmanRestoreException  If no tables found in backup (step 2, code 3100) or no needed tables (step 3, code 3101)
	 * @throws  \BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwException  Functional errors of the steps 4-12 with GUI Codes (1040-1370)
	 *
	 * @since   4.4.0
	 */
	public function runStep(int $step, BwRestoreState $state): BwRestoreState;

	/**
	 * Call a neutral model variant with output buffering: residual echo of the
	 * delegated call is buffered and discarded, so no HTML reaches the CLI output.
	 * The return value of the call is passed through unchanged.
	 *
	 * @param   callable  $call  The model call, returns the neutral result array
	 * @return  array  The neutral result array
	 *
	 * @since   4.4.0
	 */
	public function callModelNeutral(callable $call): array;
}
