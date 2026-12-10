<?php
/**
 * BwPostman Console Command BackupTake
 *
 * BwPostman console command to take a backup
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

use BoldtWebservice\Component\BwPostman\Administrator\Service\BwPostmanErrorCodes;
use BoldtWebservice\Component\BwPostman\Administrator\Traits\CliCommands\ConfigureIO;
use BoldtWebservice\Component\BwPostman\Administrator\Traits\CliCommands\InitialiseComponent;
use BoldtWebservice\Component\BwPostman\Administrator\Model\MaintenanceModel;
use Exception;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Factory\MVCFactoryAwareTrait;
use Joomla\Console\Command\AbstractCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

/**
 * BwPostman CLI Command BackupTake
 *
 * @package      BwPostman-Admin
 *
 * @subpackage    CLICommands
 *
 * @since       4.4.0
 *
 * @noinspection PhpUnused
 */
class BackupTake extends AbstractCommand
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
    protected static $defaultName = 'bwpostman:backup:take';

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
        $session    = Factory::getApplication()->getSession();
        $compressed = self::normalizeCompressedOption($input->getOption('compressed'));

        $this->configureSymfonyIO($input, $output);
        $title = Text::_('COM_BWPOSTMAN_CLI_BACKUP_TAKE_UNCOMPRESSED_HEAD');

        if ($compressed)
        {
            $title = Text::_('COM_BWPOSTMAN_CLI_BACKUP_TAKE_COMPRESSED_HEAD');
        }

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

            return 255;
        }

        $session->set('plg_bwpm_console_backup.compressed', $compressed);
        $session->set('plg_bwpm_console_backup.filename', $this->cliInput->getOption('filename') ?? '');
//        $session->set('plg_bwpm_console_backup.backup_path', $this->cliInput->getOption('backup_path') ?? null);
        $session->set('plg_bwpm_console_backup.errorMsg', '');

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

            return 254;
        }

        $saveResult = $model->saveTables($this->cliInput->getOption('filename') ?? '');

        // Output backup result
        if ($saveResult === false)
        {
            $errorMsg = $session->get('plg_bwpm_console_backup.errorMsg', 'Backup creation or validation failed');
            $errorCode = $session->get('plg_bwpm_console_backup.errorCode', BwPostmanErrorCodes::ERROR_BACKUP_WRITE_FAILED);

            // Check if this is a validation error
            $isValidationError = $errorCode >= 1402 && $errorCode <= 1405;

            if ($isValidationError)
            {
                $languageKey = BwPostmanErrorCodes::getLanguageKey($errorCode);
                $displayMsg = Text::_($languageKey);
                $this->ioStyle->error(Text::sprintf('COM_BWPOSTMAN_CLI_BACKUP_ERR_VALIDATION_FAILED', $displayMsg));
            }
            else
            {
                $this->ioStyle->error(Text::sprintf('COM_BWPOSTMAN_CLI_BACKUP_ERR_UNABLE_TO_BACKUP', $errorMsg));
            }

            return BwPostmanErrorCodes::EXIT_FUNCTIONAL_ERROR;
        }
        else
        {
            $resultParts = explode('/', $saveResult);
            $fileName = end($resultParts);
            $filePath = implode('/', array_slice($resultParts, 0, -1));
            $outputString = "Filepath: " . $filePath . "\n\n" . "Filename: " . $fileName;

            $this->ioStyle->success(Text::sprintf('COM_BWPOSTMAN_CLI_BACKUP_TAKE_LBL_COMPLETE', $outputString));

            return 0;
        }
    }

    /**
     * Normalize the raw --compressed option value to a bool.
     *
     * A bare --compressed without value makes getOption() return null, which
     * means "compress". Every other value, including the option default (the
     * component setting compress_backup), goes through filter_var.
     *
     * @param   mixed  $optionValue  The raw value of the --compressed option
     *
     * @return  bool
     *
     * @since   4.4.0
     */
    public static function normalizeCompressedOption(mixed $optionValue): bool
    {
        return $optionValue === null ? true : filter_var($optionValue, FILTER_VALIDATE_BOOLEAN);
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
        // Set default values
        $compressed = ComponentHelper::getParams('com_bwpostman')->get('compress_backup', true);

        // Set actual options
        $this->addOption('compressed', null, InputOption::VALUE_OPTIONAL, Text::_('COM_BWPOSTMAN_CLI_BACKUP_TAKE_OPT_COMPRESSED'), $compressed);
        $this->addOption('filename', null, InputOption::VALUE_OPTIONAL, Text::_('COM_BWPOSTMAN_CLI_BACKUP_TAKE_OPT_FILENAME'), null);
//        $this->addOption('backup_path', null, InputOption::VALUE_OPTIONAL, Text::_('COM_BWPOSTMAN_CLI_BACKUP_TAKE_OPT_BACKUP_PATH'), null);
        $this->setDescription(Text::_('COM_BWPOSTMAN_CLI_BACKUP_TAKE_DESC'));
        $this->setHelp(Text::_('COM_BWPOSTMAN_CLI_BACKUP_TAKE_HELP'));
    }

}
