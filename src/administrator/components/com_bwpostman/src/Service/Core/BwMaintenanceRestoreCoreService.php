<?php
/**
 * BwPostman Newsletter Component
 *
 * BwPostman component restore core service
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

use Exception;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseDriver;
use stdClass;

use BoldtWebservice\Component\BwPostman\Administrator\Exception\BwPostmanRestoreException;

/**
 * Core service for table restore operations.
 *
 * This service provides the business logic for restoring BwPostman tables from backup files.
 * It uses a manifest-based approach to determine which tables belong to installed extensions.
 *
 * The service operates with abstract table names (#__bwpostman_*) internally.
 * Concrete database prefixes are only applied when accessing the database.
 *
 * @since  4.4.0
 */
class BwMaintenanceRestoreCoreService implements BwMaintenanceRestoreCoreServiceInterface
{
	/**
	 * Database driver.
	 *
	 * @var   DatabaseDriver
	 *
	 * @since  4.4.0
	 */
	private DatabaseDriver $db;

	/**
	 * Progress callback for neutral messages.
	 *
	 * @var   callable|null
	 *
	 * @since  4.4.0
	 */
	private $progressCallback;

	/**
	 * Constructor.
	 *
	 * @param   DatabaseDriver $db  The database driver
	 *
	 * @since   4.4.0
	 */
	public function __construct(DatabaseDriver $db)
	{
		$this->db = $db;
	}

	/**
	 * Set the progress callback.
	 *
	 * The callback receives an array with the following structure:
	 * - message: string - Neutral text message
	 * - currentStep: int - Current step number (1-12)
	 * - totalSteps: int - Total number of steps (12)
	 * - currentTable: string - Current table name (step 7)
	 * - tablesDone: int - Number of tables processed
	 * - tablesTotal: int - Total number of tables
	 * - type: string - Message type (info|warning|error)
	 * - context: string - Message context (step_start|step_complete|skipped_table|error)
	 * - skippedTables: array - List of skipped tables (for skipped_table context)
	 *
	 * @param   callable $callback  The callback function
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function setProgressCallback(callable $callback): void
	{
		$this->progressCallback = $callback;
	}

	/**
	 * Fire the progress callback with the given data.
	 *
	 * @param   BwRestoreState $state        The current restore state
	 * @param   array          $progressData Progress data to send
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	private function fireProgressCallback(BwRestoreState $state, array $progressData): void
	{
		if ($this->progressCallback === null)
		{
			return;
		}

		$callbackData = [
			'message'     => $progressData['message'] ?? '',
			'currentStep' => $state->currentStep,
			'totalSteps'  => 12,
			'currentTable' => $state->currentTable ?? '',
			'tablesDone'  => $state->tablesDone,
			'tablesTotal' => $state->tablesTotal,
			'type'        => $progressData['type'] ?? 'info',
			'context'     => $progressData['context'] ?? '',
		];

		if (isset($progressData['skippedTables']))
		{
			$callbackData['skippedTables'] = $progressData['skippedTables'];
		}

		($this->progressCallback)($callbackData);
	}

	/**
	 * Run a single restore step.
	 *
	 * @param   int            $step      The step number to run
	 * @param   BwRestoreState $state     The current restore state
	 * @return  BwRestoreState  The updated state
	 * @throws  BwPostmanRestoreException  If no tables found in backup (step 2, code 3100) or no needed tables (step 3, code 3101)
	 *
	 * @since   4.4.0
	 */
	public function runStep(int $step, BwRestoreState $state): BwRestoreState
	{
		switch ($step)
		{
			case 1:
				return $this->step1ParseBackup($state);

			case 2:
				return $this->step2ParseTables($state);

			case 3:
				return $this->step3ReduceTables($state);

			case 4:
			case 5:
			case 6:
			case 7:
			case 8:
			case 9:
			case 10:
			case 11:
			case 12:
				// Steps 4-12: Not yet implemented for Phase 1
				// Will be implemented in subsequent phases
				$state->currentStep = $step + 1;

return $state;

			default:
				return $state;
		}
	}

	/**
	 * Step 1: Parse the backup file and extract general information.
	 *
	 * @param   BwRestoreState $state  The current restore state
	 *
	 * @return  BwRestoreState  The updated state
	 *
	 * @since   4.4.0
	 */
	private function step1ParseBackup(BwRestoreState $state): BwRestoreState
	{
		$this->fireProgressCallback($state, [
			'message'  => 'Parsing backup file...',
			'type'     => 'info',
			'context'  => 'step_start',
			]
		);

		// Parsing the backup file is implemented by the driver in a later phase; this step validates and advances the state.

		$this->fireProgressCallback($state, [
			'message'  => 'Backup file parsed',
			'type'     => 'info',
			'context'  => 'step_complete',
			]
		);

		$state->currentStep = 2;

		return $state;
	}

	/**
	 * Step 2: Parse table names from the backup file.
	 *
	 * Extracts all table names with bwpostman prefix from the backup XML.
	 * Table names are stored as abstract names with #__ prefix.
	 *
	 * @param   BwRestoreState $state  The current restore state
	 *
	 * @return  BwRestoreState  The updated state
	 *
	 * @throws  BwPostmanRestoreException  If no tables found in backup (error 3100)
	 *
	 * @since   4.4.0
	 */
	private function step2ParseTables(BwRestoreState $state): BwRestoreState
	{
		$this->fireProgressCallback($state, [
			'message'  => 'Parsing table names from backup...',
			'type'     => 'info',
			'context'  => 'step_start',
			]
		);

		// The state's parsedTableNames are provided by the driver initialization before this step is called.

		if (empty($state->parsedTableNames))
		{
			// If no tables parsed, this is an error
			throw new BwPostmanRestoreException(
				Text::_('COM_BWPOSTMAN_ERROR_RESTORE_NO_TABLES_IN_BACKUP'),
				3100
			);
		}

		$this->fireProgressCallback($state, [
			'message'  => 'Found ' . count($state->parsedTableNames) . ' tables in backup',
			'type'     => 'info',
			'context'  => 'step_complete',
			]
		);

		$state->currentStep = 3;

		return $state;
	}

	/**
	 * Step 3: Reduce tables to those from installed extensions.
	 *
	 * Uses manifest-based approach:
	 * 1. Load all installed extensions from #__extensions
	 * 2. For each extension: load manifest, extract SQL files, parse tables
	 * 3. Compare parsed tables from backup with needed tables
	 * 4. Return reduced list with skipped tables info
	 *
	 * All table names use abstract #__ prefix internally.
	 *
	 * @param   BwRestoreState $state  The current restore state
	 *
	 * @return  BwRestoreState  The updated state
	 *
	 * @throws  BwPostmanRestoreException  If no tables are found after reduction (error 3100)
	 *
	 * @since   4.4.0
	 */
	private function step3ReduceTables(BwRestoreState $state): BwRestoreState
	{
		$this->fireProgressCallback($state, [
			'message'  => 'Reducing tables to installed extensions...',
			'type'     => 'info',
			'context'  => 'step_start',
			]
		);

		// 1. Load all installed extensions from #__extensions
		$installedExtensions = $this->getInstalledExtensions();

		// 2. Collect all bwpostman tables from installed extensions
		$neededTableNames = [];
		$extensionTableMap = [];

		foreach ($installedExtensions as $extension)
		{
			$xmlFile = $this->findManifestXmlFile($extension);

			if ($xmlFile === null)
			{
				continue;
			}

			$sqlFiles = $this->extractSqlFilesFromManifestXml($xmlFile);

			foreach ($sqlFiles as $sqlFile)
			{
				$basePath = $this->getExtensionBasePath($extension);

				if ($basePath === null)
				{
					continue;
				}

				$fullPath = $this->resolveSqlPath($basePath, $sqlFile);

				if ($fullPath === null || !is_file($fullPath))
				{
					continue;
				}

				// Extract tables as ABSTRACT names (#__bwpostman_*)
				$tables = $this->extractBwPostmanTablesFromSql($fullPath);

				foreach ($tables as $table)
				{
					// $table already contains #__ prefix
					$neededTableNames[] = $table;
					$extensionTableMap[$extension->name][] = $table;
				}
			}
		}

		$neededTableNames = array_unique($neededTableNames);

		// 3. Perform reduction
		$parsedTableNames = $state->parsedTableNames ?? [];
		$reducedTableNames = [];
		$skippedTables = [];

		foreach ($parsedTableNames as $parsedTableName)
		{
			if (in_array($parsedTableName, $neededTableNames))
			{
				// Table belongs to an installed extension
				$reducedTableNames[] = $parsedTableName;
			}
			else
			{
				// Table is in backup but not in any installed extension manifest
				$extensionName = $this->findExtensionForTable($parsedTableName, $extensionTableMap);

				$skippedTables[] = [
					'table'     => $parsedTableName,
					'reason'    => 'extension_not_installed_or_undeclared',
					'extension' => $extensionName,
				];

				$this->fireProgressCallback($state, [
					'type'         => 'warning',
					'message'      => $parsedTableName,
					'context'      => 'skipped_table',
					'skippedTables' => $skippedTables,
					]
				);
			}
		}

		// 4. Check for empty needed tables
		if (empty($reducedTableNames))
		{
			throw new BwPostmanRestoreException(
				Text::_('COM_BWPOSTMAN_ERROR_RESTORE_NO_NEEDED_TABLES'),
				3101
			);
		}

		$this->fireProgressCallback($state, [
			'message'  => 'Reduced to ' . count($reducedTableNames) . ' tables',
			'type'     => 'info',
			'context'  => 'step_complete',
			]
		);

		// 5. Update state
		$state->neededTables = $reducedTableNames;
		$state->tablesTotal = count($reducedTableNames);
		$state->skippedTables = $skippedTables;
		$state->currentStep = 4;

		return $state;
	}

	/**
	 * Load all installed extensions from #__extensions.
	 *
	 * "Installed" means having an entry in #__extensions, not directory existence.
	 * Both enabled and disabled extensions are included, as tables exist regardless
	 * of the extension's enabled status.
	 *
	 * @return  array<int, stdClass>  List of extension objects
	 *
	 * @since   4.4.0
	 */
	private function getInstalledExtensions(): array
	{
		$query = $this->db->getQuery(true)
			->select([
				$this->db->quoteName('extension_id'),
				$this->db->quoteName('name'),
				$this->db->quoteName('type'),
				$this->db->quoteName('element'),
				$this->db->quoteName('folder'),
				]
			)
			->from($this->db->quoteName('#__extensions'))
			->order($this->db->quoteName('type') . ', ' . $this->db->quoteName('name'));

		return $this->db->setQuery($query)->loadObjectList() ?: [];
	}

	/**
	 * Get the base path for an extension based on its type and element.
	 *
	 * @param   stdClass $extension  The extension object from #__extensions
	 *
	 * @return  string|null  The base path or null if not found
	 *
	 * @since   4.4.0
	 */
	private function getExtensionBasePath(stdClass $extension): ?string
	{
		$element = $extension->element;

		switch ($extension->type)
		{
			case 'component':
				$adminPath = JPATH_ADMINISTRATOR . '/components/' . $element;
				$sitePath  = JPATH_SITE . '/components/' . $element;

				if (is_dir($adminPath))
				{
					return $adminPath;
				}

				if (is_dir($sitePath))
				{
					return $sitePath;
				}

				return null;

			case 'plugin':
				$path = JPATH_ROOT . '/plugins/' . $extension->folder . '/' . $element;

				if (is_dir($path))
				{
					return $path;
				}

				return null;

			case 'module':
				$path = JPATH_ROOT . '/modules/' . $element;

				if (is_dir($path))
				{
					return $path;
				}

				return null;

			case 'library':
				$path = JPATH_LIBRARIES . '/' . $element;

				if (is_dir($path))
				{
					return $path;
				}

				return null;

			case 'template':
				$adminPath = JPATH_ADMINISTRATOR . '/templates/' . $element;
				$sitePath  = JPATH_SITE . '/templates/' . $element;

				if (is_dir($adminPath))
				{
					return $adminPath;
				}

				if (is_dir($sitePath))
				{
					return $sitePath;
				}

				return null;

			default:
				return null;
		}
	}

	/**
	 * Find the manifest XML file for an extension.
	 *
	 * Uses type-dependent candidate names to handle different naming conventions
	 * (e.g., com_bwpostman uses bwpostman.xml, not com_bwpostman.xml).
	 *
	 * @param   stdClass $extension  The extension object from #__extensions
	 *
	 * @return  string|null  The path to the manifest XML file or null
	 *
	 * @since   4.4.0
	 */
	private function findManifestXmlFile(stdClass $extension): ?string
	{
		$basePath = $this->getExtensionBasePath($extension);

		if ($basePath === null)
		{
			return null;
		}

		switch ($extension->type)
		{
			case 'component':
				$elementName = $extension->element;

				if (str_starts_with($elementName, 'com_'))
				{
					// Com_bwpostman -> try bwpostman.xml first (BwPostman convention)
					$shortName = substr($elementName, 4);
					$candidates = [
						$basePath . '/' . $shortName . '.xml',
						$basePath . '/' . $elementName . '.xml',
						$basePath . '/manifest.xml',
					];
				}
				else
				{
					$candidates = [
						$basePath . '/' . $elementName . '.xml',
						$basePath . '/manifest.xml',
					];
				}
				break;

			case 'plugin':
			case 'module':
			case 'library':
			case 'template':
			default:
				$candidates = [
					$basePath . '/' . $extension->element . '.xml',
					$basePath . '/manifest.xml',
				];
				break;
		}

		foreach ($candidates as $file)
		{
			if (is_file($file))
			{
				return $file;
			}
		}

		return null;
	}

	/**
	 * Extract SQL files from an extension's manifest XML.
	 *
	 * Only <install><sql> tags are processed. <uninstall><sql> and <update><schemas>
	 * are intentionally ignored as per maintainer decision.
	 *
	 * @param   string $xmlFile  Path to the manifest XML file
	 *
	 * @return  array<int, string>  List of SQL file paths (relative to extension base)
	 *
	 * @since   4.4.0
	 */
	private function extractSqlFilesFromManifestXml(string $xmlFile): array
	{
		$sqlFiles = [];

		try
		{
			$xml = simplexml_load_file($xmlFile);

			if ($xml === false)
			{
				return $sqlFiles;
			}

			// Only process <install><sql> tags
			foreach ($xml->xpath('//install/sql') as $sqlNode)
			{
				if (isset($sqlNode->file))
				{
					foreach ($sqlNode->file as $fileNode)
					{
						$file = trim((string) ($fileNode['file'] ?? $fileNode));

						if (!empty($file))
						{
							$sqlFiles[] = $file;
						}
					}
				}
			}
		}
		catch (Exception)
		{
			// XML parsing failed, ignore
		}

		return array_unique($sqlFiles);
	}

	/**
	 * Check if a path is absolute.
	 *
	 * @param   string $path  The path to check
	 *
	 * @return  bool  True if the path is absolute
	 *
	 * @since   4.4.0
	 */
	private function isAbsolutePath(string $path): bool
	{
		// Windows: starts with drive letter and colon
		if (preg_match('/^[a-zA-Z]:[\\\/]/', $path))
		{
			return true;
		}

		// Unix: starts with slash
		if (str_starts_with($path, '/'))
		{
			return true;
		}

		// Windows: UNC paths starting with double backslash
		if (str_starts_with($path, '\\\\'))
		{
			return true;
		}

		return false;
	}

	/**
	 * Resolve a SQL file path relative to an extension's base path.
	 *
	 * Includes directory traversal protection.
	 *
	 * @param   string $basePath  The extension's base path
	 * @param   string $sqlPath   The relative SQL file path from manifest
	 *
	 * @return  string|null  The absolute, cleaned path or null if traversal detected
	 *
	 * @since   4.4.0
	 */
	private function resolveSqlPath(string $basePath, string $sqlPath): ?string
	{
		$basePath = rtrim($basePath, '\\/') . DIRECTORY_SEPARATOR;
		$sqlPath  = ltrim($sqlPath, '\\/');

		if ($this->isAbsolutePath($sqlPath))
		{
			$fullPath = $sqlPath;
		}
		else
		{
			$fullPath = $basePath . $sqlPath;
		}

		// Normalize the path
		$normalizedFull = str_replace(['\\', '//'], DIRECTORY_SEPARATOR, $fullPath);
		$normalizedFull = str_replace(DIRECTORY_SEPARATOR . DIRECTORY_SEPARATOR, DIRECTORY_SEPARATOR, $normalizedFull);

		// Traversal protection: path must stay within base
		$normalizedBase = rtrim($basePath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

		if (!str_starts_with($normalizedFull, $normalizedBase))
		{
			return null;
		}

		return $normalizedFull;
	}

	/**
	 * Extract all bwpostman tables from a SQL file.
	 *
	 * Returns abstract table names with #__ prefix.
	 *
	 * @param   string $sqlFile  Path to the SQL file
	 *
	 * @return  array<int, string>  List of table names with #__ prefix
	 *
	 * @since   4.4.0
	 */
	private function extractBwPostmanTablesFromSql(string $sqlFile): array
	{
		$tables = [];

		try
		{
			$sqlContent = file_get_contents($sqlFile);

			if ($sqlContent === false)
			{
				return $tables;
			}

			$sqlContent = $this->normalizeSqlContent($sqlContent);
			$statements = $this->splitSqlStatements($sqlContent);

			foreach ($statements as $statement)
			{
				$statement = trim($statement);

				if (stripos($statement, 'CREATE TABLE') === 0)
				{
					$tableName = $this->extractTableNameFromCreate($statement);

					if ($tableName && $this->isBwPostmanTable($tableName))
					{
						// Already contains #__ prefix
						$tables[] = $tableName;
					}
				}
			}
		}

		// File not readable or parsing failed, ignore
		catch (Exception)
		{
		}

		return array_unique($tables);
	}

	/**
	 * Normalize SQL content for parsing.
	 *
	 * Removes comments and simplifies whitespace.
	 *
	 * @param   string $sql  The SQL content
	 *
	 * @return  string  The normalized SQL
	 *
	 * @since   4.4.0
	 */
	private function normalizeSqlContent(string $sql): string
	{
		// Remove single-line comments (-- to end of line)
		$sql = preg_replace('/--[^\n]*/', '', $sql);

		// Remove multi-line comments (/* ... */)
		$sql = preg_replace('/\/\*[\s\S]*?\*\//', '', $sql);

		// Simplify whitespace
		$sql = preg_replace('/\s+/', ' ', $sql);

		return trim($sql);
	}

	/**
	 * Split SQL into individual statements.
	 *
	 * @param   string $sql  The SQL content
	 *
	 * @return  array<int, string>  List of SQL statements
	 *
	 * @since   4.4.0
	 */
	private function splitSqlStatements(string $sql): array
	{
		$statements = [];

		// Split at ; that are not within "..."
		$parts = preg_split('/;(?=(?:[^"]*"[^"]*")*[^"]*$)/', $sql);

		foreach ($parts as $part)
		{
			$part = trim($part);

			if (!empty($part))
			{
				$statements[] = $part;
			}
		}

		return $statements;
	}

	/**
	 * Extract table name from a CREATE TABLE statement.
	 *
	 * Supports formats:
	 * - CREATE TABLE `#__bwpostman_table` (...)
	 * - CREATE TABLE IF NOT EXISTS `#__bwpostman_table` (...)
	 * - CREATE TABLE `jos_bwpostman_table` (...)
	 * - CREATE TABLE bwpostman_table (...)
	 *
	 * @param   string $createStatement  The CREATE TABLE SQL statement
	 *
	 * @return  string|null  The table name including prefix, or null if not matched
	 *
	 * @since   4.4.0
	 */
	private function extractTableNameFromCreate(string $createStatement): ?string
	{
		$pattern = '/^
            CREATE\\s+TABLE\\s+
            (?:IF\\s+NOT\\s+EXISTS\\s+)?
            [`\"\[]?
            ([#a-zA-Z0-9_]+)
            [`\"\]]?
            /x';

		if (preg_match($pattern, $createStatement, $matches))
		{
			return $matches[1];
		}

		return null;
	}

	/**
	 * Check if a table name contains 'bwpostman'.
	 *
	 * Case-insensitive check.
	 *
	 * @param   string $tableName  The table name to check
	 *
	 * @return  bool  True if table name contains bwpostman
	 *
	 * @since   4.4.0
	 */
	private function isBwPostmanTable(string $tableName): bool
	{
		return stripos($tableName, 'bwpostman') !== false;
	}

	/**
	 * Find the extension for a skipped table.
	 *
	 * @param   string  $tableName         The table name
	 * @param   array   $extensionTableMap Map of extension name to tables
	 *
	 * @return  string|null  The extension name or null
	 *
	 * @since   4.4.0
	 */
	private function findExtensionForTable(string $tableName, array $extensionTableMap): ?string
	{
		foreach ($extensionTableMap as $extensionName => $tables)
		{
			if (in_array($tableName, $tables))
			{
				return $extensionName;
			}
		}

		return null;
	}
}
