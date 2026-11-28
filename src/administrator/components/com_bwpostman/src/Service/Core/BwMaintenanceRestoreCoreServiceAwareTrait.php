<?php
/**
 * BwPostman component
 *
 * Restore core service – aware trait.
 *
 * @version %%version_number%%
 * @package BwPostman-Admin
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENSE.txt
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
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

use RuntimeException;

/**
 * Trait for classes that require the restore core service.
 * Provides default implementation of setRestoreCoreService method.
 *
 * @package BwPostman-Admin
 * @since 4.4.0
 */
trait BwMaintenanceRestoreCoreServiceAwareTrait
{
	/**
	 * @var   BwMaintenanceRestoreCoreServiceInterface|null
	 *
	 * @since 4.4.0
	 */
	private ?BwMaintenanceRestoreCoreServiceInterface $restoreCoreService = null;

	/**
	 * @inheritDoc
	 *
	 * @since 4.4.0
	 */
	public function setRestoreCoreService(BwMaintenanceRestoreCoreServiceInterface $restoreCoreService): void
	{
		$this->restoreCoreService = $restoreCoreService;
	}

	/**
	 * Get the restore core service.
	 *
	 * @return  BwMaintenanceRestoreCoreServiceInterface
	 *
	 * @throws  RuntimeException  If restore core service has not been injected.
	 *
	 * @since   4.4.0
	 */
	public function getRestoreCoreService(): BwMaintenanceRestoreCoreServiceInterface
	{
		if ($this->restoreCoreService === null) {
			throw new RuntimeException('Restore core service has not been injected. Ensure the model is created through BwPostmanMVCFactory.');
		}

		return $this->restoreCoreService;
	}
}
