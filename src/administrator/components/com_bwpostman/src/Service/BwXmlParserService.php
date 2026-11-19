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
	 * @param   string  $file  The XML file content to parse
	 *
	 * @return  SimpleXMLElement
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
	 * @param   SimpleXMLElement  $xml    The XML element to validate
	 * @param   string            $file   The source file path for error messages
	 *
	 * @return  void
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

		// Validate presence of tables element
		if (!property_exists($xml->database, 'tables'))
		{
			$message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_WRONG_FILE_ERROR', $file);

			throw new BwException($message, 1015);
		}

		/*
		 * Validate XML structure: real form has multiple <tables> elements,
		 * each with exactly one table_structure
		 * Reject "collection form" with single <tables> containing multiple table_structure children
		 */
		foreach ($xml->database->tables as $tablesElement)
		{
			// Each <tables> element must contain exactly one <table_structure>
			$tableStructureCount = count($tablesElement->table_structure);

			if ($tableStructureCount != 1)
			{
				$message = Text::sprintf(
					'COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_WRONG_FILE_ERROR',
					$file
				);
				throw new BwException($message, 1015);
			}

			// Each <tables> element must contain exactly one <table_data>
			$tableDataCount = count($tablesElement->table_data);

			if ($tableDataCount != 1)
			{
				$message = Text::sprintf(
					'COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_WRONG_FILE_ERROR',
					$file
				);
				throw new BwException($message, 1015);
			}
		}
	}

	/**
	 * @inheritDoc
	 *
	 * @param   SimpleXMLElement  $xml  The XML element to parse
	 *
	 * @return  array  Array of table elements
	 *
	 * @since 4.4.0
	 */
	public function getTables(SimpleXMLElement $xml): array
	{
		$tables = [];

		// Standard location: <database><tables>
		if (property_exists($xml->database, 'tables'))
		{
			foreach ($xml->database->tables as $table)
			{
				$tables[] = $table;
			}
		}

		return $tables;
	}

	/**
	 * @inheritDoc
	 *
	 * @param   SimpleXMLElement  $xml  The XML element to parse
	 *
	 * @return  array  Array of general data
	 *
	 * @since 4.4.0
	 */
	public function getGeneralData(SimpleXMLElement $xml): array
	{
		$generals = [];

		if (property_exists($xml->database->Generals, 'BwPostmanVersion'))
		{
			$generals['BwPostmanVersion'] = (string) $xml->database->Generals->BwPostmanVersion;
		}

		if (property_exists($xml->database->Generals, 'SaveDate'))
		{
			$generals['SaveDate'] = (string) $xml->database->Generals->SaveDate;
		}

		return $generals;
	}

	/**
	 * @inheritDoc
	 *
	 * @param   SimpleXMLElement  $xml  The XML element to parse
	 *
	 * @return  array  Array of component assets
	 *
	 * @since 4.4.0
	 */
	public function getComponentAssets(SimpleXMLElement $xml): array
	{
		$componentAssets = [];

		if (property_exists($xml->database->Generals, 'component_asset'))
		{
			$componentAssets[] = get_object_vars($xml->database->Generals->component_asset);
		}
		elseif (property_exists($xml->database->Generals, 'component_assets'))
		{
			$componentAssetsXml = get_object_vars($xml->database->Generals->component_assets);

			if (count($componentAssetsXml))
			{
				foreach ($componentAssetsXml['dataset'] as $item)
				{
					$componentAssets[] = get_object_vars($item);
				}
			}
		}

		return $componentAssets;
	}

	/**
	 * @inheritDoc
	 *
	 * @param   SimpleXMLElement  $xml  The XML element to parse
	 *
	 * @return  array  Array of usergroups
	 *
	 * @since 4.4.0
	 */
	public function getUsergroups(SimpleXMLElement $xml): array
	{
		$usergroups = [];

		if (property_exists($xml->database->Generals, 'component_usergroups'))
		{
			$componentUsergroups = get_object_vars($xml->database->Generals->component_usergroups);

			if (count($componentUsergroups))
			{
				foreach ($componentUsergroups['usergroup'] as $item)
				{
					$usergroups[] = get_object_vars($item);
				}
			}
		}

		return $usergroups;
	}

	/**
	 * @inheritDoc
	 *
	 * @param   array  $tables  Array of table elements
	 *
	 * @return  array  Array of table names
	 *
	 * @since 4.4.0
	 */
	public function extractTableNames(array $tables): array
	{
		$tableNames = [];

		foreach ($tables as $table)
		{
			if (isset($table->table_structure->table_name->name))
			{
				$tableNames[] = (string) $table->table_structure->table_name->name;
			}
		}

		unset($table);

		return $tableNames;
	}
}
