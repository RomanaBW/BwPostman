<?php
/**
 * BwPostman Console Command BackupRestore
 *
 * BwPostman console command to restore a backup
 *
 * @version %%version_number%%
 * @package BwPostman-CLI commands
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

namespace BoldtWebservice\Component\BwPostman\Administrator\CliCommands;

// BwPostman default path for Backups
if (!defined('BWPM_BACKUP')) define('BWPM_BACKUP', JPATH_SITE . '/images/com_bwpostman/backup_tables');

use BoldtWebservice\Component\BwPostman\Administrator\Traits\CliCommands\ConfigureIO;
use BoldtWebservice\Component\BwPostman\Administrator\Traits\CliCommands\InitialiseComponent;
use BoldtWebservice\Component\BwPostman\Administrator\Helper\BwPostmanMaintenanceHelper;
use BoldtWebservice\Component\BwPostman\Administrator\Model\MaintenanceModel;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwPostmanErrorCodes;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwMaintenanceRestoreCoreServiceInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwRestoreState;
use Exception;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Factory\MVCFactoryAwareTrait;
use Joomla\Console\Command\AbstractCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

/**
 * BwPostman CLI Command BackupRestore
 *
 * @package      BwPostman-Admin
 *
 * @subpackage    CLICommands
 *
 * @since       4.4.0
 *
 * @noinspection PhpUnused
 */
class BackupRestore extends AbstractCommand
{
    use ConfigureIO;
    use InitialiseComponent;
    use MVCFactoryAwareTrait;

    /**
     * Highest restore step implemented by the core service. Steps above this
     * one are still stubs (implemented in task 2c); the driver guard in
     * doExecute() stops after this step and never reports success beyond it.
     *
     * @var    int
     *
     * @since  4.4.0
     */
    private const LAST_IMPLEMENTED_STEP = 3;

    /**
     * The default command name
     *
     * @var    string
     *
     * @since  4.4.0
     */
    protected static $defaultName = 'bwpostman:backup:restore';

    /**
     * Internal function to execute the command.
     *
     * @param   InputInterface   $input   The input to inject into the command.
     * @param   OutputInterface  $output  The output to inject into the command.
     *
     * @return  int  The command exit code
     *
     * @throws Exception
     *
     * @since   4.4.0
     */
    protected function doExecute(InputInterface $input, OutputInterface $output): int
    {
        $this->configureSymfonyIO($input, $output);
        $title = Text::_('COM_BWPOSTMAN_CLI_BACKUP_RESTORE_HEAD');

        $this->ioStyle->title($title);

        $this->ioStyle->text(Text::_('COM_BWPOSTMAN_CLI_BACKUP_LOAD_BWPOSTMAN_COMPONENT'));

        try
        {
            $this->initialiseComponent($this->getApplication());
        }
        catch (Throwable $e)
        {
            $this->ioStyle->error([
                Text::_('COM_BWPOSTMAN_CLI_BACKUP_ERR_CANNOT_LOAD_BWPOSTMAN_COMPONENT'),
                $e->getMessage(),
            ]);

            return BwPostmanErrorCodes::EXIT_FATAL_ERROR;
        }

        $filename = $this->cliInput->getOption('filename');
        
        // Validate filename: not empty, no path traversal
        if (empty($filename) || !is_string($filename))
        {
            $this->ioStyle->error(Text::_('COM_BWPOSTMAN_CLI_BACKUP_RESTORE_ERR_FILENAME_EMPTY'));
            return BwPostmanErrorCodes::EXIT_FUNCTIONAL_ERROR;
        }
        
        // Prevent path traversal
        if (strpos($filename, '../') !== false || strpos($filename, '..\\') !== false)
        {
            $this->ioStyle->error(Text::_('COM_BWPOSTMAN_CLI_BACKUP_RESTORE_ERR_FILENAME_INVALID'));
            return BwPostmanErrorCodes::EXIT_FUNCTIONAL_ERROR;
        }
        
        // Ensure BWPM_BACKUP ends with directory separator
        $backupPath = rtrim(BWPM_BACKUP, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $restorePath = $backupPath . $filename;
        
        // Check if file exists
        if (!file_exists($restorePath))
        {
            $this->ioStyle->error(Text::sprintf('COM_BWPOSTMAN_CLI_BACKUP_RESTORE_ERR_FILE_NOT_FOUND', $restorePath));
            return BwPostmanErrorCodes::EXIT_FUNCTIONAL_ERROR;
        }

        $this->ioStyle->text(Text::_('COM_BWPOSTMAN_CLI_BACKUP_LOAD_MAINTENANCE_MODEL'));

        try
        {
            /** @var MaintenanceModel $model */
            $model = $this->getMVCFactory()->createModel('Maintenance', 'Administrator');
        }
        catch (Throwable $e)
        {
            $this->ioStyle->error([
                Text::_('COM_BWPOSTMAN_CLI_BACKUP_ERR_CANNOT_LOAD_MAINTENANCE_MODEL'),
                $e->getMessage(),
            ]);

            return BwPostmanErrorCodes::EXIT_INIT_ERROR;
        }

        $restoreFile      = $filename;
        $restoreFileParts = explode('.', $restoreFile);

        if (end($restoreFileParts) === 'zip')
        {
            $restorePath = BwPostmanMaintenanceHelper::decompressBackupFile($restorePath, $restoreFile);
        }

        // Execute the restore steps via the restore core service, sequentially in one process (no Ajax, no session)
        $this->ioStyle->createProgressBar(12);
        $this->ioStyle->progressStart(12);

        try
        {
            // Parse the backup file; its table names are the input for the core's step 2
            $tableNames = $model->parseTablesData($restorePath);

            if (!is_array($tableNames))
            {
                $this->ioStyle->error(Text::_(BwPostmanErrorCodes::getLanguageKey(BwPostmanErrorCodes::ERROR_RESTORE_NO_TABLES)));

                return BwPostmanErrorCodes::EXIT_FUNCTIONAL_ERROR;
            }

            /** @var BwMaintenanceRestoreCoreServiceInterface $restoreCore */
            $restoreCore = $model->getRestoreCoreService();
            $restoreCore->setProgressCallback(
                function (array $progressData): void
                {
                    if (($progressData['context'] ?? '') === 'step_complete')
                    {
                        $this->ioStyle->progressAdvance();
                    }

                    if (($progressData['type'] ?? 'info') === 'error')
                    {
                        $this->ioStyle->warning($progressData['message']);
                    }
                }
            );

            $state = new BwRestoreState();
            $state->parsedTableNames = $tableNames;

            for ($step = 1; $step <= 12; $step++)
            {
                // Guard: core steps above LAST_IMPLEMENTED_STEP are still stubs (task 2c).
                // 2c implements them and removes this guard; until then no success may be reported.
                if ($step > self::LAST_IMPLEMENTED_STEP)
                {
                    $this->ioStyle->warning(Text::_('COM_BWPOSTMAN_CLI_BACKUP_RESTORE_NOT_IMPLEMENTED'));

                    return BwPostmanErrorCodes::EXIT_FUNCTIONAL_ERROR;
                }

                $state = $restoreCore->runStep($step, $state);
            }

            $this->ioStyle->progressFinish();
            $this->ioStyle->success(Text::_('COM_BWPOSTMAN_CLI_BACKUP_RESTORE_LBL_COMPLETE'));

            return BwPostmanErrorCodes::EXIT_SUCCESS;
        }
        catch (Throwable $e)
        {
            // Fatal cases must be caught here: an unhandled throwable would land
            // at the process as exit code 1, not 255 (Joomla console maps 0 to 1)
            $exitCode    = BwPostmanErrorCodes::toExitCodeForThrowable($e);
            $languageKey = BwPostmanErrorCodes::getLanguageKey((int) $e->getCode());
            $message     = $languageKey !== 'COM_BWPOSTMAN_ERROR_UNKNOWN'
                ? Text::_($languageKey)
                : $e->getMessage();

            $this->ioStyle->error(
                sprintf('[%d] %s', $e->getCode(), $message)
            );

            return $exitCode;
        }
    }

    /**
     * Configure the command.
     *
     * @return  void
     *
     * @throws Exception
     *
     * @since   4.4.0
     */
    protected function configure(): void
    {
        // Set actual options
        $this->addOption('filename', null, InputOption::VALUE_REQUIRED, Text::_('COM_BWPOSTMAN_CLI_BACKUP_RESTORE_OPT_FILENAME'));
        $this->setDescription(Text::_('COM_BWPOSTMAN_CLI_BACKUP_RESTORE_DESC'));
        $this->setHelp(Text::_('COM_BWPOSTMAN_CLI_BACKUP_RESTORE_HELP'));
    }
}
