<?php
/**
 * BwPostman Newsletter Component
 *
 * BwPostman installation helper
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

namespace BoldtWebservice\Component\BwPostman\Administrator\Helper;

defined('_JEXEC') or die;

use BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwLogger;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwLoggerInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwLoggerService;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwRestoreState;
use Exception;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\LogEntry;
use Joomla\Database\DatabaseInterface;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Component helper class
 *
 * @since  1.2.0
 */
class BwPostmanInstallHelper
{
	/**
	 * Does the database server claim to have support for UTF-8 Multibyte (utf8mb4) collation?
	 *
	 * This is a copy of /administrator/components/com_admin/script.php
	 *
	 * @param string $format The type of database connection.
	 *
	 * @return  boolean
	 *
	 * @since   2.0.0
	 */
	public static function serverClaimsUtf8mb4Support(string $format): bool
	{
		$_db = Factory::getContainer()->get(DatabaseInterface::class);

		switch ($format)
		{
			case 'mysqli':
				$client_version = mysqli_get_client_info();
				$server_version = $_db->getVersion();
				break;
			case 'pdomysql':
				$client_version = $_db->getOption(PDO::ATTR_CLIENT_VERSION);
				$server_version = $_db->getOption(PDO::ATTR_SERVER_VERSION);
				break;
			default:
				$client_version = false;
				$server_version = false;
		}
		if ($client_version && version_compare($server_version, '5.5.3', '>='))
		{
			if (strpos($client_version, 'mysqlnd') !== false)
			{
				$client_version = preg_replace('/^\D+([\d.]+).*/', '$1', $client_version);

				return version_compare($client_version, '5.0.9', '>=');
			}
			else
			{
				return version_compare($client_version, '5.5.3', '>=');
			}
		}

		return false;
	}

	/**
	 * Method to convert tables to utf8mb4 collation and character set
	 *
	 * This is a modified copy of /administrator/components/com_admin/script.php
	 *
	 * @param string $reference_table the table to check conversion for
	 * @param string $conversion_file name of conversion file
	 *
	 * @return void
	 *
	 * @throws Exception
	 *
	 * @since   2.0.0
	 */
	public static function convertToUtf8Mb4(string $reference_table = '', string $conversion_file = '')
	{
		$_db       = Factory::getContainer()->get(DatabaseInterface::class);
		$converted = false;

		// This is only required for MySQL databases
		$name = $_db->getName();

		if (stristr($name, 'mysql') === false)
		{
			return;
		}

		// check if already converted
		// @Todo: How to solve, if a new table joins up?
		if (self::tablesAreConverted($reference_table))
		{
			return;
		}

		// Check if utf8mb4 is supported
		if (self::serverClaimsUtf8mb4Support($name))
		{
			$converted  = true;
			// Perform the conversion

			if (is_file($conversion_file))
			{
				$fileContents = @file_get_contents($conversion_file);
				$queries      = $_db->splitSql($fileContents);

				if (!empty($queries))
				{
					foreach ($queries as $query)
					{
						try
						{
							$_db->setQuery($query)->execute();
						}
						catch (RuntimeException $exception)
						{
                            BwPostmanHelper::logException($exception, 'InstallHelper BE');

                            $converted = false;

							// Still render the error message from the Exception object
							Factory::getApplication()->enqueueMessage($exception->getMessage(), 'error');
						}
					}
				}
			}
		}

		// Show if there was some error
		if (!$converted)
		{
			// Show an error message telling to check database problems
			Factory::getApplication()->enqueueMessage(Text::_('JLIB_DATABASE_ERROR_DATABASE_UPGRADE_FAILED'), 'error');
		}
	}

	/**
	 * Are the tables already converted?
	 *
	 * @param string $test_table the table to check conversion for
	 *
	 * @return  boolean
	 *
	 * @throws Exception
	 *
	 * @since   2.0.0
	 */
	public static function tablesAreConverted(string $test_table = ''): bool
	{
		//get database name
		$config     = Factory::getApplication()->getConfig();
		$dbprefix   = $config->get('dbprefix');
		$table_name = $dbprefix . $test_table;
		$ret        = false;

		$_db = Factory::getContainer()->get(DatabaseInterface::class);

		$query  = 'SHOW TABLE STATUS WHERE Name = ' . $_db->quote($table_name);

		try
		{
			$_db->setQuery($query);

			$table_status = $_db->loadAssoc();

			if ($table_status['Collation'] == 'utf8mb4_unicode_ci')
			{
				$ret = true;
			}
		}
		catch (RuntimeException $exception)
		{
            BwPostmanHelper::logException($exception, 'InstallHelper BE');

            Factory::getApplication()->enqueueMessage($exception->getMessage(), 'error');
		}

		return $ret;
	}

	/**
	 * Method to adjust field access in table mailinglists
	 *
	 * in prior versions of BwPostman access holds the values like viewlevels, but beginning with 0.
	 * But 0 is in Joomla the value for new dataset, so in version 1.0.1 of BwPostman this will be adjusted (incremented)
	 *
	 * @return    boolean
	 *
	 * @since    3.0.0 here, before at install script since 1.0.1
	 *
	 */
	public static function adjustMLAccess(): bool
	{
		$logOptions   = array();
		$logger = BwLogger::getInstance($logOptions);

		$db = Factory::getContainer()->get(DatabaseInterface::class);
		$query = $db->getQuery(true);

		$query->update($db->quoteName('#__bwpostman_mailinglists'));
		$query->set($db->quoteName('access') . " = " . $db->quoteName('access') . '+1');

		try
		{
			$db->setQuery($query);
			$db->execute();
		}
		catch (RuntimeException $exception)
		{
            BwPostmanHelper::logException($exception, 'InstallHelper BE');

            $message =  $exception->getMessage();
			$logger->addEntry(new LogEntry($message, BwLogger::BW_ERROR, 'maintenance'));

			return  false;
		}

		return true;
	}

	/**
	 * Runs the check and repair tables routine session- and user-state-free
	 * via the neutral maintenance model methods, replicating the chain of the
	 * maintenance updateCheckSave layout (GUI tCheck steps 2-6), for the api
	 * and cli clients which never reach the maintenance GUI after an install
	 * or update.
	 *
	 * Error isolation is part of the contract: this method never throws and
	 * never prints. The residual echo output of the neutral methods is
	 * buffered away around every call, the structured return arrays are
	 * collected into the result, and any error is sent to the bwpostman debug
	 * log through the BwLoggerService.
	 *
	 * The chain is wrapped in a restore point bracket with GUI parity to
	 * MaintenancejsonController::tCheck(): saveTablesNeutral() runs first as step0
	 * (the XML backup of the tables; on failure only a warning is logged and the
	 * check continues, GUI precedent: tCheck step0 sets alertClass warning),
	 * createRestorePointNeutral() runs next
	 * (step1, BwException 1300 there — without the net no check runs), and
	 * deleteRestorePointNeutral() runs after a fully successful chain (step7,
	 * BwException 1370 there — a failed delete is only a warning, the repair is
	 * finished at that point). On a chain failure no delete and no
	 * auto-restore happen; the restore point stays in place and a hint is
	 * logged.
	 *
	 * @return  array  Structured result: 'ok' flag, the collected 'steps' arrays, 'error'/'warning' messages on failure
	 *
	 * @since   4.4.1
	 */
	public static function checkAndRepairTables(): array
	{
		$result             = array('ok' => true, 'steps' => array(), 'error' => null);
		$logger             = null;
		$restorePointCreated = false;

		try
		{
			$app = Factory::getApplication();

			if (!method_exists($app, 'bootComponent'))
			{
				// No component boot possible in this context: silent no-op
				return $result;
			}

			// Same instantiation pattern as the console plugin: boot the component
			// and create the model through its MVC factory, so the model gets its
			// services (logger, restore core) injected by BwPostmanMVCFactory
			$component = $app->bootComponent('com_bwpostman');
			$model     = $component->getMVCFactory()->createModel('Maintenance', 'Administrator');

			/** @var BwLoggerInterface $logger */
			$logger = $model->getLogger();

			// Step0, GUI parity with tCheck step0: XML backup of the tables before
			// the restore point and the chain. Soft layer: on failure the check
			// continues with a warning (tCheck sets alertClass warning and
			// proceeds there); the restore point below stays the hard gate.
			$saveResult = self::callNeutralBuffered(static fn () => $model->saveTablesNeutral(new BwRestoreState()));
			$result['steps']['saveTables'] = $saveResult;

			if (!($saveResult['ok'] ?? false))
			{
				$result['warning'] = (string) ($saveResult['message'] ?? 'saveTablesNeutral failed');

				try
				{
					$logger?->warning('BwPostman table backup before the table check failed, continuing with warning: ' . $result['warning']);
				}
				catch (Throwable)
				{
					// Logging must never break the installer either
				}
			}
			else
			{
				try
				{
					$logger?->info('BwPostman table backup before the table check written to: ' . (string) ($saveResult['path'] ?? ''));
				}
				catch (Throwable)
				{
					// Logging must never break the installer either
				}
			}

			// Restore point bracket, GUI parity with tCheck step1: no net, no check
			$createResult = self::callNeutralBuffered(static fn () => $model->createRestorePointNeutral(new BwRestoreState()));
			$result['steps']['createRestorePoint'] = $createResult;

			if (!($createResult['ok'] ?? false))
			{
				// GUI precedent: tCheck step1 throws BwException 1300 and the chain stops
				$result['ok']    = false;
				$result['error'] = (string) ($createResult['message'] ?? 'createRestorePointNeutral failed');

				self::logTableCheckError(new Exception($result['error']), $logger);

				return $result;
			}

			$restorePointCreated = true;
			$state               = new BwRestoreState();

			// Chain of tmpl/maintenance/updatechecksave.php (GUI tCheck steps 2-6) with
			// the neutral model variants; every call is buffered so no HTML lands in
			// an api response or cli stream
			$needed = self::callNeutralBuffered(static fn () => $model->getNeededTablesNeutral($state));
			$result['steps']['getNeededTables'] = $needed;

			$installed = self::callNeutralBuffered(static fn () => $model->getTableNamesFromDBNeutral(false, $state));
			$result['steps']['getTableNamesFromDB'] = $installed;

			$installedNames = array_values(array_map(
				static fn (array $table): string => (string) ($table['tableNameGeneric'] ?? ''),
				$installed['tables'] ?? array()
			));

			$result['steps']['checkTableNames'] = self::callNeutralBuffered(
				static fn () => $model->checkTableNamesNeutral($needed['tables'] ?? array(), $installedNames, 'check', $state)
			);

			foreach (($needed['tables'] ?? array()) as $checkTable)
			{
				$result['steps']['checkTableColumns'][] = self::callNeutralBuffered(
					static fn () => $model->checkTableColumnsNeutral($checkTable, $state)
				);
			}

			foreach (array('checkAssetIdNeutral', 'checkAssetParentIdNeutral', 'checkUserIdsNeutral') as $assetCheck)
			{
				$result['steps'][$assetCheck] = self::callNeutralBuffered(static fn () => $model->{$assetCheck}($state));
			}

			// Restore point cleanup, GUI parity with tCheck step7
			$deleteResult = self::callNeutralBuffered(static fn () => $model->deleteRestorePointNeutral(new BwRestoreState()));
			$result['steps']['deleteRestorePoint'] = $deleteResult;

			if (!($deleteResult['ok'] ?? false))
			{
				// GUI precedent: tCheck step7 throws BwException 1370 after the repair,
				// so the check counts as completed with a warning
				$result['warning'] = (string) ($deleteResult['message'] ?? 'deleteRestorePointNeutral failed');

				self::logTableCheckError(new Exception($result['warning']), $logger);
			}
		}
		catch (Throwable $throwable)
		{
			$result['ok']    = false;
			$result['error'] = $throwable->getMessage();

			self::logTableCheckError($throwable, $logger);

			// No delete and no auto-restore on a chain failure (GUI parity: tCheck
			// does not auto-restore on step 2-6 failures either); the restore point
			// stays in place, so log a hint how to reach it
			if ($restorePointCreated)
			{
				try
				{
					$logger?->warning('BwPostman table check after install/update aborted: a restore point (temporary *_tmp tables) still exists and can be restored through the maintenance view.');
				}
				catch (Throwable)
				{
					// Logging must never break the installer either
				}
			}
		}

		return $result;
	}

	/**
	 * Calls a neutral maintenance model method with the residual echo output
	 * buffered away, so no HTML lands in an api response or cli stream.
	 *
	 * @param   callable  $call  The neutral model call returning a structured array
	 *
	 * @return  array  The structured result of the call
	 *
	 * @throws  Throwable  Re-thrown from the wrapped call after the buffer is cleaned
	 *
	 * @since   4.4.1
	 */
	private static function callNeutralBuffered(callable $call): array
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
	 * Sends a table check error to the bwpostman debug log through the
	 * BwLoggerService. The logging itself is guarded, too: it must never
	 * break the install or update either.
	 *
	 * @param   Throwable               $throwable  The caught error
	 * @param   BwLoggerInterface|null  $logger     The logger service, if one was reached
	 *
	 * @return  void
	 *
	 * @since   4.4.1
	 */
	private static function logTableCheckError(Throwable $throwable, ?BwLoggerInterface $logger = null): void
	{
		try
		{
			if ($logger === null && class_exists(BwLoggerService::class))
			{
				$logger = new BwLoggerService();
			}

			$logger?->error(
				'BwPostman table check after install/update failed: ' . get_class($throwable) . ' '
				. $throwable->getMessage() . ' in ' . $throwable->getFile() . ' at line ' . $throwable->getLine()
			);
		}
		catch (Throwable)
		{
			// Logging must never break the installer either
		}
	}
}
