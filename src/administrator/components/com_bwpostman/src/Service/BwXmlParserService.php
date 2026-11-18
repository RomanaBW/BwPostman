<?php
/**
 * BwPostman component
 *
 * XML parser service – implementation.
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

use BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwException;
use Joomla\CMS\Language\Text;
use SimpleXMLElement;

/**
 * XML parser service implementation.
 * Handles parsing and validation of BwPostman backup XML files.
 *
 * @package BwPostman-Admin
 * @since 4.4.0
 */
class BwXmlParserService implements BwXmlParserInterface
{
    /**
     * @inheritDoc
     *
     * @since 4.4.0
     */
    public function parse(string $file): SimpleXMLElement
    {
        return new SimpleXMLElement($file, 0, true);
    }

    /**
     * @inheritDoc
     *
     * @since 4.4.0
     */
    public function validate(SimpleXMLElement $xml, string $file): void
    {
        if (!is_object($xml))
        {
            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_READ_XML_ERROR', $file);

            throw new BwException($message, 1013);
        }

        if (!property_exists($xml, 'database'))
        {
            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_WRONG_FILE_ERROR', $file);

            throw new BwException($message, 1014);
        }
    }

    /**
     * @inheritDoc
     *
     * @since 4.4.0
     */
    public function getTables(SimpleXMLElement $xml): array
    {
        $x_tables = [];

        // NOTE: Direct iteration preserves namespace information.
        // Using children() without namespace parameter filters out namespaced elements.
        
        // Try standard location first: <database><tables>
        if (property_exists($xml->database, 'tables')) {
            foreach ($xml->database->tables as $table) {
                $x_tables[] = $table;
            }
        }

        // Fallback: Check if tables are directly under <database>
        // This handles cases where structure might be different
        else if (property_exists($xml->database, 'table_structure')) {
            // Single table_structure element
            $x_tables[] = $xml->database->table_structure;
        }

        // Fallback: Look for any table_* elements at database level
        else {
            foreach ($xml->database->children() as $child) {
                if (str_starts_with($child->getName(), 'table_')) {
                    $x_tables[] = $child;
                }
            }
        }

        if (empty($x_tables)) {
            $namespaceInfo = $xml->getNamespaces(true);
            error_log('BWPOSTMAN WARNING: No tables found. Namespace info: ' . json_encode($namespaceInfo));
        }

        return $x_tables;
    }

    /**
     * @inheritDoc
     *
     * @since 4.4.0
     */
    public function getGeneralData(SimpleXMLElement $xml): array
    {
        $generals = [];

        if (property_exists($xml->database->Generals, 'BwPostmanVersion')) {
            $generals['BwPostmanVersion'] = (string) $xml->database->Generals->BwPostmanVersion;
        }

        if (property_exists($xml->database->Generals, 'SaveDate')) {
            $generals['SaveDate'] = (string) $xml->database->Generals->SaveDate;
        }

        return $generals;
    }

    /**
     * @inheritDoc
     *
     * @since 4.4.0
     */
    public function getComponentAssets(SimpleXMLElement $xml): array
    {
        $com_assets = [];

        if (property_exists($xml->database->Generals, 'component_asset')) {
            $com_assets[] = get_object_vars($xml->database->Generals->component_asset);
        } elseif (property_exists($xml->database->Generals, 'component_assets')) {
            $comAssetsXml = get_object_vars($xml->database->Generals->component_assets);

            if (count($comAssetsXml)) {
                foreach ($comAssetsXml['dataset'] as $item) {
                    $com_assets[] = get_object_vars($item);
                }
            }
        }

        return $com_assets;
    }

    /**
     * @inheritDoc
     *
     * @since 4.4.0
     */
    public function getUsergroups(SimpleXMLElement $xml): array
    {
        $usergroups = [];

        if (property_exists($xml->database->Generals, 'component_usergroups')) {
            $u_groups = get_object_vars($xml->database->Generals->component_usergroups);

            if (count($u_groups)) {
                foreach ($u_groups['usergroup'] as $item) {
                    $usergroups[] = get_object_vars($item);
                }
            }
        }

        return $usergroups;
    }

    /**
     * @inheritDoc
     *
     * @since
     */
    public function extractTableNames(array $x_tables): array
    {
        $table_names = [];

        foreach ($x_tables as $table) {
            if (isset($table->table_structure->table_name->name)) {
                $table_names[] = (string) $table->table_structure->table_name->name;
            }
        }

        unset($table);

        return $table_names;
    }
}
