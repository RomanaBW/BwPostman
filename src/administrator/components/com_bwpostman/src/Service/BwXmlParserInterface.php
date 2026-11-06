<?php
/**
 * BwPostman component
 *
 * XML parser service – interface.
 *
 * @version %%version_number%%
 * @package BwPostman-Admin
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENCE.txt
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public Licence as published by
 * the Free Software Foundation, either version 3 of the Licence, or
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

namespace BoldtWebservice\Component\BwPostman\Administrator\Service;

use SimpleXMLElement;

/**
 * XML parser service interface.
 * Provides abstraction for XML parsing operations to enable testing.
 *
 * @package BwPostman-Admin
 * @since 4.4.0
 */
interface BwXmlParserInterface
{
    /**
     * Parse an XML file.
     *
     * @param string $file The path to the XML file
     *
     * @return SimpleXMLElement The parsed XML element
     *
     * @throws \Exception If the XML cannot be parsed
     *
     * @since 4.4.0
     */
    public function parse(string $file): SimpleXMLElement;

    /**
     * Validate an XML element.
     *
     * @param SimpleXMLElement $xml  The XML element to validate
     * @param string            $file The original file path (for error messages)
     *
     * @return void
     *
     * @throws \Exception If the XML is invalid
     *
     * @since 4.4.0
     */
    public function validate(SimpleXMLElement $xml, string $file): void;

    /**
     * Get all tables from the XML.
     *
     * @param SimpleXMLElement $xml The XML element
     *
     * @return array Array of table data
     *
     * @since 4.4.0
     */
    public function getTables(SimpleXMLElement $xml): array;

    /**
     * Get general data from XML.
     *
     * @param SimpleXMLElement $xml The XML element
     *
     * @return array General data array
     *
     * @since 4.4.0
     */
    public function getGeneralData(SimpleXMLElement $xml): array;

    /**
     * Get component assets from XML.
     *
     * @param SimpleXMLElement $xml The XML element
     *
     * @return array Component assets array
     *
     * @since 4.4.0
     */
    public function getComponentAssets(SimpleXMLElement $xml): array;

    /**
     * Get user groups from XML.
     *
     * @param SimpleXMLElement $xml The XML element
     *
     * @return array User groups array
     *
     * @since 4.4.0
     */
    public function getUsergroups(SimpleXMLElement $xml): array;

    /**
     * Extract table names from XML tables.
     *
     * @param array $x_tables Array of table elements
     *
     * @return array List of table names
     *
     * @since 4.4.0
     */
    public function extractTableNames(array $x_tables): array;
}
