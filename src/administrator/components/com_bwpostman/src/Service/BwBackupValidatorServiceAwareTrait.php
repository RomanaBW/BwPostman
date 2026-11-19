<?php
/**
 * BwPostman component
 *
 * Backup validator service aware trait.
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
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

namespace BoldtWebservice\Component\BwPostman\Administrator\Service;

/**
 * Trait for classes that are aware of the backup validator service.
 * Provides the property and setter method for the service.
 *
 * @package BwPostman-Admin
 * @since 4.4.0
 */
trait BwBackupValidatorServiceAwareTrait
{
    /**
     * The backup validator service
     *
     * @var BwBackupValidatorInterface|null
     * @since 4.4.0
     */
    protected ?BwBackupValidatorInterface $backupValidatorService = null;

    /**
     * Set the backup validator service.
     *
     * @param BwBackupValidatorInterface $backupValidatorService The backup validator service
     *
     * @return void
     *
     * @since 4.4.0
     */
    public function setBackupValidatorService(BwBackupValidatorInterface $backupValidatorService): void
    {
        $this->backupValidatorService = $backupValidatorService;
    }
}
