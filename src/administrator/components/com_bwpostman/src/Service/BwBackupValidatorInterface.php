<?php
/**
 * BwPostman component
 *
 * Backup validator service – interface.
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

use SimpleXMLElement;

/**
 * Backup validator service interface.
 * Provides validation layers for backup XML files before delivery.
 *
 * @package BwPostman-Admin
 * @since 4.4.0
 */
interface BwBackupValidatorInterface
{
    /**
     * Validate backup XML through all three layers.
     *
     * Layer A: XML well-formedness and structure validation (same as restore)
     * Layer B: Plausibility validation (tables count, structure + data presence)
     * Layer C: Error marker scan (outside CDATA/dataset areas, XML declaration check)
     *
     * @param string $xmlString The XML content to validate
     * @param string $filePath  The file path for error messages
     *
     * @return void
     *
     * @throws \BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwException
     *         With error codes:
     *         - 1405: XML declaration missing
     *         - 1013/1014/1015: XML structure validation failed
     *         - 1403: Plausibility validation failed
     *         - 1404: Error marker found
     *
     * @since 4.4.0
     */
    public function validateBackup(string $xmlString, string $filePath): void;

    /**
     * Layer A: Validate XML well-formedness and structure.
     * Uses the same validation logic as the restore process.
     *
     * @param string $xmlString The XML content to validate
     * @param string $filePath  The file path for error messages
     *
     * @return void
     *
     * @throws \BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwException
     *         With error code 1402
     *
     * @since 4.4.0
     */
    public function validateStructure(string $xmlString, string $filePath): void;

    /**
     * Layer B: Validate plausibility of backup content.
     *
     * @param SimpleXMLElement $xml The parsed XML element
     *
     * @return void
     *
     * @throws \BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwException
     *         With error code 1403
     *
     * @since 4.4.0
     */
    public function validatePlausibility(SimpleXMLElement $xml): void;

    /**
     * Layer C: Scan for error markers in backup content.
     * Only scans text areas outside of CDATA sections and dataset content.
     * Also verifies XML declaration is present.
     *
     * @param string $xmlString The XML content to scan
     *
     * @return void
     *
     * @throws \BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwException
     *         With error codes:
     *         - 1405: XML declaration missing
     *         - 1404: Error marker found
     *
     * @since 4.4.0
     */
    public function validateErrorMarkers(string $xmlString): void;
}
