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
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwLogText;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwPostmanErrorCodes;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwMaintenanceRestoreCoreServiceInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwRestoreState;
use Exception;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Factory\MVCFactoryAwareTrait;
use Joomla\Console\Command\AbstractCommand;
use RuntimeException;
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
        $title = BwLogText::prepareTextMessage(Text::_('COM_BWPOSTMAN_CLI_BACKUP_RESTORE_HEAD'));

        $this->ioStyle->title($title);

        $this->ioStyle->text(BwLogText::prepareTextMessage(Text::_('COM_BWPOSTMAN_CLI_BACKUP_LOAD_BWPOSTMAN_COMPONENT')));

        try
        {
            $this->initialiseComponent($this->getApplication());
        }
        catch (Throwable $e)
        {
            $this->ioStyle->error([
                BwLogText::prepareTextMessage(Text::_('COM_BWPOSTMAN_CLI_BACKUP_ERR_CANNOT_LOAD_BWPOSTMAN_COMPONENT')),
                $e->getMessage(),
            ]);

            return BwPostmanErrorCodes::EXIT_FATAL_ERROR;
        }

        $filename = $this->cliInput->getOption('filename');

        // Validate filename: not empty, no path traversal
        if (empty($filename) || !is_string($filename))
        {
            $this->ioStyle->error(BwLogText::prepareTextMessage(Text::_('COM_BWPOSTMAN_CLI_BACKUP_RESTORE_ERR_FILENAME_EMPTY')));
            return BwPostmanErrorCodes::EXIT_FUNCTIONAL_ERROR;
        }

        // Prevent path traversal
        if (strpos($filename, '../') !== false || strpos($filename, '..\\') !== false)
        {
            $this->ioStyle->error(BwLogText::prepareTextMessage(Text::_('COM_BWPOSTMAN_CLI_BACKUP_RESTORE_ERR_FILENAME_INVALID')));
            return BwPostmanErrorCodes::EXIT_FUNCTIONAL_ERROR;
        }

        // Ensure BWPM_BACKUP ends with directory separator
        $backupPath = rtrim(BWPM_BACKUP, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $restorePath = $backupPath . $filename;

        // Check if file exists
        if (!file_exists($restorePath))
        {
            $this->ioStyle->error(BwLogText::prepareTextMessage(Text::sprintf('COM_BWPOSTMAN_CLI_BACKUP_RESTORE_ERR_FILE_NOT_FOUND', $restorePath)));
            return BwPostmanErrorCodes::EXIT_FUNCTIONAL_ERROR;
        }

        $this->ioStyle->text(BwLogText::prepareTextMessage(Text::_('COM_BWPOSTMAN_CLI_BACKUP_LOAD_MAINTENANCE_MODEL')));

        try
        {
            /** @var MaintenanceModel $model */
            $model = $this->getMVCFactory()->createModel('Maintenance', 'Administrator');
        }
        catch (Throwable $e)
        {
            $this->ioStyle->error([
                BwLogText::prepareTextMessage(Text::_('COM_BWPOSTMAN_CLI_BACKUP_ERR_CANNOT_LOAD_MAINTENANCE_MODEL')),
                $e->getMessage(),
            ]);

            return BwPostmanErrorCodes::EXIT_INIT_ERROR;
        }

        $restoreFile      = $filename;
        $restoreFileParts = explode('.', $restoreFile);

        // Work on a temporary copy of the source file only: the copy lives at the
        // same temp location the buffer file uses (config tmp_path, see
        // MaintenanceModel::getBufferFile()), so the source file in the backup
        // folder is never modified or deleted on any path. The model unlinks
        // state->dest itself at the last table (reWriteTablesNeutral), the
        // finally block below disposes of whatever still exists afterwards.
        $tmpPath = (string) $this->getApplication()->getConfig()->get('tmp_path');
        $tmpCopy = $tmpPath . '/bwpostman_restore_src_' . uniqid() . '_' . basename($restorePath);

        if (!copy($restorePath, $tmpCopy))
        {
            $this->ioStyle->error(BwLogText::prepareTextMessage(Text::sprintf('COM_BWPOSTMAN_CLI_BACKUP_RESTORE_ERR_TMP_COPY', $restorePath, $tmpCopy)));

            return BwPostmanErrorCodes::EXIT_FUNCTIONAL_ERROR;
        }

        $workFile = $tmpCopy;

        if (end($restoreFileParts) === 'zip')
        {
            // Decompress the COPY: the helper deletes the copied ZIP itself
            // (BwPostmanMaintenanceHelper::decompressBackupFile(), File::delete($srcFileName))
            // and returns the extracted XML inside tmp_path/bwpm_unzipped
            $extracted = BwPostmanMaintenanceHelper::decompressBackupFile($tmpCopy, $restoreFile);

            if (is_string($extracted))
            {
                $workFile = $extracted;
            }
        }

        // Execute the restore steps via the restore core service, sequentially in one process (no Ajax, no session)
        $this->ioStyle->createProgressBar(12);
        $this->ioStyle->progressStart(12);

        try
        {
            try
            {
                /** @var BwMaintenanceRestoreCoreServiceInterface $restoreCore */
                $restoreCore = $model->getRestoreCoreService();
            }
            catch (RuntimeException $e)
            {
                // Init error: the core was not injected into the model (wiring problem)
                $this->ioStyle->progressFinish();
                $this->ioStyle->error([
                    BwLogText::prepareTextMessage(Text::_('COM_BWPOSTMAN_CLI_BACKUP_ERR_CANNOT_LOAD_MAINTENANCE_MODEL')),
                    $e->getMessage(),
                ]);

                return BwPostmanErrorCodes::EXIT_INIT_ERROR;
            }

            // Parse the backup file session-free via the neutral model variant; the
            // parsed backup context (generals, backupVersion, comAssets, userGroups,
            // tmpFile) travels in the state, not in UserState. The call goes through
            // the core's output-buffering wrapper so the model's residual GUI echo
            // never reaches the CLI console; the return value is passed through as-is.
            $state = new BwRestoreState();
            // dest is the temporary working copy, never the source file in the backup folder
            $state->dest = $workFile;

            $parseResult = $restoreCore->callModelNeutral(
                fn () => $model->parseTablesDataNeutral($workFile, $state)
            );
            $state->parsedTableNames = $parseResult['tableNames'] ?? [];

            if (empty($state->parsedTableNames))
            {
                $this->ioStyle->progressFinish();
                $this->ioStyle->error(BwLogText::prepareTextMessage(Text::_(BwPostmanErrorCodes::getLanguageKey(BwPostmanErrorCodes::ERROR_RESTORE_NO_TABLES))));

                return BwPostmanErrorCodes::EXIT_FUNCTIONAL_ERROR;
            }

            $restoreCore->setProgressCallback(
                function (array $progressData): void
                {
                    if (($progressData['context'] ?? '') === 'step_complete')
                    {
                        $this->ioStyle->progressAdvance();
                    }

                    if (($progressData['type'] ?? 'info') === 'error')
                    {
                        $this->ioStyle->warning(BwLogText::prepareTextMessage((string) $progressData['message']));
                    }
                    elseif (($progressData['type'] ?? 'info') === 'warning')
                    {
                        $this->ioStyle->warning(BwLogText::prepareTextMessage((string) $progressData['message']));
                    }
                }
            );

            for ($step = 1; $step <= 12; $step++)
            {
                $state = $restoreCore->runStep($step, $state);
            }

            $this->ioStyle->progressFinish();
            $this->ioStyle->success(BwLogText::prepareTextMessage(Text::_('COM_BWPOSTMAN_CLI_BACKUP_RESTORE_LBL_COMPLETE')));

            return BwPostmanErrorCodes::EXIT_SUCCESS;
        }
        catch (Throwable $e)
        {
            // Fatal cases must be caught here: an unhandled throwable would land
            // at the process as exit code 1, not 255 (Joomla console maps 0 to 1)
            $this->ioStyle->progressFinish();

            $exitCode    = BwPostmanErrorCodes::toExitCodeForThrowable($e);
            $languageKey = BwPostmanErrorCodes::getLanguageKey((int) $e->getCode());
            $message     = BwLogText::prepareTextMessage($languageKey !== 'COM_BWPOSTMAN_ERROR_UNKNOWN'
                ? Text::_($languageKey)
                : $e->getMessage());

            $this->ioStyle->error(
                sprintf('[%d] %s', $e->getCode(), $message)
            );

            return $exitCode;
        }
        finally
        {
            // Dispose of the temporary working copy if it still exists (on success the
            // model already unlinked it as state->dest at the last table). This runs
            // on the success path AND on every error/early-return path. The source
            // file in the backup folder is never touched.
            foreach (array_unique([$workFile, $tmpCopy]) as $fileToClean)
            {
                if (is_string($fileToClean) && $fileToClean !== '' && is_file($fileToClean))
                {
                    @unlink($fileToClean);
                }
            }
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
