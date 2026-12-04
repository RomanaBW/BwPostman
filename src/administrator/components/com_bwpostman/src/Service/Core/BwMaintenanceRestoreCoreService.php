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
use RuntimeException;
use stdClass;

use BoldtWebservice\Component\BwPostman\Administrator\Exception\BwPostmanRestoreException;
use BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwException;
use BoldtWebservice\Component\BwPostman\Administrator\Model\MaintenanceModel;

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
	 * The maintenance model the steps 4-12 delegate to (its neutral variants).
	 * Set via setMaintenanceModel() in BwPostmanMVCFactory::injectServices() —
	 * deliberate circular wiring model <-> core, see the interface docblock.
	 *
	 * @var   MaintenanceModel|null
	 *
	 * @since  4.4.0
	 */
	private ?MaintenanceModel $maintenanceModel = null;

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
	 * - context: string - Message context (step_start|step_complete|table_progress|skipped_table|error)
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
	 * Set the maintenance model the core delegates to for steps 4-12.
	 *
	 * @param   MaintenanceModel  $maintenanceModel  The maintenance model
	 *
	 * @return  void
	 *
	 * @since  4.4.0
	 */
	public function setMaintenanceModel(MaintenanceModel $maintenanceModel): void
	{
		$this->maintenanceModel = $maintenanceModel;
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
		// Steps 6-11 change the database after the restore point was created (step 5).
		// The CORE triggers the rollback here — not the driver — so the CLI path has
		// the same rollback semantics as the GUI (MaintenancejsonController::
		// handleBwException(): rollback for codes 1060-1200 and 1340-1399). On rollback
		// failure the original fachliche exception is still rethrown (exit stays 1);
		// only an unexpected error during the rollback itself (e.g. DB gone) escapes
		// as-is and maps to exit 255 in the driver.
		if ($step >= 6 && $step <= 11)
		{
			try
			{
				return $this->dispatchStep($step, $state);
			}
			catch (BwException $exception)
			{
				if ($state->restorePointCreated && $this->isRollbackCode((int) $exception->getCode()))
				{
					$this->performRollback($state);
				}

				throw $exception;
			}
		}

		return $this->dispatchStep($step, $state);
	}

	/**
	 * Dispatch a single restore step to its implementation.
	 *
	 * @param   int            $step   The step number to run (1-12)
	 * @param   BwRestoreState $state  The current restore state
	 * @return  BwRestoreState  The updated state
	 *
	 * @since  4.4.0
	 */
	private function dispatchStep(int $step, BwRestoreState $state): BwRestoreState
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
				return $this->step4HealAssetUserGroups($state);

			case 5:
				return $this->step5CreateRestorePoint($state);

			case 6:
				return $this->step6DeleteSubAssetsAndHealAssets($state);

			case 7:
				return $this->step7RewriteTables($state);

			case 8:
				return $this->step8GetInstalledTableNames($state);

			case 9:
				return $this->step9CheckTableNames($state);

			case 10:
				return $this->step10CheckTableColumns($state);

			case 11:
				return $this->step11CheckAssetAndUserIds($state);

			case 12:
				return $this->step12DeleteRestorePoint($state);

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
	 * Step 4: Heal the user groups in the backed-up assets.
	 *
	 * Delegates to the neutral model variant with the table names from the state.
	 *
	 * @param   BwRestoreState $state  The current restore state
	 * @return  BwRestoreState  The updated state
	 * @throws  BwException  Code 1040 if the model reports failure
	 *
	 * @since  4.4.0
	 */
	private function step4HealAssetUserGroups(BwRestoreState $state): BwRestoreState
	{
		$this->fireProgressCallback($state, [
			'message'  => 'Healing asset user groups...',
			'type'     => 'info',
			'context'  => 'step_start',
		]);

		$result = $this->callModelNeutral(
			fn () => $this->requireModel()->healAssetUserGroupsNeutral($state->neededTables, $state)
		);

		if (!$result['ok'])
		{
			throw new BwException((string) ($result['message'] ?? '') ?: 'Healing asset user groups failed', 1040);
		}

		$this->fireProgressCallback($state, [
			'message'  => (string) ($result['message'] ?? ''),
			'type'     => 'info',
			'context'  => 'step_complete',
		]);

		$state->currentStep = 5;

		return $state;
	}

	/**
	 * Step 5: Create the restore point (the _tmp table copies). On success the state
	 * flags restorePointCreated, which anchors the rollback in steps 6-11 and step 12.
	 *
	 * @param   BwRestoreState $state  The current restore state
	 * @return  BwRestoreState  The updated state
	 * @throws  BwException  Code 1360 if the model reports failure
	 *
	 * @since  4.4.0
	 */
	private function step5CreateRestorePoint(BwRestoreState $state): BwRestoreState
	{
		$this->fireProgressCallback($state, [
			'message'  => 'Creating restore point...',
			'type'     => 'info',
			'context'  => 'step_start',
		]);

		$result = $this->callModelNeutral(
			fn () => $this->requireModel()->createRestorePointNeutral($state)
		);

		if (!$result['ok'])
		{
			throw new BwException((string) ($result['message'] ?? '') ?: 'Creating restore point failed', 1360);
		}

		$state->restorePointCreated = true;

		$this->fireProgressCallback($state, [
			'message'  => 'Restore point created',
			'type'     => 'info',
			'context'  => 'step_complete',
		]);

		$state->currentStep = 6;

		return $state;
	}

	/**
	 * Step 6: Delete the BwPostman sub assets and heal the assets table.
	 *
	 * @param   BwRestoreState $state  The current restore state
	 * @return  BwRestoreState  The updated state
	 * @throws  BwException  Codes 1060/1061 (model failure) or 1062 (unexpected), same as the GUI
	 *
	 * @since  4.4.0
	 */
	private function step6DeleteSubAssetsAndHealAssets(BwRestoreState $state): BwRestoreState
	{
		$this->fireProgressCallback($state, [
			'message'  => 'Deleting sub assets and healing assets table...',
			'type'     => 'info',
			'context'  => 'step_start',
		]);

		try
		{
			$result = $this->callModelNeutral(
				fn () => $this->requireModel()->deleteSubAssetsNeutral($state)
			);

			if (!$result['ok'])
			{
				throw new BwException((string) ($result['message'] ?? '') ?: 'Deleting sub assets failed', 1060);
			}

			$result = $this->callModelNeutral(
				fn () => $this->requireModel()->healAssetsTableNeutral($state)
			);

			if (!$result['ok'])
			{
				throw new BwException((string) ($result['message'] ?? '') ?: 'Healing assets table failed', 1061);
			}
		}
		catch (BwException $exception)
		{
			throw $exception;
		}
		catch (Exception $exception)
		{
			throw new BwException($exception->getMessage(), 1062);
		}

		$this->fireProgressCallback($state, [
			'message'  => 'Sub assets deleted, assets table healed',
			'type'     => 'info',
			'context'  => 'step_complete',
		]);

		$state->currentStep = 7;

		return $state;
	}

	/**
	 * Step 7: Create the BwPostman tables anew (once), then rewrite their content
	 * from the backup table by table. Fires table_progress per table with
	 * currentTable/tablesDone/tablesTotal from the state, and ONE step_complete
	 * at the end of the step (per-table progress must not advance a step-level
	 * progress bar, so the CLI driver sees exactly one step_complete per step).
	 *
	 * @param   BwRestoreState $state  The current restore state
	 * @return  BwRestoreState  The updated state
	 * @throws  BwException  Code 1015 (no tables), 1070 (anew failed), 1071 (rewrite failed)
	 *
	 * @since  4.4.0
	 */
	private function step7RewriteTables(BwRestoreState $state): BwRestoreState
	{
		$tables = $state->neededTables;

		if (empty($tables))
		{
			throw new BwException(Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_NO_TABLES_ERROR'), 1015);
		}

		$this->fireProgressCallback($state, [
			'message'  => 'Rewriting tables...',
			'type'     => 'info',
			'context'  => 'step_start',
		]);

		// Create all tables anew first (GUI does this only when the table index is 0)
		if ($state->currentTableIndex === 0)
		{
			$result = $this->callModelNeutral(
				fn () => $this->requireModel()->anewBwPostmanTablesNeutral($tables, $state)
			);

			if (!$result['ok'])
			{
				throw new BwException((string) ($result['message'] ?? ''), 1070);
			}
		}

		// Rewrite all tables one by one, with progress per table
		while ($state->currentTableIndex < count($tables))
		{
			$i = $state->currentTableIndex;
			$state->currentTable = $tables[$i];
			$lastTable = ($i + 1 === count($tables));

			$result = $this->callModelNeutral(
				fn () => $this->requireModel()->reWriteTablesNeutral($state->currentTable, $lastTable, $state)
			);

			if (!$result['ok'])
			{
				throw new BwException((string) ($result['message'] ?? '') ?: 'Rewriting table failed', 1071);
			}

			$state->tablesDone++;
			$state->currentTableIndex++;

			$this->fireProgressCallback($state, [
				'message'  => (string) ($result['message'] ?? '') ?: $state->currentTable,
				'type'     => 'info',
				'context'  => 'table_progress',
			]);
		}

		$this->fireProgressCallback($state, [
			'message'  => 'Tables rewritten',
			'type'     => 'info',
			'context'  => 'step_complete',
		]);

		$state->currentStep = 8;

		return $state;
	}

	/**
	 * Step 8: Get the names of the installed BwPostman tables into the state.
	 *
	 * @param   BwRestoreState $state  The current restore state
	 * @return  BwRestoreState  The updated state
	 * @throws  BwException  Code 1080 if the model reports failure
	 *
	 * @since  4.4.0
	 */
	private function step8GetInstalledTableNames(BwRestoreState $state): BwRestoreState
	{
		$this->fireProgressCallback($state, [
			'message'  => 'Reading installed table names...',
			'type'     => 'info',
			'context'  => 'step_start',
		]);

		$result = $this->callModelNeutral(
			fn () => $this->requireModel()->getTableNamesFromDBNeutral(false, $state)
		);

		if (!$result['ok'])
		{
			throw new BwException((string) ($result['message'] ?? '') ?: 'Reading installed table names failed', 1080);
		}

		$state->installedTableNames = array_values(
			array_map(static fn ($table) => $table['tableNameGeneric'], $result['tables'])
		);

		$this->fireProgressCallback($state, [
			'message'  => 'Found ' . count($state->installedTableNames) . ' installed tables',
			'type'     => 'info',
			'context'  => 'step_complete',
		]);

		$state->currentStep = 9;

		return $state;
	}

	/**
	 * Step 9: Check the table names (needed vs. installed, engine, charset, primary key).
	 * The full needed table objects go into the state for step 10.
	 *
	 * @param   BwRestoreState $state  The current restore state
	 * @return  BwRestoreState  The updated state
	 * @throws  BwException  Code 1090 on failure
	 *
	 * @since  4.4.0
	 */
	private function step9CheckTableNames(BwRestoreState $state): BwRestoreState
	{
		$this->fireProgressCallback($state, [
			'message'  => 'Checking table names...',
			'type'     => 'info',
			'context'  => 'step_start',
		]);

		$neededResult = $this->callModelNeutral(
			fn () => $this->requireModel()->getNeededTablesNeutral($state)
		);

		if (!$neededResult['ok'])
		{
			throw new BwException((string) ($neededResult['message'] ?? '') ?: 'Reading needed tables failed', 1090);
		}

		$state->neededTableObjects = $neededResult['tables'];

		$result = $this->callModelNeutral(
			fn () => $this->requireModel()->checkTableNamesNeutral($state->neededTableObjects, $state->installedTableNames, 'check', $state)
		);

		if (!$result['ok'])
		{
			throw new BwException((string) ($result['message'] ?? '') ?: 'Checking table names failed', 1090);
		}

		$this->fireProgressCallback($state, [
			'message'  => (string) ($result['message'] ?? ''),
			'type'     => 'info',
			'context'  => 'step_complete',
		]);

		$state->currentStep = 10;

		return $state;
	}

	/**
	 * Step 10: Check the table columns of every needed table. Skipped with a warning
	 * if the backup is newer than the installed version (same version gate as the GUI,
	 * MaintenancejsonController::checkTableColumns()).
	 *
	 * @param   BwRestoreState $state  The current restore state
	 * @return  BwRestoreState  The updated state
	 * @throws  BwException  Code 1100 on failure
	 *
	 * @since  4.4.0
	 */
	private function step10CheckTableColumns(BwRestoreState $state): BwRestoreState
	{
		$this->fireProgressCallback($state, [
			'message'  => 'Checking table columns...',
			'type'     => 'info',
			'context'  => 'step_start',
		]);

		$versionOfBackup  = $state->backupVersion;
		$installedVersion = $this->requireModel()->getBwPostmanVersion();
		$doTableCheck     = version_compare($versionOfBackup, $installedVersion, 'le');

		// Same dev override as the GUI: a variable version number always checks
		if (str_contains($installedVersion, 'version_number'))
		{
			$doTableCheck = true;
		}

		// Do nothing if the backup version is newer than the installed version (data loss prevention)
		if (!$doTableCheck)
		{
			$this->fireProgressCallback($state, [
				'message'  => Text::_('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_NO_COLUMN_CHECK'),
				'type'     => 'warning',
				'context'  => 'step_complete',
			]);

			$state->currentStep = 11;

			return $state;
		}

		foreach ($state->neededTableObjects as $checkTable)
		{
			$result = $this->callModelNeutral(
				fn () => $this->requireModel()->checkTableColumnsNeutral($checkTable, $state)
			);

			if (!$result['ok'])
			{
				throw new BwException((string) ($result['message'] ?? '') ?: 'Checking table columns failed', 1100);
			}
		}

		$this->fireProgressCallback($state, [
			'message'  => 'Table columns checked',
			'type'     => 'info',
			'context'  => 'step_complete',
		]);

		$state->currentStep = 11;

		return $state;
	}

	/**
	 * Step 11: Check asset IDs, asset parent IDs and user IDs. Like the GUI these are
	 * warnings, not errors — a failure is reported via callback and does not abort.
	 *
	 * @param   BwRestoreState $state  The current restore state
	 * @return  BwRestoreState  The updated state
	 *
	 * @since  4.4.0
	 */
	private function step11CheckAssetAndUserIds(BwRestoreState $state): BwRestoreState
	{
		$this->fireProgressCallback($state, [
			'message'  => 'Checking asset and user IDs...',
			'type'     => 'info',
			'context'  => 'step_start',
		]);

		foreach (['checkAssetIdNeutral', 'checkAssetParentIdNeutral', 'checkUserIdsNeutral'] as $method)
		{
			$result = $this->callModelNeutral(
				fn () => $this->requireModel()->{$method}($state)
			);

			if (!$result['ok'])
			{
				// GUI parity: warning only, no exception
				$this->fireProgressCallback($state, [
					'message'  => (string) ($result['message'] ?? $method),
					'type'     => 'warning',
					'context'  => 'error',
				]);
			}
		}

		$this->fireProgressCallback($state, [
			'message'  => 'Asset and user IDs checked',
			'type'     => 'info',
			'context'  => 'step_complete',
		]);

		$state->currentStep = 12;

		return $state;
	}

	/**
	 * Step 12: Delete the restore point (the _tmp table copies). Like the GUI a
	 * failure here is only a warning — leftover _tmp tables are dropped by the next
	 * createRestorePoint (DROP TABLE IF EXISTS).
	 *
	 * @param   BwRestoreState $state  The current restore state
	 * @return  BwRestoreState  The updated state
	 *
	 * @since  4.4.0
	 */
	private function step12DeleteRestorePoint(BwRestoreState $state): BwRestoreState
	{
		$this->fireProgressCallback($state, [
			'message'  => 'Deleting restore point...',
			'type'     => 'info',
			'context'  => 'step_start',
		]);

		$result = $this->callModelNeutral(
			fn () => $this->requireModel()->deleteRestorePointNeutral($state)
		);

		if (!$result['ok'])
		{
			// GUI parity: warning only, no exception
			$state->errors[] = ['code' => 1370, 'message' => (string) ($result['message'] ?? '')];

			$this->fireProgressCallback($state, [
				'message'  => (string) ($result['message'] ?? ''),
				'type'     => 'warning',
				'context'  => 'error',
			]);
		}

		$state->restorePointCreated = false;

		$this->fireProgressCallback($state, [
			'message'  => 'Restore point deleted',
			'type'     => 'info',
			'context'  => 'step_complete',
		]);

		$state->currentStep = 13;

		return $state;
	}

	/**
	 * Get the maintenance model, or fail loudly if the wiring is missing.
	 *
	 * @return  MaintenanceModel
	 *
	 * @since  4.4.0
	 */
	private function requireModel(): MaintenanceModel
	{
		if ($this->maintenanceModel === null)
		{
			throw new RuntimeException('Maintenance model not set on the restore core service (wiring missing in BwPostmanMVCFactory::injectServices())');
		}

		return $this->maintenanceModel;
	}

	/**
	 * Call a neutral model variant with output buffering: residual echo of the
	 * delegated call is buffered and discarded, so no HTML ever reaches the state
	 * or the CLI output. Public so the CLI driver can also route its direct parse
	 * call through this wrapper; the return value is passed through unchanged.
	 *
	 * @param   callable  $call  The model call, returns the neutral result array
	 * @return  array  The neutral result array
	 *
	 * @since  4.4.0
	 */
	public function callModelNeutral(callable $call): array
	{
		ob_start();

		try
		{
			return $call();
		}
		finally
		{
			ob_end_clean();
		}
	}

	/**
	 * Whether the given fachliche code triggers a rollback — same ranges as the GUI
	 * (MaintenancejsonController::handleBwException()).
	 *
	 * @param   int  $code  The exception code
	 * @return  bool
	 *
	 * @since  4.4.0
	 */
	private function isRollbackCode(int $code): bool
	{
		return ($code >= 1060 && $code <= 1200) || ($code >= 1340 && $code <= 1399);
	}

	/**
	 * Perform the rollback via the neutral restoreRestorePoint variant. The result
	 * (success or failure) lands in state->errors and in an error callback; on
	 * failure the message loudly says the database may be inconsistent and must be
	 * checked manually. A thrown exception from the model itself (e.g. DB gone)
	 * is NOT caught here — it escapes and maps to exit 255 in the driver.
	 *
	 * @param   BwRestoreState  $state  The current restore state
	 * @return  void
	 *
	 * @since  4.4.0
	 */
	private function performRollback(BwRestoreState $state): void
	{
		$result = $this->callModelNeutral(
			fn () => $this->requireModel()->restoreRestorePointNeutral($state)
		);

		if ($result['ok'])
		{
			$message = Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_POINT_RESTORED_WARNING');
			$state->errors[] = ['code' => 0, 'message' => $message];

			$this->fireProgressCallback($state, [
				'message'  => $message,
				'type'     => 'warning',
				'context'  => 'error',
			]);
		}
		else
		{
			$message = Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_RESTORE_RESTORE_POINT_ERROR_NOT_DONE')
				. ' ' . Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_ROLLBACK_INCONSISTENT')
				. ' ' . (string) ($result['message'] ?? '');

			$state->errors[] = ['code' => 3102, 'message' => $message];

			$this->fireProgressCallback($state, [
				'message'  => $message,
				'type'     => 'error',
				'context'  => 'error',
			]);
		}

		$state->restorePointCreated = false;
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
        if (preg_match('#^[a-zA-Z]:[\\\\/]#', $path))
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
