<?php

/**
 * BwPostman component
 *
 * User state service – Aware trait.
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

namespace BoldtWebservice\Component\BwPostman\Administrator\Service;

/**
 * Trait for classes that consume the User state service
 *
 * @since   4.4.0
 */
trait BwUserStateServiceAwareTrait
{
    /**
     * The User state service
     *
     * @var    BwUserStateInterface|null
     *
     * @since  4.4.0
     */
    protected ?BwUserStateInterface $userStateService = null;

    /**
     * Gets the User state service.
     *
     * @return BwUserStateInterface
     *
     * @since  4.4.0
     * @throws \RuntimeException If User state service has not been injected.
     */
    public function getUserState(): BwUserStateInterface
    {
        if ($this->userStateService === null) {
            throw new \RuntimeException('User state service has not been injected. Ensure the model is created through BwPostmanMVCFactory.');
        }
        return $this->userStateService;
    }

    /**
     * Sets the User state service
     *
     * @param   BwUserStateInterface  $service  The service instance.
     *
     * @return  void
     *
     * @since   4.4.0
     */
    public function setUserState(BwUserStateInterface $service): void
    {
        $this->userStateService = $service;
    }
}
