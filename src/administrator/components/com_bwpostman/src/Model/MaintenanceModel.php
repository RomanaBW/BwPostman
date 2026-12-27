<?php
/**
 * BwPostman Newsletter Component
 *
 * BwPostman maintenance model for backend.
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

namespace BoldtWebservice\Component\BwPostman\Administrator\Model;

// Check to ensure this file is included in Joomla!
defined('_JEXEC') or die('Restricted access');

// BwPostman default path for Backups
if (!defined('BWPM_BACKUP')) define('BWPM_BACKUP', JPATH_SITE . '/images/com_bwpostman/backup_tables');

use BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwException;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwBackupValidatorServiceAwareInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwBackupValidatorServiceAwareTrait;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwXmlParserServiceAwareInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwXmlParserServiceAwareTrait;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwMaintenanceRestoreCoreServiceAwareInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwMaintenanceRestoreCoreServiceAwareTrait;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwRestoreState;
use DOMDocument;
use DOMElement;
use Exception;
use Joomla\CMS\Access\Rules;
use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Table\Asset;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Users\Administrator\Model\GroupModel;
use Joomla\Database\DatabaseInterface;
use Joomla\Session\SessionInterface;
use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\Filesystem\Folder;
use Joomla\Filesystem\File;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use BoldtWebservice\Component\BwPostman\Administrator\Helper\BwPostmanHelper;
use BoldtWebservice\Component\BwPostman\Administrator\Helper\BwPostmanMaintenanceHelper;
use BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwLogger;
use BoldtWebservice\Component\BwPostman\Administrator\Traits\BwLoggerTrait;
use RuntimeException;
use SimpleXMLElement;
use stdClass;

/**
 * BwPostman maintenance page model
 *
 * @package       BwPostman-Admin
 *
 * @subpackage    MaintenancePage
 *
 * @since         1.0.1
 */
class MaintenanceModel extends BaseDatabaseModel implements BwXmlParserServiceAwareInterface, BwBackupValidatorServiceAwareInterface, BwMaintenanceRestoreCoreServiceAwareInterface
{
    use BwLoggerTrait;
    use BwXmlParserServiceAwareTrait;
    use BwBackupValidatorServiceAwareTrait;
    use BwMaintenanceRestoreCoreServiceAwareTrait;
    /**
     * Array to hold table names of tables used by BwPostman.
     * Needed, because multiple shapes of names are necessary.
     * Also needed, because we might hold names of tables used with plugins
     *
     * @var array
     *
     * @since 2.0.0
     */
    protected array $tableNames = [];

    /**
     * @var array
     *
     * @since 2.0.0
     */
    protected array $componentRules = [];

    /**
     * Array to hold rules of component and sections
     *
     * @var array
     *
     * @since 2.0.0
     */
    protected array $sectionRules = [];

    /**
     * Array to hold names of columns of asset table
     *
     * @var array
     *
     * @since 2.0.0
     */
    protected array $assetColnames = [];

    /**
     * Array to hold used groups with title and id
     *
     * @var array
     *
     * @since 2.0.0
     */
    protected array $usedGroups = [];

    /**
     * Array of tables of sections with assets
     *
     * @var array
     *
     * @since 2.0.0
     */
    protected array $assetTargetTables = ['component', 'campaigns', 'mailinglists', 'newsletters', 'subscribers', 'templates'];

    /**
     * Instance of BwLogger
     *
     * @var BwLogger
     *
     * @since 2.4.0
     */
    /**
     * Database object
     *
     * @var object
     *
     * @since 2.4.0
     */
    protected mixed $db = null;

    /**
     * DomDocument object
     *
     * @var object
     *
     * @since 2.4.0
     */
    protected object $xml;

    /**
     * DomDocument object, database part
     *
     * @var object
     *
     * @since 3.0.0
     */
    protected object $databaseXml;

    /**
     * Array of tables which contains text columns that must be encoded with CDATA
     *
     * @var array
     *
     * @since 4.0.0
     */
    protected array $cdataTables = [
        '#__bwpostman_sendmailcontent',
        '#__bwpostman_tc_settings',
        '#__bwpostman_newsletters',
        '#__bwpostman_templates',
        '#__bwpostman_templates_tpl',
        '#__bwpostman_templates_tags',
    ];

    /**
     * Array of columns that must be encoded with CDATA
     *
     * @var array
     *
     * @since 4.0.0
     */
    protected array $cdataColumns = [
        '#__bwpostman_sendmailcontent' => ['body'],
        '#__bwpostman_tc_settings' => [
            'nonce',
            'priv',
            'pub',
            ],
        '#__bwpostman_newsletters' => ['html_version'],
        '#__bwpostman_templates' => [
            'tpl_html',
            'tpl_css',
            'tpl_article',
            'tpl_divider',
        ],
        '#__bwpostman_templates_tpl' => [
            'css',
            'header_tpl',
            'intro_tpl',
            'divider_tpl',
            'article_tpl',
            'readon_tpl',
            'footer_tpl',
            'button_tpl',
        ],
        '#__bwpostman_templates_tags' => [
            'tpl_tags_head_advanced',
            'tpl_tags_body_advanced',
            'tpl_tags_article_advanced_b',
            'tpl_tags_article_advanced_e',
            'tpl_tags_readon_advanced',
            'tpl_tags_legal_advanced_b',
            'tpl_tags_legal_advanced_e',
        ],
    ];

    /**
     * Constructor.
     *
     * @throws Exception
     *
     * @since   2.4.0
     *
     */
    public function __construct()
    {
        parent::__construct();

        $this->db = $this->getDatabase();
    }

    /**
     * Restore context for the neutral restore variants (*Neutral methods).
     *
     * Each neutral variant sets this from its BwRestoreState parameter, so the
     * deep helpers (getBaseAsset(), getBaseAssetItem(), rewriteAssetUserGroups())
     * read the backup context from here instead of UserState while a neutral
     * variant runs. Outside neutral variants it is null and those helpers fall
     * back to UserState, which keeps the installer and the backup path unchanged.
     *
     * @var BwRestoreState|null
     *
     * @since 4.4.0
     */
    private ?BwRestoreState $restoreState = null;

    /**
     * Set a value on the current restore state, mimicking the return contract of
     * CMSApplication::setUserState(): it returns the PREVIOUS value (Registry::set()
     * contract, Joomla 6.2.2 libraries/src/Application/CMSApplication.php:1233-1244;
     * identical in 5.4.11). healAssetUserGroupsNeutral() relies on this quirk.
     *
     * @param   string  $property  Property name on BwRestoreState
     * @param   mixed   $value     New value
     *
     * @return  mixed  The previous value, null if there was none
     *
     * @since 4.4.0
     */
    private function setRestoreStateValue(string $property, mixed $value): mixed
    {
        $previous = $this->restoreState->{$property} ?? null;
        $this->restoreState->{$property} = $value;

        return $previous;
    }

    /**
     * Method get actual setting if the backup should be compressed or not
     * CLI parameter is also considered
     *
     * @access      private
     *
     * @param   SessionInterface   $session
     * @param   bool               $isCli
     *
     * @return  bool
     *
     * @since       4.4.0
     */
    private function getCompressed(SessionInterface $session, bool $isCli = false): bool
    {
        $compressed = ComponentHelper::getParams('com_bwpostman')->get('compress_backup', true);

        if ($isCli)
        {
            $compressed = $session->get('plg_bwpm_console_backup.compressed');
        }

        return $compressed;
    }

    /**
     * Method get filename for the backup file
     * CLI parameter is considered
     *
     * @access           private
     *
     * @param   SessionInterface  $session
     * @param   bool              $isCli
     * @param   string|null       $backupFile
     *
     * @return string
     *
     * @throws Exception
     * @since            4.4.0
     */
    private function getFilename(SessionInterface $session, bool $isCli = false, ?string $backupFile = ''): string
    {
        $backupName = $backupFile;

        if ($isCli)
        {
            $backupName = $session->get('plg_bwpm_console_backup.filename', $backupFile);
        }

        if ($backupName === '')
        {
            $dottedVersion = BwPostmanHelper::getInstalledBwPostmanVersion();

            if ($dottedVersion === false)
            {
                $session->set('plg_bwpm_console_backup.errorMsg', Text::_('COM_BWPOSTMAN_CONSOLE_BACKUP_ERROR_NO_INSTALLED_VERSION'));

                return false;
            }

            $version  = str_replace('.', '_', $dottedVersion);
            $backupName = 'BwPostman_' . $version . '_Tables_' . Factory::getDate()->format('Y-m-d_H_i');
        }
        else
        {
            // Remove .xml if provided, all others with dot seems part of the filename
            $filenameParts = explode('.', $backupName);

            while (array_pop($filenameParts) === 'xml')
            {
                $backupName = implode('.', $filenameParts);
            }
        }

        return File::makeSafe($backupName . '.xml');
    }

    /**
     * Method get filepath for the backup file, create it if needed
     * CLI parameter is considered
     *
     * @access      private
     *
     * @param   SessionInterface  $session
     * @param   bool              $isCli
     * @param   bool              $update
     *
     * @return string|bool
     *
     * @since       4.4.0
     */
    private function getFilepath(SessionInterface $session, bool $isCli = false, bool $update = false): string|bool
    {
        $filepath = BWPM_BACKUP;

        if ($isCli)
        {
            $filepath = $session->get('plg_bwpm_console_backup.backup_path', BWPM_BACKUP);

//            $pathParts = explode('/', $filepath);
//
//            while (end($pathParts) === '')
//            {
//                array_pop($pathParts);
//            }
//
//            $filepath = implode('/', $pathParts);
//
//            if (!str_contains($filepath, JPATH_ROOT))
//            {
//                $filepath = JPATH_ROOT . $filepath;
//            }
        }

        $filepath = Folder::makeSafe($filepath);

        // create backup path if needed
        if (!Folder::exists($filepath))
        {
            if (!Folder::create($filepath))
            {
                $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_SAVE_TABLES_ERROR_FOLDER_NOT_FOUND', $filepath);
                $this->logError($message);
                $session->set('plg_bwpm_console_backup.errorMsg', $message);

                if ($update && !$isCli)
                {
                    echo '<p class="text-danger">' . $message . '</p>';

                    return false;
                }
            }
        }

        return $filepath;
    }

    /**
     * Method to back up tables
     *
     * Writes to temporary file first, validates through all three layers,
     * then moves to final location only if validation passes.
     *
     * Cannot use File::write() because we want to append data
     *
     * @access      public
     *
     * @param ?string  $backupName
     * @param   bool   $update
     *
     * @return  string|bool complete file path or false
     *
     * @throws Exception
     * @since       1.0.1
     */
    public function saveTables(?string $backupName, bool $update = false): bool|string
    {
        $app        = Factory::getApplication();
        $isCli      = $app->isClient('cli');

        // Access check.
        $permissions = $app->getUserState('com_bwpm.permissions', []);

        if (!$isCli && !$permissions['maintenance']['save'])
        {
            return false;
        }

        $session    = $app->getSession();
        $compressed = $this->getCompressed($session, $isCli);
        $backupFile = (string) $this->getFilename($session, $isCli, $backupName);
        $backupPath = $this->getFilepath($session, $isCli, $update);

        if (!$backupPath)
        {
            return false;
        }

        // The writing itself lives in the shared core writeTablesBackup(), so
        // saveTables() and saveTablesNeutral() cannot drift apart. The GUI/CLI
        // behavior (session messages, echo in update mode) is injected via
        // $session/$update/$isCli and stays bit-identical for these callers.
        $result = $this->writeTablesBackup($backupFile, (string) $backupPath, $compressed, new BwRestoreState(), $session, $update, $isCli);

        if (!$result['ok'])
        {
            return false;
        }

        return $update ? true : (string) $result['path'];
    }

    /**
     * Neutral variant of saveTables(): no echo, no UserState, no session, no
     * access check (the installer context is privileged, the GUI keeps its own
     * check in saveTables()).
     *
     * Compression comes from the component params (compress_backup), the
     * filename is auto-generated from the installed version and the date like
     * the empty-name branch of getFilename(), the path is BWPM_BACKUP (created
     * if needed) like getFilepath(). The writing itself is the shared core
     * writeTablesBackup().
     *
     * @param   BwRestoreState  $state  restore context for the neutral core
     *
     * @return  array{ok: bool, message: string, path?: string}
     *
     * @throws Exception
     *
     * @since   4.4.1
     */
    public function saveTablesNeutral(BwRestoreState $state): array
    {
        $this->restoreState = $state;

        $compressed = (bool) ComponentHelper::getParams('com_bwpostman')->get('compress_backup', true);

        // Auto filename like the empty-name branch of getFilename()
        $dottedVersion = BwPostmanHelper::getInstalledBwPostmanVersion();

        if ($dottedVersion === false)
        {
            $message = Text::_('COM_BWPOSTMAN_CONSOLE_BACKUP_ERROR_NO_INSTALLED_VERSION');
            $this->logError($message);

            return ['ok' => false, 'message' => $message];
        }

        $version    = str_replace('.', '_', $dottedVersion);
        $backupFile = File::makeSafe('BwPostman_' . $version . '_Tables_' . Factory::getDate()->format('Y-m-d_H_i') . '.xml');

        // BWPM_BACKUP path, created if needed, like getFilepath()
        $backupPath = Folder::makeSafe(BWPM_BACKUP);

        if (!Folder::exists($backupPath) && !Folder::create($backupPath))
        {
            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_SAVE_TABLES_ERROR_FOLDER_NOT_FOUND', $backupPath);
            $this->logError($message);

            return ['ok' => false, 'message' => $message];
        }

        return $this->writeTablesBackup($backupFile, $backupPath, $compressed, $state, null, false, false);
    }

    /**
     * Shared core of saveTables() and saveTablesNeutral(): writes the XML
     * backup to a temporary file first, validates through all three layers,
     * then moves to the final location only if validation passes, and applies
     * compression if requested.
     *
     * Cannot use File::write() because we want to append data.
     *
     * Session messages and GUI echo are only produced when $session/$update/
     * $isCli are passed by saveTables(); the neutral variant passes null/false.
     *
     * @param   string              $backupFile  The backup file name
     * @param   string              $backupPath  The backup folder
     * @param   bool                $compressed  Compress the backup file?
     * @param   BwRestoreState      $state       Restore context for the neutral table name lookup
     * @param   SessionInterface|null  $session  Session for CLI/GUI messages, null in neutral mode
     * @param   bool                $update      GUI update mode (echo + bool return contract)
     * @param   bool                $isCli       CLI client flag
     *
     * @return  array{ok: bool, message: string, path?: string, errorCode?: int}
     *
     * @throws Exception
     *
     * @since   4.4.1
     */
    private function writeTablesBackup(string $backupFile, string $backupPath, bool $compressed, BwRestoreState $state, ?SessionInterface $session, bool $update, bool $isCli): array
    {
        // Use temporary file path for atomic writing
        $finalPath = $backupPath . '/' . $backupFile;
        $tempPath = $backupPath . '/' . $backupFile . '.tmp';

        $handle = fopen($tempPath, 'wb');

        if ($handle === false)
        {
            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_SAVE_TABLES_ERROR_FOLDER_NOT_WRITABLE', $backupPath);
            $this->logError($message);

            if ($session !== null)
            {
                $session->set('plg_bwpm_console_backup.errorMsg', $message);
            }

            if ($update && !$isCli)
            {
                echo '<p class="text-danger">' . $message . '</p>';
            }

            return ['ok' => false, 'message' => $message];
        }

        try
        {
            // get all names of installed BwPostman tables
            $tableNamesResult = $this->getTableNamesFromDBNeutral(false, $state);

            if (!$tableNamesResult['ok'])
            {
                $message = Text::_('COM_BWPOSTMAN_CONSOLE_BACKUP_ERROR_GETTNG_TABLE_NAMES');

                if ($session !== null)
                {
                    $session->set('plg_bwpm_console_backup.errorMsg', $message);
                }

                fclose($handle);
                File::delete($tempPath);

                return ['ok' => false, 'message' => $message];
            }

            // Build file header XML
            $xmlHeader = $this->buildXmlHeader();

            if ($xmlHeader === false)
            {
                $message = Text::_('COM_BWPOSTMAN_CONSOLE_BACKUP_ERROR_BUILD_XML_HEADER');

                if ($session !== null)
                {
                    $session->set('plg_bwpm_console_backup.errorMsg', $message);
                }

                fclose($handle);
                File::delete($tempPath);

                return ['ok' => false, 'message' => $message];
            }

            foreach ($this->tableNames as $table)
            {
                $databaseXml = $this->databaseXml;

                $tablesXml = $this->xml->createElement('tables');

                $tableName = $table['tableNameGeneric'];

                // Build table description XML
                $tableStructure = $this->buildXmlStructure($tableName, $tablesXml);
                $databaseXml->appendChild($tablesXml);

                if ($tableStructure === false)
                {
                    $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_SAVE_TABLES_ERROR_WRITE_FILE_NAME', $finalPath);
                    $this->logError($message);

                    if ($session !== null)
                    {
                        $session->set('plg_bwpm_console_backup.errorMsg', $message);
                    }

                    if ($update && !$isCli)
                    {
                        echo '<p class="text-danger">' . $message . '</p>';
                    }

                    fclose($handle);
                    File::delete($tempPath);

                    return ['ok' => false, 'message' => $message];
                }
                else
                {
                    $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_SAVE_TABLES_WRITE_TABLE_SUCCESS', $tableName);
                    $this->logInfo($message);

                    if ($update && !$isCli)
                    {
                        echo '<p class="text-success">' . $message . '</p>';
                    }
                }

                // Build table data XML
                if (!$this->buildXmlData($tableName, $tablesXml))
                {
                    $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_SAVE_TABLES_ERROR_WRITE_FILE_NAME', $finalPath);
                    $this->logError($message);

                    if ($session !== null)
                    {
                        $session->set('plg_bwpm_console_backup.errorMsg', $message);
                    }

                    if ($update && !$isCli)
                    {
                        echo '<p class="text-danger">' . $message . '</p>';
                    }

                    fclose($handle);
                    File::delete($tempPath);

                    return ['ok' => false, 'message' => $message];
                }

                // Build table assets XML
                $xmlAssets = $this->buildXmlAssets($tableName, $tablesXml);

                if ($xmlAssets === false)
                {
                    $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_SAVE_ASSETS_WRITE_FILE_ERROR', $finalPath);
                    $this->logError($message);

                    if ($session !== null)
                    {
                        $session->set('plg_bwpm_console_backup.errorMsg', $message);
                    }

                    if ($update && !$isCli)
                    {
                        echo '<p class="text-danger">' . $message . '</p>';
                    }

                    fclose($handle);
                    File::delete($tempPath);

                    return ['ok' => false, 'message' => $message];
                }
            }

            // Reformat XML string with new lines and indents for each entry
            $this->xml->preserveWhiteSpace = false;
            $this->xml->formatOutput = true;

            $file_data = $this->xml->saveXML();
//            $file_data .= "\n<!-- PHP Warning: fault injection test -->\n";

            if (fwrite($handle, $file_data) === false)
            {
                $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_SAVE_TABLES_ERROR_WRITE_FILE_NAME', $finalPath);
                $this->logError($message);

                if ($session !== null)
                {
                    $session->set('plg_bwpm_console_backup.errorMsg', $message);
                }

                if ($update && !$isCli)
                {
                    echo '<p class="text-danger">' . $message . '</p>';
                }

                fclose($handle);
                File::delete($tempPath);

                return ['ok' => false, 'message' => $message];
            }

            fclose($handle);
            $handle = null;

            // =========================================================================
            // VALIDATION LAYERS - All three layers before final delivery
            // Backup validator service is a MANDATORY dependency, not optional.
            // If injection failed, this is a configuration error and must abort.
            // =========================================================================

            // Layer C: Error markers (cheapest check first)
            // Layer A: XML structure validation (parse + validate)
            // Layer B: Plausibility validation

            try
            {
                // Backup validator service MUST be available - it's a mandatory dependency
                // No fallback, no silent degradation. This prevents the Logger disaster pattern.
                if ($this->backupValidatorService === null)
                {
                    throw new \RuntimeException(
                        'Backup validator service not injected. This is a configuration error.'
                    );
                }

                $this->backupValidatorService->validateBackup($file_data, $tempPath);

                // Log successful validation - technical details in message
                $this->logInfo('Backup validation passed all three layers. File: ' . $tempPath);
            }
            catch (BwException $validationException)
            {
                // Validation failed - cleanup temporary file
                $errorCode = $validationException->getCode();
                $errorMessage = $validationException->getMessage();

                // Log with technical details - all in message
                $logMessage = sprintf(
                    'Backup validation failed: %d: %s. Source: %s. File: %s',
                    $errorCode,
                    $errorMessage,
                    $isCli ? 'cli_backup_take' : 'saveTables',
                    $tempPath
                );
                $this->logError($logMessage);

                // Set session error message and CODE for CLI
                // Transport the actual error code, not just the message
                if ($session !== null)
                {
                    $session->set('plg_bwpm_console_backup.errorMsg', $errorMessage);
                    $session->set('plg_bwpm_console_backup.errorCode', $errorCode);
                }

                // For GUI update mode, show error
                if ($update && !$isCli)
                {
                    $languageKey = BwPostmanErrorCodes::getLanguageKey($errorCode);
                    $displayMessage = Text::_($languageKey);
                    echo '<p class="text-danger">' . Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_BACKUP_VALIDATION_FAILED', $displayMessage) . '</p>';
                }

                // Cleanup temporary file
                File::delete($tempPath);

                return ['ok' => false, 'message' => $errorMessage, 'errorCode' => $errorCode];
            }

            // =========================================================================
            // VALIDATION PASSED - Move to final location
            // =========================================================================

            // Move from temporary to final path
            if (!File::move($tempPath, $finalPath))
            {
                $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_SAVE_TABLES_ERROR_MOVE_FILE', $finalPath);
                $this->logError($message);

                if ($session !== null)
                {
                    $session->set('plg_bwpm_console_backup.errorMsg', $message);
                }

                if ($update && !$isCli)
                {
                    echo '<p class="text-danger">' . $message . '</p>';
                }

                File::delete($tempPath);

                return ['ok' => false, 'message' => $message];
            }

            // Apply compression if requested
            if ($compressed)
            {
                $finalPath = BwPostmanMaintenanceHelper::compressBackupFile($finalPath);
            }

            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_SAVE_TABLES_WRITE_FILE_SUCCESS', $finalPath);
            $this->logInfo($message);

            if ($session !== null)
            {
                $session->set('plg_bwpm_console_backup.errorMsg', $message);
            }

            if ($update && !$isCli)
            {
                echo '<p class="text-success">' . $message . '</p>';
            }

            return ['ok' => true, 'message' => $message, 'path' => $finalPath];
        }
        catch (Exception $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            if ($handle !== null)
            {
                fclose($handle);
            }

            File::delete($tempPath);

            $message = 'Backup creation failed';

            if ($session !== null)
            {
                $session->set('plg_bwpm_console_backup.errorMsg', $message);
            }

            return ['ok' => false, 'message' => $message];
        }
    }

    /**
     * Method to get a list of names of all installed tables of BwPostman form database in the form
     * <prefix>tablename. Tables of BwPostman have to contain bwpostman in their name.
     *
     * Also sets a list as property of all BwPostman tables with different variations of names
     *
     * @param bool $restore are we at restore mode?
     *
     * @return   array|bool
     *
     * @throws Exception
     *
     * @since    1.0.1
     */
    public function getTableNamesFromDB(bool $restore = false): bool|array
    {
        $result = $this->getTableNamesFromDBNeutral($restore, new BwRestoreState());

        return $result['ok'] ? $result['tables'] : false;
    }

    /**
     * Neutral variant of getTableNamesFromDB(): no echo, no UserState, no session.
     * Also sets the list as property of all BwPostman tables with different variations of names.
     *
     * @param   bool            $restore  are we at restore mode?
     * @param   BwRestoreState  $state    restore context (unused here, kept for a uniform signature)
     *
     * @return  array{ok: bool, message: string, tables: array}
     *
     * @since  4.4.0
     */
    public function getTableNamesFromDBNeutral(bool $restore, BwRestoreState $state): array
    {
        // Get database name
        $dbname = self::getDBName();
        $likeExp = $this->db->getPrefix() . 'bwpostman%';

        //build query to get all names of installed BwPostman tables
        $query = "SHOW TABLES WHERE `Tables_in_$dbname` LIKE '$likeExp'";

        try
        {
            $this->db->setQuery($query);

            $tableNames = $this->db->loadColumn();
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return ['ok' => false, 'message' => $exception->getMessage(), 'tables' => []];
        }

        $tableArray      = [];
        $tmpTables       = [];
        $installedTables = [];

        foreach ($tableNames as $tableName)
        {
            // Only process real tables, not from restore point (tables with suffix _tmp)
            if (!str_contains($tableName, '_tmp'))
            {
                $table = [];

                $table['tableNameDb']      = $tableName;
                $table['tableNameGeneric'] = self::getGenericTableName($tableName);
                $table['tableNameRaw']     = $this->getRawTableName($table['tableNameGeneric']);
                $table['tableNameUC']      = ucfirst(substr($table['tableNameRaw'], 0, -1));

                $tableArray[]      = $table;
                $installedTables[] = $tableName;
            }
            // Get the tables from restore point, that is tables with suffix _tmp, and remove _tmp suffix
            else
            {
                $tmpTables[] = substr($tableName, 0, -4);
            }
        }

        $differences = array_diff($tmpTables, $installedTables);

        if ($restore && count($differences))
        {
            foreach ($differences as $difference)
            {
                $table = [];

                $table['tableNameDb']      = $difference;
                $table['tableNameGeneric'] = self::getGenericTableName($difference);
                $table['tableNameRaw']     = $this->getRawTableName($table['tableNameGeneric']);
                $table['tableNameUC']      = ucfirst(substr($table['tableNameRaw'], 0, -1));

                $tableArray[] = $table;
            }
        }

        $this->tableNames = $tableArray;

        return ['ok' => true, 'message' => '', 'tables' => $tableArray];
    }

    /**
     * Builds the XML data header for the tables to export. Based on Joomla JDatabaseExporter
     *
     * @return    bool    true on success, false on failure
     *
     * @throws Exception
     *
     * @since    1.0.1
     */
    private function buildXmlHeader(): bool
    {
        // Get version of BwPostman
        $version = $this->getBwPostmanVersion();

        if ($version === '')
        {
            return false;
        }

        // Get database name
        $dbname = self::getDBName();

        // build generals
        $this->xml = new DOMDocument('1.0', 'UTF-8');

        $dumpXml            = $this->xml->createElement('mysqldump');
        $dumpXmlAttr        = $this->xml->createAttribute('xmlns:xsi');
        $dumpXmlAttr->value = 'https://www.w3.org/TR/xmlschema-1';

        $dumpXml->appendChild($dumpXmlAttr);
        $this->xml->appendChild($dumpXml);

        $databaseXml            = $this->xml->createElement('database');
        $databaseXmlAttr        = $this->xml->createAttribute('name');
        $databaseXmlAttr->value = $dbname;

        $databaseXml->appendChild($databaseXmlAttr);
        $dumpXml->appendChild($databaseXml);


        $generalsXml = $this->xml->createElement('Generals');
        $databaseXml->appendChild($generalsXml);

        $bwpmVersionXml = $this->xml->createElement('BwPostmanVersion', $version);
        $generalsXml->appendChild($bwpmVersionXml);

        $saveDateXml = $this->xml->createElement('SaveDate', Factory::getDate()->format('Y-m-d_H:i'));
        $generalsXml->appendChild($saveDateXml);

        $assetsToSave = $this->getAllBwPostmanAssetsToSave();

        if ($assetsToSave === false)
        {
            return false;
        }

        // Get assets of sections
        foreach ($this->tableNames as $table)
        {
            $hasAsset = $this->checkForAsset($table['tableNameGeneric']);

            if ($hasAsset === -1)
            {
                return false;
            }

            if ($hasAsset)
            {
                $assetData = $this->getTableAssetData($table['tableNameRaw'], '');

                if ($assetData === false)
                {
                    return false;
                }

                $assetsToSave[] = $assetData[0];
            }
        }

        // write component asset
        $assetXml = $this->xml->createElement('component_assets');
        $generalsXml->appendChild($assetXml);

        foreach ($assetsToSave as $assetToSave)
        {
            $datasetXml = $this->xml->createElement('dataset');
            $assetXml->appendChild($datasetXml);

            if (is_array($assetToSave))
            {
                foreach ($assetToSave as $key => $value)
                {
                    $insert_string = str_replace('&', '&amp;', html_entity_decode($value, 0, 'UTF-8'));

                    $dataXml = $this->xml->createElement($key, $insert_string);
                    $datasetXml->appendChild($dataXml);
                }
            }
        }

        // process user groups
        $groups = $this->getUsergroupsUsedInAssets();

        if ($groups === false)
        {
            return false;
        }

        $userGroupsXml = $this->xml->createElement('component_usergroups');
        $generalsXml->appendChild($userGroupsXml);

        if (is_array($groups))
        {
            for ($i = 0; $i < count($groups); $i++)
            {
                if (is_array($groups[$i]))
                {
                    $userGroupXml = $this->xml->createElement('usergroup');
                    $userGroupsXml->appendChild($userGroupXml);

                    foreach ($groups[$i] as $key => $value)
                    {
                        $insert_string = str_replace('&', '&amp;', html_entity_decode($value, 0, 'UTF-8'));

                        $dataXml = $this->xml->createElement($key, $insert_string);
                        $userGroupXml->appendChild($dataXml);
                    }
                }
            }
        }

        $this->databaseXml = $databaseXml;

        return true;
    }

    /**
     * Get all usergroups used by assets of BwPostman
     *
     * @return    array|bool            id and name of user groups
     *
     * @since    1.3.0
     */
    private function getUsergroupsUsedInAssets(): bool|array
    {
        $query     = $this->db->getQuery(true);
        $allgroups = [];

        // Get all asset rules of BwPostman
        $query->select('rules');
        $query->from($this->db->quoteName('#__assets'));
        $query->where($this->db->quoteName('name') . ' LIKE ' . $this->db->quote('%com_bwpostman%'));

        try
        {
            $this->db->setQuery($query);

            $rules = $this->db->loadAssocList();
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }

        foreach ($rules as $data)
        {
            $item = json_decode($data['rules']);
            // @ToDo: Do this safeguard against misspelled rules also at restore!!!!!
            // @ToDo: Ensure, that php errors and warnings don't appear in XML file
            if (!empty($item))
            {
                foreach ($item as $rule)
                {
                    foreach ($rule as $key => $value)
                    {
                        $allgroups[] = $key;
                    }
                }
            }
        }

        $groups = array_unique($allgroups);
        sort($groups);

        // Get the tree paths from the group(node) to the root
        $res_tree = [];

        foreach ($groups as $group)
        {
            $query = $this->db->getQuery(true);
            $query->select('p.id');
            $query->from($this->db->quoteName('#__usergroups') . ' AS n, ' . $this->db->quoteName('#__usergroups') . ' AS p');
            $query->where('n.lft BETWEEN p.lft AND p.rgt');
            $query->where('n.id = ' . (int) $group);
            $query->order('p.lft');

            try
            {
                $this->db->setQuery($query);

                $tree = $this->db->loadAssocList();
            }
            catch (RuntimeException $exception)
            {
                BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

                return false;
            }

            if (is_array($tree))
            {
                foreach ($tree as $value)
                {
                    $res_tree[] = $value['id'];
                }
            }
        }

        $allgroups     = array_merge($groups, $res_tree);
        $groups_unique = [];

        foreach ($allgroups as $row)
        {
            $groups_unique[$row] = $row;
        }

        asort($groups_unique);

        // Get all used user groups and their parents sorted by level
        $res_groups = [];

        foreach ($groups_unique as $group)
        {
            $query     = $this->db->getQuery(true);
            $sub_query = $this->db->getQuery(true);

            $sub_query->select('COUNT(*)-1');
            $sub_query->from($this->db->quoteName('#__usergroups') . ' AS n');
            $sub_query->from($this->db->quoteName('#__usergroups') . ' AS p');
            $sub_query->where('n.lft BETWEEN p.lft AND p.rgt');
            $sub_query->where('n.id = ' . (int) $group);
            $sub_query->group('n.lft');
            $sub_query->order('n.lft');

            $query->select('(' . $sub_query . ') AS level, p.id, p.title, p.parent_id');
            $query->from($this->db->quoteName('#__usergroups') . 'AS p');
            $query->where($this->db->quoteName('id') . ' = ' . (int) $group);

            try
            {
                $this->db->setQuery($query);

                $res_groups[] = $this->db->loadAssoc();
            }
            catch (RuntimeException $exception)
            {
                BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

                return false;
            }
        }

        asort($res_groups);

        return $res_groups;
    }

    /**
     * Method to get the needed tables and its properties from SQL install file(s)
     *
     * @return    array|false   array of tables with its properties, false on failure
     *
     * @since    1.0.1
     */
    public function getNeededTables(): false|array
    {
        $result = $this->getNeededTablesNeutral(new BwRestoreState());

        return $result['ok'] ? $result['tables'] : false;
    }

    /**
     * Neutral variant of getNeededTables(): no UserState, no session. Residual echo
     * from the body is kept for the GUI wrapper and buffered away by the core.
     *
     * @param   BwRestoreState  $state  restore context (unused here, kept for a uniform signature)
     *
     * @return  array{ok: bool, message: string, tables: array}
     *
     * @since  4.4.0
     */
    public function getNeededTablesNeutral(BwRestoreState $state): array
    {
        // Import filesystem libraries. Perhaps not necessary, but does not hurt
        // get path to SQL install file of component
        $paths   = [];
        $paths[] = BWPM_ADMINISTRATOR . '/sql/';

        // get paths to SQL installation files of plugins at plugin group BwPostman
        // @ToDo: In future perhaps there could be SQL installation files for plugins to BwPostman at other plugin groups
        if (Folder::exists(JPATH_ROOT . '/plugins/bwpostman/'))
        {
            $path2     = JPATH_ROOT . '/plugins/bwpostman/';
            $p_folders = Folder::folders($path2);

            foreach ($p_folders as $folder)
            {
                if (Folder::exists($path2 . $folder . '/sql/'))
                {
                    $paths[] = $path2 . $folder . '/sql/';
                }
            }
        }

        $db     = $this->db;
        $tables = [];

        foreach ($paths as $path)
        {
            // get SQL install file
            $filename = $path . 'install.sql';
            $fh       = fopen($filename, 'r');

            if ($fh === false)
            { // File cannot be opened
                $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_OPEN_INSTALL_FILE_ERROR', $filename);
                $this->logError($message);

                echo '<p class="text-danger">' . $message . '</p>';

                return ['ok' => false, 'message' => $message, 'tables' => []];
            }
            else
            {
                // empty arrays
                $file_content = [];
                $txt_array    = [];

                // get file content
                while (!feof($fh))
                {
                    $file_content[] = fgets($fh);
                }

                fclose($fh);

                // eliminate unneeded rows (comments, empty lines, DROP TABLE)
                foreach ($file_content as $row)
                {
                    if ((!str_contains($row, '--')) && (stripos($row, 'DROP') === false) && (trim($row) != ''))
                    {
                        $txt_array[] = $row;
                    }
                }

                $queries = [];
                $string  = '';
                $i       = 0;

                // Separate queries
                foreach ($txt_array as $value)
                {
                    $pos = strpos($value, 'CREATE');

                    // Line contains keyword CREATE, that means a new query begins
                    if ($pos !== false)
                    {
                        if ($i !== 0)
                        { // fill array only with complete query
                            // Add to array of queries
                            $queries[] = $string;
                        }

                        // Create a new query string
                        $string = $value . ' ';
                    }
                    else
                    {
                        // Add remaining part of query to string
                        $string .= $value . ' ';
                    }

                    $i++;
                }

                // Add to array of queries
                $queries[] = $string;

                if (count($queries))
                {
                    foreach ($queries as $query)
                    {
                        $table = new stdClass();
                        // Convert multiline query to oneliner
                        $query = implode(array_map('trim', preg_split('/(\n|\r\r)/i', $query)));
                        // Match a sequence, made up of one or more space characters, and replace them with a single space
                        $query = preg_replace('/\s+/', ' ', trim($query));

                        $table->install_query = $db->escape($query);

                        // get table name
                        $start = strpos($query, '#');

                        if ($start !== false)
                        {
                            $stop        = strpos($query, '`', $start);
                            $length      = $stop - $start;
                            $table->name = substr($query, $start, $length);
                        }

                        // get engine
                        $start = stripos($query, 'ENGINE');

                        if ($start !== false)
                        {
                            $stop          = strpos($query, ' ', $start);
                            $length        = $stop - $start;
                            $table->engine = substr($query, $start + 7, $length - 7);
                        }

                        // get default character set
                        $this->getCharset($query, $table);

                        // get default collation
                        $this->getCollation($query, $table);

                        // get primary key
                        $start = strripos($query, '(`') + 2;

                        if ($start)
                        {
                            $stop               = strripos($query, '`)');
                            $length             = $stop - $start;
                            $table->primary_key = str_replace('`', '', substr($query, $start, $length));
                        }

                        // eliminate primary key
                        $start = stripos($query, ',PRIMARY');

                        if ($start !== false)
                        {
                            $stop    = strpos($query, '`)') + 2;
                            $length  = $stop - $start;
                            $search  = substr($query, $start, $length);
                            $sub_txt = str_replace($search, '', $query);
                            $query   = trim($sub_txt);
                        }

                        // get columns definitions
                        $start = strpos($query, '(');

                        if ($start !== false)
                        {
                            $stop          = strripos($query, ')');
                            $length        = $stop - $start;
                            $column_string = substr($query, $start + 1, $length - 1);
                            $columns       = explode(',', $column_string);

                            foreach ($columns as $column)
                            {
                                $columnArray = array_map('strtolower', explode(' ', $column));
                                $col_arr = new stdClass();

                                // get column name
                                $col_arr->Field = str_replace('`', '', $columnArray[0]);

                                // get column type
                                $col_arr->Type = $columnArray[1];

                                // get unsigned
                                $index = in_array('unsigned', $columnArray);

                                if ($index !== false)
                                {
                                    $col_arr->Type .= ' unsigned';
                                }

                                // get column collation
                                $index = array_search('collate', $columnArray);

                                if ($index !== false)
                                {
                                    $col_arr->Collation = $columnArray[($index + 1)];
                                }

                                // get default
                                $index = array_search('default', $columnArray);

                                if ($index !== false)
                                {
                                    $defValue = $columnArray[($index + 1)];
                                    $col_arr->Default = $defValue;

                                    // Make string null to null value
                                    if ($defValue === 'null')
                                    {
                                        $col_arr->Default = null;
                                    }

                                    // Unset element to ensure, get NOT NULL/NULL don't find this one
                                    unset($columnArray[$index]);
                                    unset($columnArray[($index + 1)]);
                                }

                                // get NOT NULL
                                $index = array_search('not', $columnArray);

                                if ($index !== false)
                                {
                                    $col_arr->Null = 'NO';

                                    // Unset element to ensure, get NULL don't find this one
                                    unset($columnArray[$index]);
                                    unset($columnArray[($index + 1)]);
                                }

                                // get NULL
                                $index = array_search('null', $columnArray);

                                if ($index !== false)
                                {
                                    $col_arr->Null = 'YES';
                                    unset($columnArray[$index]);
                                }

                                // get autoincrement
//                                $index = array_search('auto_increment', $columnArray);
                                $start = stripos($column, 'auto_increment');

                                if ($start !== false)
                                {
                                    $col_arr->Extra = 'auto_increment';
                                    $table->auto    = $col_arr->Extra;
                                }

                                $table->columns[] = $col_arr;
                            } // end foreach columns
                            $tables[] = $table;
                        } // end get columns definitions
                    } // end foreach queries
                } // end if queries exists
            } // end get file content
        } // end foreach file names

        return ['ok' => true, 'message' => '', 'tables' => $tables];
    }

    /**
     * Get the generic name of the table, converting the database prefix to the wildcard string. Based on Joomla JDatabaseExporter
     *
     * @param string $table The name of the table.
     *
     * @return   string             The name of the table with the database prefix replaced with #__.
     *
     * @since    1.0.1
     */

    public static function getGenericTableName(string $table): string
    {
        // get db prefix
        $prefix = Factory::getContainer()->get(DatabaseInterface::class)->getPrefix();

        // Replace the magic prefix if found.
        return preg_replace("|^$prefix|", '#__', $table);
    }

    /**
     * Method to compare needed tables names with installed ones, check engine, default charset and primary key
     *
     * @param array  $neededTables      object list of table objects from sql install files, that must be installed
     * @param array  $genericTableNames names of tables, that are installed
     * @param string $mode              mode to check, "check( and repair)" or "restore"
     *
     * @return    bool        true if all is ok
     *
     * @since    1.0.1
     */
    public function checkTableNames(array $neededTables, array $genericTableNames, string $mode = 'check'): bool
    {
        $result = $this->checkTableNamesNeutral($neededTables, $genericTableNames, $mode, new BwRestoreState());

        return $result['ok'];
    }

    /**
     * Neutral variant of checkTableNames(): no UserState, no session. Residual echo
     * from the body and the private helpers is kept for the GUI wrapper and
     * buffered away by the core.
     *
     * @param array          $neededTables       object list of table objects from sql install files
     * @param array          $genericTableNames  names of tables, that are installed
     * @param string         $mode               mode to check, "check( and repair)" or "restore"
     * @param BwRestoreState $state              restore context (unused here, kept for a uniform signature)
     *
     * @return  array{ok: bool, message: string}
     *
     * @since  4.4.0
     */
    public function checkTableNamesNeutral(array $neededTables, array $genericTableNames, string $mode, BwRestoreState $state): array
    {
        $neededTableNames = [];

        // extract table names from table object list,
        foreach ($neededTables as $table)
        {
            $neededTableNames[] = $table->name;
        }

        // Ensure needed tables are installed
        $this->handleNeededTables($neededTableNames, $genericTableNames, $neededTables);

        // Process obsolete tables only if in check mode
        if ($mode === 'check')
        {
            if (!$this->handleObsoleteTables($genericTableNames, $neededTableNames))
            {
                return ['ok' => false, 'message' => 'handleObsoleteTables failed'];
            }
        }

        if (!$this->handleTableProperties($neededTables))
        {
            return ['ok' => false, 'message' => 'handleTableProperties failed'];
        }

        $message = Text::_('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_KEYS_OK');
        echo '<p class="text-success">' . $message . '</p>';

        return ['ok' => true, 'message' => $message];
    }

    /**
     * Check if all needed tables are installed and install them, if not present
     *
     * @param array $neededTableNames
     * @param array $genericTableNames
     * @param array $neededTables
     *
     * @return bool
     *
     * @since 2.4.0
     */
    private function handleNeededTables(array $neededTableNames, array $genericTableNames, array $neededTables): bool
    {
        $diff_1 = array_diff($neededTableNames, $genericTableNames);

        if (!empty($diff_1))
        {
            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_NEEDED', implode(',', $diff_1));
            $this->logInfo($message);

            echo '<p class="text-warning">' . $message . '</p>';

            // set all install queries
            $queries = [];

            foreach ($neededTables as $table)
            {
                $queries[$table->name] = $table->install_query;
            }

            // install missing tables (complete queries exists in table object list from install file)
            foreach ($diff_1 as $missingTable)
            {
                $query = $queries[$missingTable];

                try
                {
                    $this->db->setQuery($query);

                    $createDB = $this->db->execute();

                    if (!$createDB)
                    {
                        $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_NEEDED_CREATE_ERROR',    $missingTable);
                        $this->logError($message);

                        echo '<p class="text-danger">' . $message . '</p>';
                    }
                    else
                    {
                        $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_NEEDED_CREATE_SUCCESS', $missingTable);
                        echo '<p class="text-success">' . $message . '</p>';
                    }
                }
                catch (RuntimeException $exception)
                {
                    BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

                    return false;
                }
            }
        }
        else
        {
            $message = Text::_('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_ALL_TABLES_INSTALLED');
            echo '<p class="text-success">' . $message . '</p>';
        }

        return true;
    }

    /**
     * Check for obsolete tables and delete them, if necessary
     *
     * @param array $genericTableNames
     * @param array $neededTableNames
     *
     * @return bool
     *
     * @since 2.4.0
     */
    private function handleObsoleteTables(array $genericTableNames, array $neededTableNames): bool
    {
        $diff_2 = array_diff($genericTableNames, $neededTableNames);

        if (!empty($diff_2))
        {
            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_OBSOLETE', implode(',', $diff_2));
            echo '<p class="text-warning">' . $message . '</p>';

            // delete obsolete tables
            foreach ($diff_2 as $obsoleteTable)
            {
                $query = 'DROP TABLE IF EXISTS ' . $obsoleteTable;

                try
                {
                    $this->db->setQuery($query);

                    $deleteDB = $this->db->execute();

                    if (!$deleteDB)
                    {
                        $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_OBSOLETE_DELETE_ERROR', $obsoleteTable);
                        echo '<p class="text-danger">' . $message . '</p>';
                    }
                    else
                    {
                        $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_OBSOLETE_DELETE_SUCCESS', $obsoleteTable);
                        echo '<p class="text-success">' . $message . '</p>';
                    }
                }
                catch (RuntimeException $exception)
                {
                    BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

                    return false;
                }
            }
        }
        else
        {
            $message = Text::_('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_NO_OBSOLETE_TABLES');
            echo '<p class="text-success">' . $message . '</p>';
        }

        return true;
    }

    /**
     * Check for correct tables properties and adjust them, if necessary
     *
     * @param array $neededTables
     *
     * @return bool
     *
     * @since 2.4.0
     */
    private function handleTableProperties(array $neededTables): bool
    {
        if(!$this->checkEngineAndCharset($neededTables))
        {
            return false;
        }

        $message = Text::_('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_ENGINE_OK');
        $this->logInfo($message);

        echo '<p class="text-success">' . $message . '</p>';

        if (!$this->checkPrimaryAndIncrement($neededTables))
        {
            return false;
        }

        return true;
    }

    /**
     * Check for correct database engine, character set and collation
     *
     * @param array $neededTables
     *
     * @return bool
     *
     * @since 2.4.0
     */
    private function checkEngineAndCharset(array $neededTables): bool
    {
        foreach ($neededTables as $table)
        {
            // Get properties of installed table
            try
            {
                $createTableQuery = $this->db->getTableCreate($table->name)[$table->name];
            }
            catch (RuntimeException $exception)
            {
                BwPostmanHelper::logException($exception, 'MaintenanceModel BE', BwLogger::BW_ERROR, Text::_('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_ENGINE_OK'));

                return false;
            }

            $engine    = '';

            // Extract engine of installed table
            $start = strpos($createTableQuery, 'ENGINE=');

            if ($start !== false)
            {
                $stop   = strpos($createTableQuery, ' ', $start);
                $length = $stop - $start - 7;
                $engine = substr($createTableQuery, $start + 7, $length);
            }

            $installedTable = new stdClass();

            // Extract default charset of installed table
            $this->getCharset($createTableQuery, $installedTable);

            // Extract collation of installed table
            $this->getCollation($createTableQuery, $installedTable);

            try
            {
                // @ToDo: Use Joomla methods from libraries/joomla/database/driver.php
                // @ToDo: Check if values used for altering are the correct ones (not interchanged)
                // Compare installed values with needed values and alter table if necessary
                if (strcasecmp($engine, $table->engine) != 0)
                {
                    if ($engine != '')
                    {
                        // Correct table engine
                        $engine_text = ' ENGINE = ' . $this->db->quote($table->engine);
                        $query       = 'ALTER TABLE ' . $this->db->quoteName($table->name) . $engine_text;

                        $this->db->setQuery($query);

                        $modifyTableEngine = $this->db->execute();

                        if (!$modifyTableEngine)
                        {
                            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_MODIFY_TABLE_ENGINE_ERROR',
                                $table->name);
                            echo '<p class="text-danger">' . $message . '</p>';

                            return false;
                        }
                        else
                        {
                            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_MODIFY_TABLE_ENGINE_SUCCESS',
                                $table->name);
                            echo '<p class="text-success">' . $message . '</p>';
                        }
                    }
                }

                if ((strcasecmp($installedTable->charset, $table->charset) !== 0)
                    || (strcasecmp($installedTable->collation, $table->collation) !== 0))
                {
                    $c_set_text     = '';
                    $collation_text = '';

                    if ($installedTable->charset != '')
                    {
                        $c_set_text = ' CONVERT TO CHARACTER SET ' . $this->db->quote($table->charset);
                    }

                    if (!property_exists($installedTable, 'collation') || $installedTable->collation != '')
                    {
                        $collation_text = ' COLLATE ' . $this->db->quote($table->collation);
                    }

                    $query = 'ALTER TABLE ' . $this->db->quoteName($table->name) . $c_set_text . $collation_text;

                    $this->db->setQuery($query);

                    $modifyTable = $this->db->execute();

                    if (!$modifyTable)
                    {
                        $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_MODIFY_TABLE_CHARSET_ERROR',
                            $table->name);
                        echo '<p class="text-danger">' . $message . '</p>';

                        return false;
                    }
                    else
                    {
                        $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_MODIFY_TABLE_CHARSET_SUCCESS',
                            $table->name);
                        echo '<p class="text-success">' . $message . '</p>';
                    }
                }
            }
            catch (RuntimeException $exception)
            {
                BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

                return false;
            }
        }

        return true;
    }

    /**
     * Check for correct primary key and auto increment
     *
     * @param array $neededTables
     *
     * @return bool
     *
     * @since 2.4.0
     */
    private function checkPrimaryAndIncrement(array $neededTables): bool
    {
        foreach ($neededTables as $table)
        {
            $installed_key = $this->getInstalledPrimaryKey($table);

            if ($installed_key === false)
            {
                return false;
            }

            // compare primary key of installed table with needed one
            if (strcasecmp($table->primary_key, $installed_key) != 0)
            {
                $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_KEYS_WRONG', $table->name);
                $this->logWarning($message);

                echo '<p class="text-warning">' . $message . '</p>';

                if ($installed_key != '')
                {
                    if(!$this->dropWrongPrimaryKey($table, $installed_key))
                    {
                        return false;
                    }
                }

                if(!$this->writeCorrectPrimaryKey($table))
                {
                    return false;
                }
            }

            // get col name of autoincrement of installed table
            if (property_exists($table, 'auto'))
            {
                $increment_key = $this->getAutoIncrement($table);

                if($increment_key === false)
                {
                    return false;
                }

                if (strcasecmp($table->primary_key, $increment_key) != 0)
                {
                    if(!$this->setCorrectAutoIncrement($table))
                    {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    /**
     * Get primary key of installed table
     *
     * @param object $table
     *
     * @return string|bool
     *
     * @since 2.4.0
     */
    private function getInstalledPrimaryKey(object $table): bool|string
    {
        try
        {
            $installed_key_tmp = $this->db->getTableKeys($table->name);
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE', BwLogger::BW_ERROR, Text::_('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_ENGINE_OK'));

            return true;
        }

        $installed_key = '';

        if (count($installed_key_tmp) > 1)
        {
            for ($i = 0; $i < count($installed_key_tmp); $i++)
            {
                $installed_key .= $installed_key_tmp[$i]->Column_name . ',';
            }

            $length        = strlen($installed_key) - 1;
            $tmp_string    = substr($installed_key, 0, $length);
            $installed_key = $tmp_string;
        }
        elseif (count($installed_key_tmp) == 1)
        {
            $installed_key .= $installed_key_tmp[0]->Column_name;
        }

        return $installed_key;
    }

    /**
     * Drop wrong primary key of installed table
     *
     * @param object $table
     * @param string $installed_key
     *
     * @return bool
     *
     * @since 2.4.0
     */
    private function dropWrongPrimaryKey(object $table, string $installed_key): bool
    {
        $type = '';
        foreach ($table->columns as $column)
        {
            if ($column->Column == $installed_key)
            {
                $type = $column->Type;
            }
        }

        $query = 'ALTER TABLE ' . $this->db->quoteName($table->name);
        $query .= ' MODIFY ' . $this->db->quoteName($installed_key) . ' ';
        $query .= $type . ', DROP PRIMARY KEY';

        try
        {
            $this->db->setQuery($query);
            $this->db->execute();
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }

        return true;
    }

    /**
     * Write correct primary key to installed table
     *
     * @param object $table
     *
     * @return bool
     *
     * @since 2.4.0
     */
    private function writeCorrectPrimaryKey(object $table): bool
    {
        $query = 'ALTER TABLE ' . $this->db->quoteName($table->name) . ' ADD PRIMARY KEY (' . $this->db->quoteName($table->primary_key) . ')';

        try
        {
            $this->db->setQuery($query);

            $modifyKey = $this->db->execute();

            if (!$modifyKey)
            {
                $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_KEYS_INSTALL_ERROR', $table->name);
                // error path (GUI echoes this as text-danger): log with BW_ERROR, not BW_INFO
                $this->logError($message);

                echo '<p class="text-danger">' . $message . '</p>';

                return false;
            }
            else
            {
                $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_KEYS_INSTALL_SUCCESS', $table->name);
                $this->logInfo($message);

                echo '<p class="text-success">' . $message . '</p>';
            }
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }

        return true;
    }

    /**
     * Get auto increment from installed table
     *
     * @param object $table
     *
     * @return string|bool
     *
     * @since 2.4.0
     */
    private function getAutoIncrement(object $table): bool|string
    {
        $query = 'SHOW columns FROM ' . $this->db->quoteName($table->name) . ' WHERE extra = "auto_increment"';

        try
        {
            $this->db->setQuery($query);

            $increment_key = $this->db->loadResult();
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }

        return (string)$increment_key;
    }

    /**
     * Set correct auto increment to installed table
     *
     * @param object $table
     *
     * @return bool
     *
     * @since 2.4.0
     */
    private function setCorrectAutoIncrement(object $table): bool
    {
        $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_INCREMENT_WRONG', $table->name);
        $this->logInfo($message);

        echo '<p class="text-warning">' . $message . '</p>';

        $query = 'ALTER TABLE ' . $this->db->quoteName($table->name);
        $query .= ' MODIFY ' . $this->db->quoteName($table->primary_key);
        $query .= ' INT AUTO_INCREMENT';

        try
        {
            $this->db->setQuery($query);

            $incrementKey = $this->db->execute();

            if (!$incrementKey)
            {
                $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_INCREMENT_INSTALL_ERROR', $table->name);
                $this->logError($message);

                echo '<p class="text-danger">' . $message . '</p>';

                return false;
            }
            else
            {
                $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_INCREMENT_INSTALL_SUCCESS', $table->name);
                $this->logInfo($message);

                echo '<p class="text-success">' . $message . '</p>';
            }
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }

        return true;
    }

    /**
     * Method to check needed table columns
     *
     * @param object $checkTable object of table from installation file, that must be installed
     *
     * @return    int|string
     *
     * @since    1.0.1
     */
    public function checkTableColumns(object $checkTable): int|string
    {
        if (!is_object($checkTable))
        {
            return 0;
        }

        $result = $this->checkTableColumnsNeutral($checkTable, new BwRestoreState());

        return $result['ok'] ? 'Column check finished' : $result['message'];
    }

    /**
     * Neutral variant of checkTableColumns(): no UserState, no session. Residual echo
     * from the body and the private helpers is kept for the GUI wrapper and
     * buffered away by the core.
     *
     * @param   object          $checkTable  object of table from installation file, that must be installed
     * @param   BwRestoreState  $state       restore context (unused here, kept for a uniform signature)
     *
     * @return  array{ok: bool, message: int|string}
     *
     * @since  4.4.0
     */
    public function checkTableColumnsNeutral(object $checkTable, BwRestoreState $state): array
    {
        if (!is_object($checkTable))
        {
            return ['ok' => false, 'message' => 0];
        }

        $neededColumns    = [];

        foreach ($checkTable->columns as $col)
        {
            if (is_object($col))
            {
                $neededColumns[] = ArrayHelper::fromObject($col);
            }
            else
            {
                $neededColumns[] = $col;
            }
        }

        $search_cols_2 = [];

        foreach ($neededColumns as $col)
        {
            $search_cols_2[] = $col['Field'];
        }

        $installedColumns = [];

        try
        {
            $columnsObject = $this->db->getTableColumns($checkTable->name, false);
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return ['ok' => false, 'message' => 'Get table columns error'];
        }

        foreach ($columnsObject as $col)
        {
            $installedColumns[] = ArrayHelper::fromObject($col);
        }

        // prepare check for col names
        $search_cols_1 = [];

        foreach ($installedColumns as $col)
        {
            $search_cols_1[] = $col['Field'];
        }

        // Normalize the default values on both sides before comparing: the needed side comes
        // from the install SQL text (quoted literals), the installed side from the server
        // (raw values via getTableColumns). A drifted default and an empty default must
        // normalize to different values, otherwise the comparison is blind.
        foreach ($neededColumns as $i => $col)
        {
            if (array_key_exists('Default', $col))
            {
                $neededColumns[$i]['Default'] = $this->normalizeColumnDefault($col['Default'], true);
            }
        }

        foreach ($installedColumns as $i => $col)
        {
            if (array_key_exists('Default', $col))
            {
                $installedColumns[$i]['Default'] = $this->normalizeColumnDefault($col['Default']);
            }
        }

        // check for col names
        for ($i = 0; $i < count($neededColumns); $i++)
        {
            // check for needed columns and add them if needed
            if($this->handleNeededColumns($neededColumns, $i, $search_cols_1, $checkTable) === false)
            {
                return ['ok' => false, 'message' => 'Needed Columns Error'];
            }

            // check for obsolete columns and remove them if needed
            if($this->handleObsoleteColumns($installedColumns[$i], $search_cols_2, $checkTable) === false)
            {
                return ['ok' => false, 'message' => 'Obsolete Columns Error'];
            }
        }

        $message = str_pad(Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_COLS_OK', $checkTable->name), 4096);
        $this->logInfo($message);

        echo '<p class="text-success">' . $message . '</p>';

        // compare table attributes and correct them if needed
        $attributesResult = $this->handleColumnAttributes($neededColumns, $installedColumns, $checkTable);

        if($attributesResult !== true)
        {
            return ['ok' => false, 'message' => 'Handle attributes error: ' . false];
        }

        $message = str_pad(strip_tags(Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_COLS_ATTRIBUTES_OK', $checkTable->name)), 4096);
        $this->logInfo($message);

        echo '<p class="text-success">' . $message . '</p>';

        return ['ok' => true, 'message' => 'Column check finished'];
    }


    /**
     * Check for missing columns and install them, if needed
     *
     * @param array   $neededColumns columns which are named at installation file
     * @param         $i
     * @param array   $search_cols_1 columns which are installed
     * @param object  $checkTable    object of table from installation file, that must be installed
     *
     * @return bool|int
     *
     * @since 2.4.0
     */
    private function handleNeededColumns(array $neededColumns, $i, array $search_cols_1, object $checkTable): bool|int
    {
        if (!in_array($neededColumns[$i]['Field'], $search_cols_1))
        {
            ($neededColumns[$i]['Null'] == 'NO') ? $null = ' NOT NULL' : $null = ' NULL ';
            (isset($neededColumns[$i]['Default'])) ? $default = ' DEFAULT ' . $this->db->quote($neededColumns[$i]['Default']) : $default = '';

            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_DIFF_COLS', $neededColumns[$i]['Field'], $checkTable->name);
            echo '<p class="text-warning">' . $message . '</p>';

            $query = 'ALTER TABLE ' . $this->db->quoteName($checkTable->name);
            $query .= ' ADD ' . $this->db->quoteName($neededColumns[$i]['Field']);
            $query .= ' ' . $neededColumns[$i]['Type'] . $null . $default;
            $query .= ' AFTER ' . $this->db->quoteName($neededColumns[$i - 1]['Field']);

            try
            {
                $this->db->setQuery($query);

                $insertCol = $this->db->execute();

                if (!$insertCol)
                {
                    $message = Text::sprintf(
                        'COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_DIFF_COL_CREATE_ERROR',
                        $neededColumns[$i]['Field'],
                        $checkTable->name
                    );
                    $this->logError($message);

                    echo '<p class="text-danger">' . $message . '</p>';

                    return 0;
                }
                else
                {
                    $message = str_pad(
                        Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_DIFF_COL_CREATE_SUCCESS',
                            $neededColumns[$i]['Field'],
                            $checkTable->name),
                        4096
                    );
                    $this->logInfo($message);

                    echo '<p class="text-success">' . $message . '</p>';

                    return 2; // reset iteration
                }
            }
            catch (RuntimeException $exception)
            {
                BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

                return false;
            }
        }

        return true;
    }

    /**
     * Check for obsolete columns and remove them, if needed
     *
     * @param array  $installedColumns columns which are installed
     * @param array  $search_cols_2    columns which are named at installation file
     * @param object $checkTable       object of table from installation file, that must be installed
     *
     * @return bool|int
     *
     * @since 2.4.0
     */
    private function handleObsoleteColumns(array $installedColumns, array $search_cols_2, object $checkTable): bool|int
    {
        if (!in_array($installedColumns['Field'], $search_cols_2))
        {
            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_DIFF2_COLS',
                $installedColumns['Field'],
                $checkTable->name
            );
            $this->logInfo($message);

            echo '<p class="text-warning">' . $message . '</p>';

            $query = 'ALTER TABLE ' . $this->db->quoteName($checkTable->name) . ' DROP ' . $this->db->quoteName($installedColumns['Field']);

            try
            {
                $this->db->setQuery($query);

                $deleteCol = $this->db->execute();

                if (!$deleteCol)
                {
                    $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_DIFF2_COL_CREATE_ERROR',
                        $installedColumns['Field'],
                        $checkTable->name);
                    $this->logError($message);

                    echo '<p class="text-danger">' . $message . '</p>';

                    return 0;
                }
                else
                {
                    $message = str_pad(
                        Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_DIFF2_COL_CREATE_SUCCESS',
                            $installedColumns['Field'],
                            $checkTable->name),
                        4096
                    );
                    $this->logInfo($message);

                    echo '<p class="text-success">' . $message . '</p>';

                    return 2; // reset iteration
                }
            }
            catch (RuntimeException $exception)
            {
                BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

                return false;
            }
        }

        return true;
    }

    /**
     * Check for column attributes and correct them, if needed
     *
     * @param array  $neededColumns    array of columns which are named at installation file containing an array of all column attributes
     * @param array  $installedColumns array of columns which are installed containing an array of all column attributes
     * @param object $checkTable       object of table from installation file, that must be installed
     *
     * @return    bool false on error
     *
     * @since 2.4.0
     */
    private function handleColumnAttributes(array $neededColumns, array $installedColumns, object $checkTable): bool
    {
        $withoutDefault = [
            'TINYTEXT',
            'TEXT',
            'MEDIUMTEXT',
            'LONGTEXT',
            'TINYBLOB',
            'BLOB',
            'MEDIUMBLOB',
            'LONGBLOB',
            ' GEOMETRY',
            'JSON',
        ];

        for ($i = 0; $i < count($neededColumns); $i++)
        {
            $diff = $this->getColumnDiff($neededColumns[$i], $installedColumns[$i]);

            if (!empty($diff))
            {
                if (array_key_exists('Default', $diff))
                {
                    $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_DIFF_COL_DEFAULT',
                        $neededColumns[$i]['Field'],
                        $checkTable->name);
                }
                else
                {
                    $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_DIFF_COL_ATTRIBUTES',
                        implode(',', array_keys($diff)),
                        $neededColumns[$i]['Field'],
                        $checkTable->name);
                }

                $this->logWarning($message);

                echo '<p class="text-warning">' . $message . '</p>';

                // install missing columns
                foreach (array_keys($diff) as $missingCol)
                {
                    $null      = ' NULL';
                    $default   = '';
                    $collation = '';

                    if (array_key_exists('Null', $neededColumns[$i]) && $neededColumns[$i]['Null'] == 'NO')
                    {
                        $null = ' NOT NULL';
                    }

                    if (array_key_exists('Default', $neededColumns[$i]) && isset($neededColumns[$i]['Default']))
                    {
                        $default = ' DEFAULT ' . $this->db->quote($neededColumns[$i]['Default']);
                    }

                    if (array_key_exists('collation', $neededColumns[$i]))
                    {
                        $collation = ' COLLATE ' . $neededColumns[$i]['collation'];
                    }

                    $query = 'ALTER TABLE ' . $this->db->quoteName($checkTable->name);
                    $query .= ' MODIFY ' . $this->db->quoteName($neededColumns[$i]['Field']) . ' ' . $neededColumns[$i]['Type'] . $collation . $null . $default;

                    if (array_key_exists('Extra', $neededColumns[$i]))
                    {
                        $query .= ' ' . $neededColumns[$i]['Extra'];
                    }

                    try
                    {
                        $this->db->setQuery($query);

                        $alterCol = $this->db->execute();

                        if (!$alterCol)
                        {
                            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_DIFF_COL_ATTRIBUTES_ERROR',
                                $missingCol,
                                $neededColumns[$i]['Field'],
                                $checkTable->name);
                            $this->logError($message);

                            echo '<p class="text-danger">' . $message . '</p>';
                        }
                        else
                        {
                            $message = str_pad(
                                Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_COMPARE_DIFF_COL_ATTRIBUTES_SUCCESS',
                                    $missingCol,
                                    $neededColumns[$i]['Field'],
                                    $checkTable->name),
                                4096
                            );
                            $this->logInfo($message);

                            echo '<p class="text-success">' . $message . '</p>';
                        }
                    }
                    catch (RuntimeException $exception)
                    {
                        BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

                        return $exception->getMessage();
                    }
                }
            }
        }

//        Check if default value of installed columns is set, where it should not be set, i.e. blob columns
        for ($i = 0; $i < count($neededColumns); $i++)
        {
            if (!key_exists('Default', $neededColumns[$i])
                && key_exists('Default', $installedColumns[$i])
                && $installedColumns[$i]['Default'] !== '' && in_array($neededColumns[$i]['Type'], $withoutDefault))
            {
                $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_DEFAULT_WRONG',
                    $neededColumns[$i]['Field'], $checkTable->name);
                $this->logWarning($message);

                echo '<p class="text-warning">' . $message . '</p>';

                $defaultQuery = 'ALTER TABLE ' . $this->db->quoteName($checkTable->name) . ' ALTER ' . $this->db->quoteName($neededColumns[$i]['Field']) . ' DROP DEFAULT';

                try
                {
                    $this->db->setQuery($defaultQuery);
                    $this->db->execute();
                }
                catch (RuntimeException $exception)
                {
                    $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_DROP_DEFAULT_ERROR',
                        $neededColumns[$i]['Field'], $checkTable->name);

                    BwPostmanHelper::logException($exception, 'MaintenanceModel BE', BwLogger::BW_ERROR, $message);

                    $message .= $exception->getMessage();

                    $this->logError($message);

                    echo '<p class="text-danger">' . $message . '</p>';

                    return false;
                }

                $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_DROP_DEFAULT_SUCCESS',
                    $neededColumns[$i]['Field'], $checkTable->name);
                $this->logInfo($message);

                echo '<p class="text-success">' . $message . '</p>';
            }
        }

    return true;
    }

    /**
     * Method to check, if column asset_id has a real value. If not, there is no possibility to delete data sets in BwPostman.
     * Therefore, each dataset without real value for asset_id has to be stored one time, to get this value
     *
     * @return    bool|string false on error, otherwise success message
     *
     * @throws Exception
     *
     * @since    1.0.1
     *
     */
    public function checkAssetId(): bool|string
    {
        $app   = Factory::getApplication();
        $state = new BwRestoreState();
        $state->comAssets = $app->getUserState('com_bwpostman.maintenance.com_assets', []);

        $result = $this->checkAssetIdNeutral($state);

        if (!$result['ok'])
        {
            return false;
        }

        $returnMessage = '';

        foreach ($result['messages'] as $message)
        {
            $returnMessage .= '<p class="text-success">' . $message . '</p>';
        }

        return $returnMessage;
    }

    /**
     * Neutral variant of checkAssetId(): no echo, no UserState, no session.
     * Returns plain success messages (the GUI wrapper wraps them in HTML).
     *
     * @param   BwRestoreState  $state  restore context (carries comAssets for the asset helpers)
     *
     * @return  array{ok: bool, message: string, messages: array<int, string>}
     *
     * @since  4.4.0
     */
    public function checkAssetIdNeutral(BwRestoreState $state): array
    {
        $this->restoreState = $state;

        if($this->getTableNamesFromDB() === false)
        {
            return ['ok' => false, 'message' => 'getTableNamesFromDB failed', 'messages' => []];
        }

        $messages = [];

        // Set tables that have column asset_id
        foreach ($this->tableNames as $table)
        {
            // Shortcut
            $tableNameGeneric = $table['tableNameGeneric'];
            $section          = strtolower($table['tableNameUC']);
            $hasAsset         = $this->checkForAsset($tableNameGeneric);

            if ($hasAsset === -1)
            {
                return ['ok' => false, 'message' => 'checkForAsset failed', 'messages' => []];
            }

            if ($hasAsset)
            {
                // Get all item ids and entered asset_id
                $itemAssetList = $this->getItemAssetList($tableNameGeneric);

                if($itemAssetList === false)
                {
                    return ['ok' => false, 'message' => 'getItemAssetList failed', 'messages' => []];
                }

                // The following array $itemIdsWithoutAssets holds ids of items, where the asset_id does not exist at
                // section table or assets table or where an existing asset_id does not match the asset name, build by
                // component.section.item_id.
                // But be careful! This array also contains items, for which an appropriate asset name exists, but with
                // wrong asset_id at items table. The assets for these items cannot be inserted at assets table, because
                // they exist. So there is a counter-check necessary at the end of this check.
                $itemIdsWithoutAssets = [];
                $mismatches            = [];

                foreach ($itemAssetList as $item)
                {
                    $assetName = 'com_bwpostman.' . $section . '.' . $item->id;
                    // Check if asset_id is 0 or null
                    if ((int)$item->asset_id === 0 || $item->asset_id === null)
                    {
                        // If so, we need a new asset (add to array $itemIdsWithoutAssets)
                        $itemIdsWithoutAssets[] = $item->id;
                        $mismatches[]          = ['id' => $item->id, 'found' => $item->asset_id, 'expected' => $assetName];
                    }
                    else
                    {
                        // Else check if asset_id exists at assets table
                        $assetExists = $this->checkAssetIdExists((int)$item->asset_id);

                        if ($assetExists === -1)
                        {
                            return ['ok' => false, 'message' => 'checkAssetIdExists failed', 'messages' => []];
                        }

                        if ($assetExists)
                        {
                            // If so, check, if asset name fits component, section and item id
                            $assetNameFits = $this->checkAssetNameFits($item->asset_id, $assetName);

                            if (!$assetNameFits == -1)
                            {
                                return ['ok' => false, 'message' => 'checkAssetNameFits failed', 'messages' => []];
                            }

                            // If asset name not fits, we need a new asset (add to array $itemIdsWithoutAssets)
                            if (!$assetNameFits)
                            {
                                $itemIdsWithoutAssets[] = $item->id;
                                $mismatches[]          = ['id' => $item->id, 'found' => $item->asset_id, 'expected' => $assetName];
                            }
                        }
                        else
                        {
                            // Else add to array
                            $itemIdsWithoutAssets[] = $item->id;
                            $mismatches[]          = ['id' => $item->id, 'found' => $item->asset_id, 'expected' => $assetName];
                        }
                    }
                }

                // Log every concrete mismatch (table, row id, found value, expected asset),
                // so a reported problem is reviewable in the log and not only in the GUI
                foreach ($mismatches as $mismatch)
                {
                    $warning = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_ASSET_ID_MISMATCH',
                        $tableNameGeneric,
                        $mismatch['id'],
                        $mismatch['found'] === null ? 'null' : (string) $mismatch['found'],
                        $mismatch['expected']);
                    $this->logWarning($warning);
                }

                // Counter check: See, if assets with an asset name matching item exists. If so, collect them to update
                // items table and remove it from list to insert
                $assetIdsByName          = [];
                $nbrItemIdsWithoutAssets = count($itemIdsWithoutAssets);

                if ($nbrItemIdsWithoutAssets > 0)
                {
                    for ($i = 0; $i < $nbrItemIdsWithoutAssets; $i++)
                    {
                        $item      = $itemIdsWithoutAssets[$i];
                        $assetName = 'com_bwpostman.' . $section . '.' . $item;

                        $assetId = $this->getAssetIdByAssetName($assetName);

                        if ($assetId ===  -1)
                        {
                            return ['ok' => false, 'message' => 'getAssetIdByAssetName failed', 'messages' => []];
                        }

                        if (is_int($assetId) && $assetId > 0)
                        {
                            unset($itemIdsWithoutAssets[$i]);
                            $assetIdsByName[$item] = $assetId;
                        }
                    }
                }

                // Get complete table items, where assets are to heal (collected above) and heal them
                if (is_array($itemIdsWithoutAssets) && count($itemIdsWithoutAssets) > 0)
                {
                    $itemsWithoutAsset = $this->getCompleteItemsWithoutAssetId($tableNameGeneric, $itemIdsWithoutAssets);

                    if (!$itemIdsWithoutAssets)
                    {
                        return ['ok' => false, 'message' => 'getCompleteItemsWithoutAssetId failed', 'messages' => []];
                    }

                    if (is_array($itemsWithoutAsset) && count($itemsWithoutAsset) > 0)
                    {
                        for ($i = 0; $i < count($itemsWithoutAsset); $i++)
                        {
                            $itemsWithoutAsset[$i]['asset_id'] = 0;
                        }

                        $mapOldAssetIdsToNew = $this->insertAssets($itemsWithoutAsset, $table);

                        if ($mapOldAssetIdsToNew === false)
                        {
                            return ['ok' => false, 'message' => 'insertAssets failed', 'messages' => []];
                        }

                        if (!$this->insertItems($itemsWithoutAsset, $table['tableNameGeneric'], $mapOldAssetIdsToNew))
                        {
                            return ['ok' => false, 'message' => 'insertItems failed', 'messages' => []];
                        }
                    }
                }

                // Correct asset_id at items table, where asset_id does not match an appropriate asset, but an appropriate
                // asset name is found at assets table
                if (is_array($assetIdsByName) && count($assetIdsByName) > 0)
                {
                    if(!$this->healAssetsAtItemsTable($tableNameGeneric, $assetIdsByName))
                    {
                        return ['ok' => false, 'message' => 'healAssetsAtItemsTable failed', 'messages' => []];
                    }
                }

                $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_ASSET_OK', $tableNameGeneric);
                $this->logInfo($message);

                $messages[] = $message;
            }
        }

        // Rebuild the complete asset tree
        $assetRebuild = $this->rebuildAssets();

        if (!$assetRebuild)
        {
            return ['ok' => false, 'message' => 'rebuildAssets failed', 'messages' => $messages];
        }

        return ['ok' => true, 'message' => '', 'messages' => $messages];
    }

    /**
     * Method to rebuild the whole nested asset tree.
     *
     * @return    bool
     *
     * @throws Exception
     *
     * @since    4.2.6
     */
    public function rebuildAssets(): bool
    {
        try
        {
            $assetTable = new Asset($this->db);
//            $parentId = $assetTable->loadByName('com_bwpostman');
            $parentId = $assetTable->getRootId();

            $assetTable->rebuild($parentId);

        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }

        return true;
    }

    /**
     * Method to check, if column asset_id has a real value. If not, there is no possibility to delete data sets in BwPostman.
     * Therefore, each dataset without real value for asset_id has to be stored one time, to get this value
     *
     * @return    bool
     *
     * @throws Exception
     *
     * @since    1.0.1
     *
     */
    public function checkAssetParentId(): bool
    {
        $app   = Factory::getApplication();
        $state = new BwRestoreState();
        $state->comAssets = $app->getUserState('com_bwpostman.maintenance.com_assets', []);

        $result = $this->checkAssetParentIdNeutral($state);

        return $result['ok'];
    }

    /**
     * Neutral variant of checkAssetParentId(): no echo, no UserState, no session.
     *
     * @param   BwRestoreState  $state  restore context (carries comAssets for getBaseAsset)
     *
     * @return  array{ok: bool, message: string}
     *
     * @since  4.4.0
     */
    public function checkAssetParentIdNeutral(BwRestoreState $state): array
    {
        $this->restoreState = $state;

        // Set tables that has column asset_id
        if($this->getTableNamesFromDB() === false)
        {
            return ['ok' => false, 'message' => 'getTableNamesFromDB failed'];
        }

        foreach ($this->tableNames as $table)
        {
            // Shortcut
            $tableNameGeneric = $table['tableNameGeneric'];
            $hasAsset         = $this->checkForAsset($tableNameGeneric);

            if ($hasAsset === -1)
            {
                return ['ok' => false, 'message' => 'checkForAsset failed'];
            }

            if ($hasAsset)
            {
                // Get section asset
                $sectionAsset = $this->getBaseAsset($table['tableNameRaw'], true);

                if ($sectionAsset === false)
                {
                    return ['ok' => false, 'message' => 'getBaseAsset failed'];
                }

                // Replace parent asset id of items with component as parent
                $query = $this->db->getQuery(true);

                $query->update($this->db->quoteName('#__assets'));
                $query->set($this->db->quoteName('parent_id') . ' = ' . $this->db->quote($sectionAsset['id']));
                $query->where($this->db->quoteName('name') . ' LIKE ' . $this->db->quote($sectionAsset['name'] . '.%'));
                $query->where($this->db->quoteName('parent_id') . ' <> ' . $this->db->quote($sectionAsset['id']));

                try
                {
                    $this->db->setQuery($query);
                    $this->db->execute();
                }
                catch (RuntimeException $exception)
                {
                    $message =  Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_UPDATE_TABLE_ASSET_DATABASE_ERROR', $sectionAsset['name']);

                    BwPostmanHelper::logException($exception, 'MaintenanceModel BE', BwLogger::BW_ERROR, $message);

                    return ['ok' => false, 'message' => $message];
                }
            }
        }

        return ['ok' => true, 'message' => ''];
    }

    /**
     * Method to check, if user_id of subscriber matches ID in joomla user table, updating if mail address exists.
     * Only datasets with entered user_id in table subscribers will be checked
     *
     * @return    bool
     *
     * @since    1.0.1
     */
    public function checkUserIds(): bool
    {
        $result = $this->checkUserIdsNeutral(new BwRestoreState());

        return $result['ok'];
    }

    /**
     * Neutral variant of checkUserIds(): no echo, no UserState, no session.
     *
     * @param   BwRestoreState  $state  restore context (unused here, kept for a uniform signature)
     *
     * @return  array{ok: bool, message: string}
     *
     * @since  4.4.0
     */
    public function checkUserIdsNeutral(BwRestoreState $state): array
    {
        $query = $this->db->getQuery(true);

        try
        {
            $query->select('*');
            $query->from($this->db->quoteName('#__bwpostman_subscribers'));
            $query->where($this->db->quoteName('user_id') . ' > ' . 0);

            $this->db->setQuery($query);

            $subscribers = $this->db->loadObjectList();

            // update user_id in subscribers table
            foreach ($subscribers as $subscriber)
            {
                // get ids from users table if mail address exists in user table
                $query->clear();
                $query->select($this->db->quoteName('id'));
                $query->from($this->db->quoteName('#__users'));
                $query->where($this->db->quoteName('email') . ' = ' . $this->db->quote($subscriber->email));

                $this->db->setQuery($query);

                $subscriber->user_id = $this->db->loadResult();

                // update subscribers table
                $query->clear();
                $query->update($this->db->quoteName('#__bwpostman_subscribers'));
                $query->set($this->db->quoteName('user_id') . ' = ' . (int) $subscriber->user_id);
                $query->where($this->db->quoteName('id') . ' = ' . (int) $subscriber->id);

                $this->db->setQuery($query);
                $this->db->execute();
            }
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return ['ok' => false, 'message' => $exception->getMessage()];
        }

        return ['ok' => true, 'message' => ''];
    }

    /**
     * Builds the XML structure to export. Based on Joomla JDatabaseExporter
     *
     * @param string     $tableName name of table to build structure for
     * @param DOMElement $tablesXml
     *
     * @return    bool    true on success, false on database exception.
     *
     * @since    1.0.1
     */
    private function buildXmlStructure(string $tableName, DOMElement $tablesXml): bool
    {
        // Get the details columns information and install query.
        try
        {
            $keys   = $this->db->getTableKeys($tableName);
            $fields = $this->db->getTableColumns($tableName, false);
            $query  = implode('', $this->db->getTableCreate($tableName));

        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }

        $tableStructureXML     = $this->xml->createElement('table_structure');
        $tableStructureXMLAttr = $this->xml->createAttribute('table');
        $tableStructureXMLAttr->value = $tableName;

        $tableStructureXML->appendChild($tableStructureXMLAttr);
        $tablesXml->appendChild($tableStructureXML);

        $tableNameXml = $this->xml->createElement('table_name');
        $tableStructureXML->appendChild($tableNameXml);

        $nameXml      = $this->xml->createElement('name', $tableName);
        $tableNameXml->appendChild($nameXml);



        $installQueryXml = $this->xml->createElement('install_query');
        $tableStructureXML->appendChild($installQueryXml);

        $queryXml = $this->xml->createElement('query', $query);
        $installQueryXml->appendChild($queryXml);

        if (is_array($fields))
        {
            $fieldsXml = $this->xml->createElement('fields');
            $tableStructureXML->appendChild($fieldsXml);

            foreach ($fields as $field)
            {
                $fieldXml = $this->xml->createElement('field');
                $fieldsXml->appendChild($fieldXml);

                $columnXml = $this->xml->createElement('Field', $field->Field);
                $fieldXml->appendChild($columnXml);

                $typeXml = $this->xml->createElement('Type', $field->Type);
                $fieldXml->appendChild($typeXml);

                $nullXml = $this->xml->createElement('Null', $field->Null);
                $fieldXml->appendChild($nullXml);

                $keyXml = $this->xml->createElement('Key', $field->Key);
                $fieldXml->appendChild($keyXml);

                if (isset($field->Default))
                {
                    $defaultValue = $this->normalizeColumnDefault($field->Default);

                    $keyXml = $this->xml->createElement('Default', $defaultValue ?? 'NULL');
                    $fieldXml->appendChild($keyXml);
                }

                $keyXml = $this->xml->createElement('Extra', $field->Extra);
                $fieldXml->appendChild($keyXml);
            }
        }

        if (is_array($keys))
        {
            $keysXml = $this->xml->createElement('keys');
            $tableStructureXML->appendChild($keysXml);

            foreach ($keys as $key)
            {
                $keyXml = $this->xml->createElement('key');
                $keysXml->appendChild($keyXml);

                $nonUniqueXml = $this->xml->createElement('Non_unique', $key->Non_unique);
                $keyXml->appendChild($nonUniqueXml);

                $keyNameXml = $this->xml->createElement('Key_name', $key->Key_name);
                $keyXml->appendChild($keyNameXml);

                $indexXml = $this->xml->createElement('Seq_in_index', $key->Seq_in_index);
                $keyXml->appendChild($indexXml);

                $colNameXml = $this->xml->createElement('Column_name', $key->Column_name);
                $keyXml->appendChild($colNameXml);

                $collationXml = $this->xml->createElement('Collation', $key->Collation);
                $keyXml->appendChild($collationXml);

                $nullXml = $this->xml->createElement('Null', $key->Null);
                $keyXml->appendChild($nullXml);

                $indexTypeXml = $this->xml->createElement('Index_type', $key->Index_type);
                $keyXml->appendChild($indexTypeXml);

                $commentXml = $this->xml->createElement('Comment', $key->Comment);
                $keyXml->appendChild($commentXml);
            }
        }

        return true;
    }

    /**
     * Builds the XML data to export
     *
     * @param string     $tableName name of table
     * @param DOMElement $tablesXml XML element tables
     *
     * @return   bool        True on success
     *
     * @since    1.0.1
     */
    private function buildXmlData(string $tableName, DOMElement $tablesXml): bool
    {
        $data = $this->getTableDataToSave($tableName);

        $tableXml     = $this->xml->createElement('table_data');
        $tableXmlLAttr = $this->xml->createAttribute('table');
        $tableXmlLAttr->value = $tableName;

        $tableXml->appendChild($tableXmlLAttr);
        $tablesXml->appendChild($tableXml);

        if (is_array($data) && count($data))
        {
            foreach ($data as $item)
            {
                $datasetXml = $this->xml->createElement('dataset');
                $tableXml->appendChild($datasetXml);

                foreach ($item as $key => $value)
                {
                    $insert_string = '';

                    if (!is_null($value))
                    {
                        $entityDecoded = html_entity_decode($value, 0, 'UTF-8');
                        $insert_string = str_replace('&', '&amp;', $entityDecoded);
                    }

                    // Check if column has to be prepared with CDATA
                    if (in_array($tableName, $this->cdataTables) && in_array($key, $this->cdataColumns[$tableName]))
                    {
                        // Remove most outer CDATA tags. These are inserted for valid XML, but never removed, although they are not needed except for writing valid backup file!
                        $pos = strpos($insert_string, '<![CDATA[');

                        if ($pos !== false)
                        {
                            $insert_string = substr_replace($insert_string, '', $pos, strlen('<![CDATA['));
                        }

                        $pos = strpos($insert_string, ']]>');

                        if ($pos !== false)
                        {
                            $insert_string = substr_replace($insert_string, '', $pos, strlen(']]>'));
                        }

                        // Check if value has to be base64 encoded, i.e. keys of tc settings
                        if ($key === 'priv'|| $key === 'pub')
                        {
                            $insert_string = base64_encode($insert_string);
                        }

                        $dataXml = $this->xml->createElement($key);
                        $cdata   = $this->xml->createCDATASection($insert_string);
                        $dataXml->appendChild($cdata);
                    }
                    else
                    {
                        $dataXml = $this->xml->createElement($key, $insert_string);
                    }

                    $datasetXml->appendChild($dataXml);
                }
            }
        }

        return true;
    }

    /**
     * Builds the XML assets to export
     *
     * @param string     $tableName name of table
     * @param DOMElement $tablesXml
     *
     * @return bool true on success, false on failure
     *
     * @since    1.0.1
     */
    private function buildXmlAssets(string $tableName, DOMElement $tablesXml): bool
    {
        $table_name_raw = $this->getRawTableName($tableName);

        // @ToDo: use checkForAsset($table)
        if (in_array($table_name_raw, $this->assetTargetTables))
        {
            $data = $this->getTableAssetData($table_name_raw);

            if ($data === false)
            {
                return  false;
            }

            $tableAssetsXml     = $this->xml->createElement('table_assets');
            $tableAssetsXmlAttr = $this->xml->createAttribute('table');
            $tableAssetsXmlAttr->value = $tableName;
            $tableAssetsXml->appendChild($tableAssetsXmlAttr);
            $tablesXml->appendChild($tableAssetsXml);

            if (is_array($data))
            {
                foreach ($data as $item)
                {
                    $datasetXml     = $this->xml->createElement('dataset');
                    $tableAssetsXml->appendChild($datasetXml);

                    foreach ($item as $key => $value)
                    {
                        $insert_string = str_replace('&', '&amp;', html_entity_decode($value, 0, 'UTF-8'));

                        $dataXml = $this->xml->createElement($key, $insert_string);
                        $datasetXml->appendChild($dataXml);
                    }
                }
            }
        }

        return true;
    }

    /**
     * Method to output general information
     *
     * @throws Exception
     *
     * @since    1.3.0
     */
    public function outputGeneralInformation(): void
    {
        // Output general information
        $generals = Factory::getApplication()->getUserState('com_bwpostman.maintenance.generals', new stdClass());

        if (key_exists('BwPostmanVersion', $generals) || key_exists('SaveDate', $generals))
        {
            echo '<h4>' . Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_OUTPUT_GENERALS') . '</h4>';
            if (key_exists('BwPostmanVersion', $generals))
            {
                $message =  Text::_('COM_BWPOSTMAN_VERSION') . $generals['BwPostmanVersion'];
                echo '<p class="text-info">' . $message . '</p>';
            }

            if (key_exists('SaveDate', $generals))
            {
                $message =  Text::_('COM_BWPOSTMAN_MAINTENANCE_SAVE_TABLES_DATE') . $generals['SaveDate'];
                echo '<p class="text-info">' . $message . '</p>';
            }
        }
    }

    /**
     * Method to the rewrite user groups in assets if needed
     *
     * @param   $table_names    array   names of tables
     *
     * stores the result array in state
     *
     * @return bool
     *
     * @throws Exception
     * @throws RuntimeException   forwarded from the database helpers of healAssetUserGroupsNeutral on query failure
     *
     * @since    1.3.0
     */
    public function healAssetUserGroups(array $table_names): bool
    {
        $app   = Factory::getApplication();
        $state = new BwRestoreState();
        $state->comAssets  = $app->getUserState('com_bwpostman.maintenance.com_assets', []);
        $state->userGroups = $app->getUserState('com_bwpostman.maintenance.usergroups', []);
        $state->tmpFile    = $app->getUserState('com_bwpostman.maintenance.tmp_file', '');

        try
        {
            $result = $this->healAssetUserGroupsNeutral($table_names, $state);
        }
        finally
        {
            // Write the backup context back to UserState for the GUI flow (same keys as before),
            // also when the Neutral call throws, so later restore steps do not see stale state.
            // The exception itself propagates unchanged after the finally block.
            $app->setUserState('com_bwpostman.maintenance.modifiedAssets', $state->modifiedAssets);
            $app->setUserState('com_bwpostman.maintenance.com_assets', $state->comAssets);
            $app->setUserState('com_bwpostman.maintenance.usergroups', $state->userGroups);
        }

        return $result['ok'];
    }

    /**
     * Neutral variant of healAssetUserGroups(): no echo at contract level, no
     * UserState, no session — the backup context travels in BwRestoreState.
     * Residual echo from deep helpers is kept for the GUI wrapper and buffered
     * away by the core.
     *
     * @param   array           $table_names  names of tables
     * @param   BwRestoreState  $state        restore context (comAssets, userGroups, tmpFile, modifiedAssets)
     *
     * @return  array{ok: bool, message: string}
     *
     * @since  4.4.0
     */
    public function healAssetUserGroupsNeutral(array $table_names, BwRestoreState $state): array
    {
        $this->restoreState = $state;

        // process user groups, if they exist in backup
        $com_assets = $state->comAssets;
        $usergroups = $state->userGroups;
        $tmp_file   = $state->tmpFile;

        $tables = [];
        if (!empty($tmp_file) && file_exists($tmp_file)) {
            $fp = fopen($tmp_file, 'r');
            if ($fp !== false) {
                $content = fread($fp, filesize($tmp_file));
                if (!empty($content)) {
                    $tables = @unserialize($content);
                    if ($tables === false && $content !== serialize(false)) {
                        $tables = [];
                    }
                }
                fclose($fp);
            }
        }

        $modifiedAssets = [];
        foreach ($table_names as $table_name)
        {
            // Every table gets an entry: the buffered assets if present, an empty array otherwise.
            // isset, not key_exists: key_exists throws a TypeError on a missing table dimension.
            $modifiedAssets[$table_name] = isset($tables[$table_name]['table_assets']) ? $tables[$table_name]['table_assets'] : [];
        }

        $state->modifiedAssets = $modifiedAssets;

        if (count($usergroups))
        {
            $groupsToReplace = $this->getCurrentUserGroups($usergroups);

            if ($groupsToReplace === -1)
            {
                return ['ok' => false, 'message' => 'getCurrentUserGroups failed'];
            }

            if (is_array($groupsToReplace))
            {
                // rewrite component asset user groups
                if (!$this->rewriteAssetUserGroups('component', $com_assets, $groupsToReplace))
                {
                    return ['ok' => false, 'message' => 'rewriteAssetUserGroups component failed'];
                }

                // CMSApplication::setUserState() returns the PREVIOUS value (Registry::set()
                // contract) — keep that quirk: the local $com_assets gets the previous value
                $com_assets = $this->setRestoreStateValue('comAssets', $com_assets);

                // rewrite table asset user groups
                foreach ($table_names as $table)
                {
                    // table with assets? (isset, not key_exists: key_exists throws a TypeError on a missing table dimension)
                    if (isset($tables[$table]['table_assets']))
                    {
                        // get table assets
                        $assets = $tables[$table]['table_assets'];
                        if (!$this->rewriteAssetUserGroups($table, $assets, $groupsToReplace))
                        {
                            return ['ok' => false, 'message' => 'rewriteAssetUserGroups table failed'];
                        }
                    }
                }
            }

            $this->setRestoreStateValue('comAssets', $com_assets);
            // The GUI wrote '' here; an empty array is the output-invisible normalization
            // (count('') would be a TypeError on PHP 8 if the method ran twice)
            $state->userGroups = [];

            $message =  Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_PROCESS_USERGROUPS_PROCESSED');

        }
        else
        {
            $message =  Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_PROCESS_USERGROUPS_MESSAGE');

        }
        $this->logInfo($message);
        echo '<p class="text-success">' . $message . '</p>';

        return ['ok' => true, 'message' => $message];
    }

    /**
     * Method to the delete existing tables,create them anew, update component asset (rules) and initialise table assets
     *
     * @param array $tables array of generic table names read from backup file
     *
     * @return    bool|string bool on success, string with error message on failure
     *
     * @throws Exception
     *
     * @since    2.0.0
     */
    public function anewBwPostmanTables(array $tables): bool|string
    {
        $app   = Factory::getApplication();
        $state = new BwRestoreState();
        $state->tmpFile   = $app->getUserState('com_bwpostman.maintenance.tmp_file', '');
        $state->comAssets = $app->getUserState('com_bwpostman.maintenance.com_assets', []);

        $result = $this->anewBwPostmanTablesNeutral($tables, $state);

        return $result['ok'] ? true : $result['message'];
    }

    /**
     * Neutral variant of anewBwPostmanTables(): no echo at contract level, no
     * UserState, no session — the buffer file path travels in BwRestoreState.
     *
     * @param   array           $tables  array of generic table names read from backup file
     * @param   BwRestoreState  $state   restore context (tmpFile, comAssets for createBaseAssets)
     *
     * @return  array{ok: bool, message: string}
     *
     * @since  4.4.0
     */
    public function anewBwPostmanTablesNeutral(array $tables, BwRestoreState $state): array
    {
        $this->restoreState = $state;

        // @ToDo: Check for process of plugin tables
        $tmp_file = $state->tmpFile;

        if (empty($tmp_file) || !file_exists($tmp_file))
        {
            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_ERROR_NO_TMP_FILE', $tmp_file);
            $this->logError($message);

            return ['ok' => false, 'message' => $message];
        }

        $fp = fopen($tmp_file, 'r');

        if ($fp === false)
        {
            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_TMPFILE_OPEN_ERROR', $tmp_file);
            $this->logError($message);

            return ['ok' => false, 'message' => $message];
        }

        $content = fread($fp, filesize($tmp_file));
        fclose($fp);

        if (empty($content))
        {
            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_TMPFILE_EMPTY_ERROR', $tmp_file);
            $this->logError($message);

            return ['ok' => false, 'message' => $message];
        }

        // Same guarded read as in healAssetUserGroupsNeutral: silenced unserialize plus
        // the check that the content is not the serialized form of false
        $tablesQueries = @unserialize($content);

        if ($tablesQueries === false && $content !== serialize(false))
        {
            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_TMPFILE_UNSERIALIZE_ERROR', $tmp_file);
            $this->logError($message);

            return ['ok' => false, 'message' => $message];
        }

        $tablePrefix = $this->db->getPrefix();

        // @Todo: Ensure, only tables of BwPostman and its plugins are processed!
        // delete tables and create it anew
        foreach ($tables as $table)
        {
            $realTmpTable  = str_replace('#__', $tablePrefix, $table) . '_tmp';
            $query = 'SHOW TABLE STATUS WHERE ' . $this->db->quoteName('name') . ' = ' . $this->db->quote($realTmpTable);

            $this->db->setQuery($query);
            $tmpExists = $this->db->loadResult();

            if (!$tmpExists)
            {
                return ['ok' => false, 'message' => Text::sprintf('backup table %s does not exist! Perhaps second restore trial?', $realTmpTable, false)];
            }

            // !!!Do this only, if restore point is valid (temporary table exists!)
            $tableDeleteResult = $this->deleteBwPostmanTable($table);

            if ($tableDeleteResult !== true)
            {
                if (empty($table))
                {
                    $table = 'unknown';
                }

                return ['ok' => false, 'message' => Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_DROP_TABLE_ERROR', $table, false)];
            }

            $tableCreateResult = $this->createBwPostmanTableAnew($table, $tablesQueries);

            if ($tableCreateResult !== true)
            {
                return ['ok' => false, 'message' => Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_CREATE_TABLE_ERROR', $table, $tableCreateResult)];
            }
        }

        // Update component asset and initialise section assets
        if (!$this->createBaseAssets(true))
        {
            return ['ok' => false, 'message' => Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_SAVE_ASSETS_COMPONENT_ERROR')];
        }

        return ['ok' => true, 'message' => ''];
    }

    /**
     * Method to rewrite tables content one by one from backup file
     *
     * @param string  $table          generic name of table to rewrite
     * @param string  $currentContent current output content
     * @param bool    $lastTable      is this the last table?
     *
     * @return    bool
     *
     * @throws Exception
     *
     * @since    1.3.0
     */
    public function reWriteTables(string $table, string &$currentContent, bool $lastTable = false): bool
    {
        $app   = Factory::getApplication();
        $state = new BwRestoreState();
        $state->tmpFile        = $app->getUserState('com_bwpostman.maintenance.tmp_file', '');
        $state->dest           = $app->getUserState('com_bwpostman.maintenance.dest', '');
        $state->modifiedAssets = $app->getUserState('com_bwpostman.maintenance.modifiedAssets', []);
        $state->comAssets      = $app->getUserState('com_bwpostman.maintenance.com_assets', []);

        $result = $this->reWriteTablesNeutral($table, $lastTable, $state);

        if ($result['ok'])
        {
            $currentContent .= '<p class="text-success">' . $result['message'] . '</p>';
        }

        return $result['ok'];
    }

    /**
     * Neutral variant of reWriteTables(): no echo at contract level, no UserState,
     * no session, no reference parameter — the success message is returned in the
     * result array (the GUI wrapper appends it to &$currentContent).
     *
     * @param   string          $table      generic name of table to rewrite
     * @param   bool            $lastTable  is this the last table?
     * @param   BwRestoreState  $state      restore context (tmpFile, dest, modifiedAssets, comAssets)
     *
     * @return  array{ok: bool, message: string}
     *
     * @since  4.4.0
     */
    public function reWriteTablesNeutral(string $table, bool $lastTable, BwRestoreState $state): array
    {
        $this->restoreState = $state;

        $tmp_file        = $state->tmpFile;
        $tmpFileExists   = file_exists($tmp_file);
        $dest            = $state->dest;
        $assetsFromState = $state->modifiedAssets;

        $contentMessage  = '';

        if ($tmpFileExists)
        {
            $fp = fopen($tmp_file, 'r');

            $tables          = unserialize(fread($fp, filesize($tmp_file)));
            $asset_loop      = 0;
            $asset_siblings  = 0;
            $asset_transform = [];
            $rawTableName    = $this->getRawTableName($table);

            $base_asset      = $this->getBaseAsset($rawTableName);

            if ($base_asset === false)
            {
                if ($lastTable)
                {
                    fclose($fp);

                    unlink($tmp_file);
                    unlink($dest);
                }

                return ['ok' => false, 'message' => 'getBaseAsset failed'];
            }

            // Set some loop values (block size, …)
            // To speed up writing data and assets are pooled to blocks. Block size depends on table.
            $data_loop_max = $this->getDataLoopMax($table);
            $max_count     = ini_get('max_execution_time');
            $data_max      = 0;
            $asset_name    = '';

            // isset, not key_exists: key_exists throws a TypeError when the table dimension is missing
            if (isset($tables[$table]['table_data']))
            {
                $data_max = count($tables[$table]['table_data']);
            }

            if ($base_asset !== -1)
            {
                try
                {
                    $this->assetColnames = array_keys($this->db->getTableColumns('#__assets'));
                }
                catch (RuntimeException $exception)
                {
                    BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

                    return ['ok' => false, 'message' => 'getTableColumns #__assets failed'];
                }

                $asset_name = $base_asset['name'];

                $asset_loop_max = 1000;
                $asset_max      = 0;

                // The buffer is authoritative: only a table that has table_assets in the
                // buffer gets an asset overwrite. The state entry is only used inside that
                // guard, so no table_assets element is created for tables without buffered
                // assets and count() can never see null (the outer if guarantees the element).
                if (isset($tables[$table]['table_assets']))
                {
                    if (isset($assetsFromState[$table]))
                    {
                        $tables[$table]['table_assets'] = $assetsFromState[$table];
                    }
                    else
                    {
                        // Keep the buffered value and log a warning naming table and state key
                        $warning = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_ASSET_STATE_MISSING', $table, 'com_bwpostman.maintenance.modifiedAssets');
                        $this->logWarning($warning);
                    }
                }

                if (isset($tables[$table]['table_assets']) && is_array($tables[$table]['table_assets']))
                {
                    $asset_max = count($tables[$table]['table_assets']);
                }
                else
                {
                    // Missing table entry or asset section (e.g. a table without an asset
                    // section in the backup buffer) or a non-array value: an empty list is
                    // the safe fallback, count() must never see null (TypeError on PHP 8)
                    $asset_max = 0;
                    $warning   = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLE_ASSETS_MISSING', $table);
                    $this->logWarning($warning);
                }

                //Asset Inserting
                if ($asset_name != '')
                {
                    $s     = 0;
                    $count = 0;

                    // … insert data sets…
                    if (isset($tables[$table]['table_assets']))
                    {
                        if ($tables[$table]['table_assets'][0]['name'] === $asset_name)
                        { // update base asset
                            $update_asset = (array)array_shift($tables[$table]['table_assets']);

                            if (!$this->updateBaseAsset($update_asset))
                            {
                                return ['ok' => false, 'message' => 'updateBaseAsset failed'];
                            }
                        }
                        else
                        { // process dataset assets
                            foreach ($tables[$table]['table_assets'] as $asset)
                            {
                                $asset_loop++;

                                if ($count++ == $max_count)
                                {
                                    $count = 0;
                                    ini_set('max_execution_time', ini_get('max_execution_time'));
                                }

                                // collect data sets until loop max
                                $dataset[] = $this->prepareAssetValues($asset, $asset_transform, $s, $base_asset,
                                    $asset_siblings);
                                $s++;

                                // if asset loop max is reached or last data set, insert into table
                                if (($asset_loop == $asset_loop_max) || ($s == $asset_max))
                                {
                                    // write collected assets to table
                                    if (!$this->writeLoopAssets($dataset, $s, $base_asset, $asset_transform))
                                    {
                                        return ['ok' => false, 'message' => 'writeLoopAssets failed'];
                                    }

                                    //reset loop values
                                    $asset_loop = 0;
                                    $dataset    = [];
                                }
                            } // end foreach table assets
                        } // end switch base asset
                    } // end table assets exists
                } // end asset inserting
            }

            /*
             * Import data (can't use table bind/store, because we have IDs and Joomla sets mode to update, if ID is set,
             * but in empty tables there is nothing to update)
             */
            $s     = 0;
            $count = 0;

            // if there are data sets
            if ($data_max)
            {
                $dataset   = [];
                $data_loop = 0;

                // … insert data sets…
                foreach ($tables[$table]['table_data'] as $item)
                {
                    $data_loop++;

                    // update asset_id
                    if ($asset_name != '')
                    {
                        $asset_found = false;
                        for ($i = 0; $i < count($asset_transform); $i++)
                        {
                            $new_id = in_array($item['asset_id'], $asset_transform[$i]);
                            if ($new_id !== false)
                            {
                                $item['asset_id'] = $asset_transform[$i]['newAssetId'];
                                $asset_found      = true;
                                break;
                            }
                        }

                        if (!$asset_found)
                        {
                            $item['asset_id'] = 0;
                        }
                    }

                    if ($count++ == $max_count)
                    {
                        $count = 0;
                        ini_set('max_execution_time', ini_get('max_execution_time'));
                    }

                    // collect data sets until loop max
                    $values = $this->dbQuoteArray($item);

                    if (key_exists('priv', $values) || key_exists('pub', $values))
                    {
                        $values['priv'] = "'" . base64_decode($values['priv']) . "'";
                        $values['pub'] = "'" . base64_decode($values['pub']) . "'";
                    }

                    $dataset[] = '(' . implode(',', $values) . ')';
                    $s++;

                    // if data loop max is reached or last data set, insert into table
                    if (($data_loop == $data_loop_max) || ($s == $data_max))
                    {
                        // write collected data sets to table
                        if (!$this->writeLoopDatasets($dataset, $table))
                        {
                            return ['ok' => false, 'message' => 'writeLoopDatasets failed'];
                        }

                        // reset loop values
                        $data_loop = 0;
                        $dataset   = [];
                    }
                } // end foreach table items
            } // endif data sets exists

            $message =  Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_STORE_SUCCESS', $table);
            $this->logInfo($message);

            $contentMessage = $message;

            if ($table == '#__bwpostman_subscribers')
            {
                $userIdsResult = $this->checkUserIdsNeutral($state);

                if (!$userIdsResult['ok'])
                {
                    return ['ok' => false, 'message' => 'checkUserIds failed'];
                }
            }

            /*
             * // For transaction test purposes only
            if($table_name_raw == 'newsletters') {
                throw new BwException(Text::_('Test-Exception Newsletter written'));
            }
            */

            if ($lastTable)
            {
                fclose($fp);

                unlink($tmp_file);
                unlink($dest);
            }
        }
        else
        {
            // No buffer file: fail visibly instead of reporting a silent success
            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_ERROR_NO_TMP_FILE', $tmp_file);
            $this->logError($message);

            return ['ok' => false, 'message' => $message];
        }

        return ['ok' => true, 'message' => $contentMessage];
    }

    /**
     * Method to get the version of BwPostman
     *
     * @return    string    version of BwPostman
     *
     * @since    1.0.8
     */
    public function getBwPostmanVersion(): string
    {
        $query  = $this->db->getQuery(true);
        $result = null;

        $query->select($this->db->quoteName('manifest_cache'));
        $query->from($this->db->quoteName('#__extensions'));
        $query->where($this->db->quoteName('element') . ' = ' . $this->db->quote('com_bwpostman'));

        try
        {
            $this->db->setQuery($query);

            $result = $this->db->loadResult();
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

        }

        $manifest = json_decode((string)$result, true);

        return $manifest['version'];
    }

    /**
     * Method to get the database name
     *
     * @return    string    database name
     *
     * @throws Exception
     *
     * @since    1.0.1
     */
    protected static function getDBName(): string
    {
        $config = Factory::getApplication()->getConfig();

        // Get database name
        return $config->get('db', '');
    }

    /**
     * Methods parse XML data
     *
     * Stores the result array in state
     *
     * @param string $file
     *
     * @return  array|bool   $table_names      array of generic table names
     *
     * @throws Exception
     * @throws BwException   1011/1012/1015/10199 on file/parse problems, forwarded from parseTablesDataNeutral
     *
     * @since    1.3.0
     */
    public function parseTablesData(string $file): bool|array
    {
        $app   = Factory::getApplication();
        $state = new BwRestoreState();

        try
        {
            $result = $this->parseTablesDataNeutral($file, $state);
        }
        finally
        {
            // Write the parsed backup context back to UserState for the GUI flow (same keys as before),
            // also when the Neutral call throws, so later restore steps do not see stale state.
            // The exception itself propagates unchanged after the finally block.
            $app->setUserState('com_bwpostman.maintenance.generals', $state->generals);
            $app->setUserState('com_bwpostman.maintenance.com_assets', $state->comAssets);
            $app->setUserState('com_bwpostman.maintenance.usergroups', $state->userGroups);
            $app->setUserState('com_bwpostman.maintenance.tmp_file', $state->tmpFile);
        }

        return $result['tableNames'];
    }

    /**
     * Neutral variant of parseTablesData(): no echo at contract level, no
     * UserState, no session — the parsed backup context (generals, comAssets,
     * userGroups, tmpFile) travels in BwRestoreState.
     *
     * @param   string          $file   backup file to parse
     * @param   BwRestoreState  $state  restore context, filled by this method
     *
     * @return  array{ok: bool, message: string, tableNames: array}
     *
     * @throws  BwException  1011/1012/1015 on file/parse problems, 10199 on buffer file problems
     *
     * @since  4.4.0
     */
    public function parseTablesDataNeutral(string $file, BwRestoreState $state): array
    {
        $memoryConsumption = memory_get_usage(true) / (1024.0 * 1024.0);
        $message =  sprintf('Memory   consumption before parsing:  %01.3f MB', $memoryConsumption);
        $this->logDebug($message);

        if (!File::exists($file))
        {
            $message = Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_ERROR_NO_FILE');
            $this->logError($message);

            throw new BwException($message, 1012);
        }

        // get import file
        $fh = fopen($file, 'rb');

        if ($fh === false)
        { // File cannot be opened
            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_OPEN_FILE_ERROR', $file);
            $this->logError($message);

            throw new BwException($message, 1011);
        }

        // Use the injected XML parser service
        fclose($fh);

        // get XML data
        $xml = $this->xmlParser->parse($file);

        // check if xml file is OK (most error case: non-xml-conform characters in xml file)
        $this->xmlParser->validate($xml, $file);

        $memoryConsumption = memory_get_usage(true) / (1024.0 * 1024.0);
        $message =  sprintf('Memory consumption while parsing with XML file: %01.3f MB', $memoryConsumption);
        $this->logDevelopment($message);

        // Get general data
        $app = Factory::getApplication();
        $generals = $this->xmlParser->getGeneralData($xml);
        $state->generals = is_array($generals) ? $generals : [];
        $state->backupVersion = (string) ($state->generals['BwPostmanVersion'] ?? '');

        // Get component asset
        $com_assets = $this->xmlParser->getComponentAssets($xml);
        $state->comAssets = is_array($com_assets) ? $com_assets : [];

        // Get backed up user groups
        $usergroups = $this->xmlParser->getUsergroups($xml);
        $state->userGroups = is_array($usergroups) ? $usergroups : [];


        // Get all tables from the xml file converted to arrays recursively, results in an array/list of table-arrays
        $message =  Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_PARSE_DATA');
        $this->logInfo($message);

        echo '<h4>' . $message . '</h4>';

        $x_tables = $this->xmlParser->getTables($xml);

        if (count($x_tables) === 0)
        {
            // Log namespace info to help debug XML structure issues
            $namespaceInfo = $xml->getNamespaces(true);
            error_log('BWPOSTMAN ERROR: No tables found in XML file. Namespace info: ' . json_encode($namespaceInfo));

            $xml = null;
            $message =  Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_NO_TABLES_ERROR');
            $this->logError($message);

            throw new BwException($message, 1015);
        }

        $xml = null;

        // extract table names
        $table_names = $this->xmlParser->extractTableNames($x_tables);

        // get buffer file
        list($tmp_file, $fp) = $this->getBufferFile($app);

        $memoryConsumption = memory_get_usage(true) / (1024.0 * 1024.0);
        $message =  sprintf('Memory consumption while parsing before loop: %01.3f MB', $memoryConsumption);
        $this->logDevelopment($message);

        // paraphrase tables array per table for better handling and convert simple xml objects to strings
        $i         = 0;
        $tmp_table = array_shift($x_tables);

        while (null !== $tmp_table)
        {
            $memoryConsumption = memory_get_usage(true) / (1024.0 * 1024.0);
            $message =  sprintf('Memory consumption while parsing at very beginning loop: %01.3f MB', $memoryConsumption);
            $this->logDevelopment($message);

            $w_table = [];

            // extract install queries
            $w_table['queries'] = $this->extractInstallQuery($tmp_table);

            // extract table assets where needed
            if (property_exists($tmp_table, 'table_assets'))
            {
                $w_table['table_assets'] = $this->extractTableAssets($tmp_table);
            }

            // get table data
            if (property_exists($tmp_table, 'table_data'))
            {
                $w_table['table_data'] = $this->extractTableData($tmp_table);
            }

            // Merge assets in table data
            $w_table = $this->mergeAssetsInTableData($w_table);

            // write table data to buffer file
            $this->writeTableDataToBufferFile($i, $table_names, $w_table, $fp, $tmp_file);

            $i++;

            $tmp_table = array_shift($x_tables);
        }

        $message =  Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_PARSE_SUCCESS');
        $this->logInfo($message);

        echo '<p class="text-success">' . $message . '</p><br />';

        $state->tmpFile = $tmp_file;
        fclose($fp);

        return ['ok' => true, 'message' => '', 'tableNames' => $table_names];
    }

    /**
     * Method to delete all sub assets of component
     *
     * @return bool
     *
     * @since    1.3.0
     */
    public function deleteSubAssets(): bool
    {
        $result = $this->deleteSubAssetsNeutral(new BwRestoreState());

        return $result['ok'];
    }

    /**
     * Neutral variant of deleteSubAssets(): no echo at contract level, no
     * UserState, no session.
     *
     * @param   BwRestoreState  $state  restore context (unused here, kept for a uniform signature)
     *
     * @return  array{ok: bool, message: string}
     *
     * @since  4.4.0
     */
    public function deleteSubAssetsNeutral(BwRestoreState $state): array
    {
        $query = $this->db->getQuery(true);
        $query->delete($this->db->quoteName('#__assets'));
        $query->where($this->db->quoteName('name') . ' LIKE ' . $this->db->quote('%com_bwpostman.%'));

        try
        {
            $this->db->setQuery($query);

            $asset_delete = $this->db->execute();

            // Uncomment next line to test rollback (only makes sense, if deleted tables contained data)
            // throw new BwException(Text::_('Test-Exception DeleteAssets Model'));

            if (!$asset_delete)
            {
                $message =  Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_ASSET_DELETE_ERROR');
                $this->logError($message);

                return ['ok' => false, 'message' => $message];
            }
            else
            {
                $message =  Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_ASSET_DELETE_SUCCESS');
                $this->logInfo($message);

                echo '<p class="text-success">' . $message . '</p>';
            }
        }
        catch (RuntimeException $exception)
        {
            $message =  Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_ASSET_DELETE_DATABASE_ERROR');

            BwPostmanHelper::logException($exception, 'MaintenanceModel BE', BwLogger::BW_ERROR, $message);

            return ['ok' => false, 'message' => $message];
        }

        return ['ok' => true, 'message' => ''];
    }

    /**
     * Method to heal the table #__assets
     *
     * Repairs lft and rgt values in the asset table, updates a component asset
     * closes the gap caused by deleting sub assets of BwPostman
     *
     * @throws Exception
     *
     * @since    1.3.0
     */
    public function healAssetsTable(): bool
    {
        $app   = Factory::getApplication();
        $state = new BwRestoreState();
        $state->comAssets = $app->getUserState('com_bwpostman.maintenance.com_assets', []);

        $result = $this->healAssetsTableNeutral($state);

        return $result['ok'];
    }

    /**
     * Neutral variant of healAssetsTable(): no echo at contract level, no
     * UserState, no session — comAssets travels in BwRestoreState.
     *
     * @param   BwRestoreState  $state  restore context (carries comAssets)
     *
     * @return  array{ok: bool, message: string}
     *
     * @since  4.4.0
     */
    public function healAssetsTableNeutral(BwRestoreState $state): array
    {
        $this->restoreState = $state;

        try
        {
            // com_assets are from state = from input file!
            $com_assets = $state->comAssets;
            $query      = $this->db->getQuery(true);

            // first get lft from main asset com_bwpostman, This is the one already existing in table
            $base_asset = $this->getBaseAsset('component', true);

            if (!$base_asset)
            {
                return ['ok' => false, 'message' => 'getBaseAsset failed'];
            }

            // Calculate complete gap caused by BwPostman. Subtract 1 to provide space for right value of BwPostman
            $gap = $base_asset['rgt'] - $base_asset['lft'] - 1;

            // second shift down rgt values by gap for all assets above lft of BwPostman
            $query->update($this->db->quoteName('#__assets'));
            $query->set($this->db->quoteName('rgt') . ' = (' . $this->db->quoteName('rgt') . ' - ' . $gap . ') ');
            $query->where($this->db->quoteName('lft') . ' >= ' . $base_asset['lft']);

            $this->db->setQuery($query);

            $set_asset_right = $this->db->execute();

            // now shift down lft values by gap for all assets above lft of BwPostman
            $query = $this->db->getQuery(true);
            $query->update($this->db->quoteName('#__assets'));
            $query->set($this->db->quoteName('lft') . ' = (' . $this->db->quoteName('lft') . ' - ' . $gap . ') ');
            $query->where($this->db->quoteName('lft') . ' > ' . $base_asset['lft']);

            $this->db->setQuery($query);

            $set_asset_left = $this->db->execute();

            // next set rgt value of BwPostman and update component rules
            $query = $this->db->getQuery(true);
            $query->update($this->db->quoteName('#__assets'));
            $query->set($this->db->quoteName('rgt') . ' = (' . $this->db->quoteName('lft') . ' + 1)');
            $query->set($this->db->quoteName('title') . ' = ' . $this->db->quote('BwPostman Component'));

            if (isset($com_assets[0]['rules']))
            {
                $query->set($this->db->quoteName('rules') . ' = ' . $this->db->quote($com_assets[0]['rules']));
            }

            $query->where($this->db->quoteName('lft') . ' = ' . $base_asset['lft']);

            $this->db->setQuery($query);

            $set_asset_base = $this->db->execute();

            // Uncomment next line to test rollback (only makes sense, if deleted tables contained data)
            // throw new BwException(Text::_('Test-Exception HealAssets Model'));

            if (!$set_asset_left || !$set_asset_right || !$set_asset_base)
            {
                $message =  Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_ASSET_REPAIR_ERROR');
                $this->logError($message);

                return ['ok' => false, 'message' => $message];
            }
            else
            {
                $message =  Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_ASSET_REPAIR_SUCCESS');
                $this->logInfo($message);

                echo '<p class="text-success">' . $message . '</p><br />';
//                $base_asset['rgt'] = $base_asset['lft'] + 1;
            }
        }
        catch (RuntimeException $exception)
        {
            $message =  Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_ASSET_REPAIR_DATABASE_ERROR');

            BwPostmanHelper::logException($exception, 'MaintenanceModel BE', BwLogger::BW_ERROR, $message);

            return ['ok' => false, 'message' => $message];
        }

        return ['ok' => true, 'message' => ''];
    }

    /**
     * Method to get the base asset of BwPostman. If state exists, catch values from state, else use asset table
     * Base asset is the asset of the component or a specific section.
     *
     * @param   string  $table
     * @param   bool    $onlyHeal
     *
     * @return int|bool|array $base_asset     base asset of BwPostman
     *
     * @throws Exception
     * @since    1.3.0
     */
    protected function getBaseAsset(string $table = 'component', bool $onlyHeal = false): int|bool|array
    {
        $stateAssetsRaw = '';

        if (!in_array($table, $this->assetTargetTables))
        {
            return -1;
        }

        if (!$onlyHeal && $table != 'component')
        {
            // While a neutral restore variant runs, the backup context comes from
            // BwRestoreState; otherwise (installer, GUI wrapper already seeded) from UserState
            $stateAssetsRaw = $this->restoreState !== null
                ? ($this->restoreState->comAssets ?? '')
                : Factory::getApplication()->getUserState('com_bwpostman.maintenance.com_assets', '');
        }

        if (is_array($stateAssetsRaw) && count($stateAssetsRaw) > 0)
        {
            if (str_ends_with($table, 's'))
            {
                $table = substr($table,0, -1);
            }

            $base_asset = $this->extractBaseAssetFromState(['tableNameUC' => $table], $stateAssetsRaw);
        }
        else
        {
            $base_asset = $this->getBaseAssetFromTable($table);
        }

        return $base_asset;
    }

    /**
     * Method to write a new asset at the table asset. Shifts left and right value at existing assets and inserts the new asset.
     *
     * @param array   $table
     * @param bool $showMessage
     *
     * @return array|bool    $base_asset     base asset of BwPostman
     *
     * @throws Exception
     *
     * @since    1.3.0
     */
    public function insertBaseAsset(array $table, bool $showMessage = true): bool|array
    {
        // Get asset rules
        $asset     = $this->getBaseAssetItem($table);
        $com_asset = $this->getBaseAsset();

        if ($asset === false || $com_asset === false)
        {
            $message = Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_INSERT_TABLE_ASSET_ERROR');
            $this->logError($message);

            return false;
        }

        // Provide space for new asset and insert it
        $move_asset_right = $this->shiftRightAssets($com_asset);
        $move_asset_left  = $this->shiftLeftAssets($com_asset);

        if (!$move_asset_left || !$move_asset_right)
        {
            $message = Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_INSERT_TABLE_ASSET_ERROR');
            $this->logError($message);

            return  false;
        }

        if ($table == 'component')
        {
            $rules      = $com_asset['rules'];
            $writeAsset = $this->updateComponentRules($rules);
        }
        else
        {
            $writeAsset = $this->insertAssetToTable($com_asset, $asset);
        }

        if (!$writeAsset)
        {
            $message = Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_INSERT_TABLE_ASSET_ERROR');
            $this->logError($message);

            return false;
        }

        // Get Base Asset
        $base_asset = $this->getAssetFromAssetsTableByName($asset['name']);

        if ($base_asset === false)
        {
            return false;
        }

        $writeTableName = $table['tableNameUC'];

        $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_INSERT_TABLE_ASSET_SUCCESS', $writeTableName);
        $this->logInfo($message);

        if ($showMessage)
        {
            echo '<p class="text-success">' . $message . '</p><br />';
        }

        return $base_asset;
    }

    /**
     * Method to write a new asset at the table asset. Shifts left and right value at existing assets and inserts the new asset.
     *
     * @param string $sectionName
     * @param array  $sectionRules
     *
     * @return bool
     *
     * @since    1.3.0
     */
    public function updateSectionAsset(string $sectionName, array $sectionRules): bool
    {
        $assetName = 'com_bwpostman.' . $sectionName;

        try
        {
            $rules = new Rules($sectionRules);

            $query = $this->db->getQuery(true);

            $query->update($this->db->quoteName('#__assets'));
            $query->set($this->db->quoteName('rules') . ' = ' . $this->db->quote($rules));
            $query->where($this->db->quoteName('name') . ' = ' . $this->db->quote($assetName));

            $this->db->setQuery($query);

            return $this->db->execute();
        }
        catch (RuntimeException $exception)
        {
            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_UPDATE_TABLE_ASSET_DATABASE_ERROR', $sectionName);

            BwPostmanHelper::logException($exception, 'MaintenanceModel BE', BwLogger::BW_ERROR, $message);

            return  false;
        }
    }

    /**
     * Method to update an existing asset at the table asset
     *
     * @param array $asset
     *
     * @return bool
     *
     * @since    1.3.0
     */
    protected function updateBaseAsset(array $asset = []): bool
    {
        if (empty($asset))
        {
            $message =  Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_UPDATE_TABLE_ASSET_ERROR_EMPTY');
            $this->logError($message);

            return false;
        }

        $query = $this->db->getQuery(true);

        $query->update($this->db->quoteName('#__assets'));
        $query->set($this->db->quoteName('rules') . ' = ' . $this->db->quote($asset['rules']));
        $query->where($this->db->quoteName('name') . ' = ' . $this->db->quote($asset['name']));

        try
        {
            $this->db->setQuery($query);

            $update_asset = $this->db->execute();

            if (!$update_asset)
            {
                $message =  Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_UPDATE_TABLE_ASSET_ERROR');
                $this->logError($message);

                return false;
            }
        }
        catch (RuntimeException $exception)
        {
            $message =  Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_UPDATE_TABLE_ASSET_DATABASE_ERROR', $asset['name']);

            BwPostmanHelper::logException($exception, 'MaintenanceModel BE', BwLogger::BW_ERROR, $message);

            return false;
        }

        return  true;
    }

    /**
     * Method to get the current default asset of table or BwPostman, based on section asset (parent)
     *
     * @param array  $sectionAsset
     * @param string $currentSection
     *
     * @return  array   $default_asset  default asset of table or BwPostman
     *
     * @since    1.3.0
     */
    protected function getDefaultAsset(array $sectionAsset, string $currentSection): array
    {
        $default_asset  = $sectionAsset;

        $default_asset['parent_id'] = $sectionAsset['id'];
        $default_asset['id']        = 0;
        $default_asset['lft']       = $sectionAsset['rgt'];
        $default_asset['rgt']       = $default_asset['lft'] + 1;
        $default_asset['level']     = (int) $sectionAsset['level'] + 1;

        $default_asset['rules'] = $this->getOptimizedRules($default_asset['rules'], $currentSection);

        return $default_asset;
    }

    /**
     * Method to get the minimised rules for a dataset
     *
     * @param string $defaultRules
     * @param string $currentSection
     *
     * @return  string   $optimizedRules  optimized rules for a dataset
     *
     * @since    3.0.0
     */
    protected function getOptimizedRules(string $defaultRules, string $currentSection): string
    {
        $optimizedRules = [];
        $allRules       = json_decode($defaultRules, true);
        $allRuleNames   = array_keys($allRules);

        foreach ($allRuleNames as $ruleName)
        {
            if (str_contains($ruleName, $currentSection))
            {
                $optimizedRules[$ruleName] = $allRules[$ruleName];
            }
        }

        return json_encode($optimizedRules);
    }



    /**
     * Method to write the collected assets by loop. Also shifts left and right values by number of inserted assets.
     *
     * @param array $dataset             array of data sets to write
     * @param int   $assetLoopCounter    actual value of general control variable
     * @param array $base_asset          base asset values
     * @param array $mapOldAssetIdsToNew transformation array of asset ids old vs. new
     *
     * @return bool
     *
     * @since    1.3.0
     */
    protected function writeLoopAssets(array $dataset, int $assetLoopCounter, array $base_asset, array &$mapOldAssetIdsToNew): bool
    {
        // Prepare insert data (convert to string, remove last bracket)
        $insert_data = implode(',', $dataset);
        $insert_data = substr($insert_data, 1, (strlen($insert_data) - 2));

        $query = $this->db->getQuery(true);
        $query->insert($this->db->quoteName('#__assets'));
        $query->columns($this->assetColnames);
        $query->values($insert_data);

        try
        {
            $this->db->setQuery($query);

            $this->logDevelopment('Write Loop Assets Query 1: ' . $query);

            $this->db->execute();
        }
        catch (RuntimeException$exception)
        {
            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_SAVE_DATA_ERROR', $dataset) . ': ' . $exception->getMessage();

            BwPostmanHelper::logException($exception, 'MaintenanceModel BE', BwLogger::BW_ERROR, $message);

            return false;
        }

        // calculate number of inserted ids
        $last_id  = $this->db->insertid();
        $num_rows = count($dataset);
        for ($i = 0; $i < $num_rows; $i++)
        {
            $mapOldAssetIdsToNew[$assetLoopCounter - ($num_rows - $i)]['newAssetId'] = $last_id + $i;
        }

        try
        {
            // shift rgt values from all assets since rgt of table asset
            $query = $this->db->getQuery(true);
            $query->update($this->db->quoteName('#__assets'));
            $query->set($this->db->quoteName('rgt') . ' = (' . $this->db->quoteName('rgt') . ' + ' . ($num_rows * 2) . ') ');
            $query->where($this->db->quoteName('rgt') . ' >= ' . $base_asset['rgt']);
            $query->where($this->db->quoteName('name') . ' NOT LIKE ' . $this->db->quote('%' . $base_asset['name'] . '.%'));

            $this->db->setQuery($query);
            $this->db->execute();

            // now shift lft values from all assets above lft of BwPostman
            $query = $this->db->getQuery(true);
            $query->update($this->db->quoteName('#__assets'));
            $query->set($this->db->quoteName('lft') . ' = (' . $this->db->quoteName('lft') . ' + ' . ($num_rows * 2) . ')');
            $query->where($this->db->quoteName('lft') . ' > ' . $base_asset['rgt']);
            $query->where($this->db->quoteName('name') . ' NOT LIKE ' . $this->db->quote('%' . $base_asset['name'] . '.%'));

            $this->db->setQuery($query);
            $this->db->execute();

        }
        catch (RuntimeException $exception)
        {
            $message = Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_ASSET_REPAIR_ERROR') . ': ' . $exception->getMessage();

            BwPostmanHelper::logException($exception, 'MaintenanceModel BE', BwLogger::BW_ERROR, $message);

            return false;
        }

        return  true;
    }

    /**
     * Method to write the collected datasets by loop
     *
     * @param array  $dataset array of data sets to write
     * @param string $table   table name to write in
     *
     * @return bool
     *
     * @since    1.3.0
     */
    protected function writeLoopDatasets(array $dataset, string $table): bool
    {
        try
        {
            // get table column names, may throw runtime exception
            $table_colnames = array_keys($this->db->getTableColumns($table));

            $insert_data = implode(',', $dataset);
            $insert_data = substr($insert_data, 1, (strlen($insert_data) - 2));

            $query = 'INSERT IGNORE INTO ' . $this->db->quoteName($table) . '(' . implode(',',
                    $table_colnames) . ') VALUES (' . $insert_data . ')';

            $this->db->setQuery($query);
            $this->db->execute();
        }
        catch (RuntimeException $exception)
        {
            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_SAVE_DATA_ERROR', $dataset) . ': ' . $exception->getMessage();

            BwPostmanHelper::logException($exception, 'MaintenanceModel BE', BwLogger::BW_ERROR, $message);

            return false;
        }

        return true;
    }

    /**
     * Method to get the maximum value for item loop, depending on processed table
     *
     * @param string $table table name to get value
     *
     * @return  int     $data_loop_max
     *
     * @since    1.3.0
     */
    protected function getDataLoopMax(string $table): int
    {
        return match ($table)
        {
            '#__bwpostman_newsletters', '#__bwpostman_sendmailcontent', '#__bwpostman_sendmailqueue', '#__bwpostman_tc_sendmailcontent', '#__bwpostman_tc_sendmailqueue' => 20,
            '#__bwpostman_subscribers_mailinglists', '#__bwpostman_newsletters_mailinglists', '#__bwpostman_campaigns_mailinglists' => 10000,
            default => 1000,
        };
    }

    /**
     * Method to see if user groups have changed, get new IDs or create new user groups if needed
     *
     * @param   array  $usergroups  user groups from backup file
     *
     * @return int|bool|array $group    array of old_id and new_id or false if no group id has changed. According groups were skipped.
     *
     * @since    1.3.0
     */
    private function getCurrentUserGroups(array $usergroups): int|bool|array
    {
        $groups              = [];
        $defaultJoomlaGroups = [1, 2, 3, 4, 5, 6, 7, 8, 9];

        // first compare current user group names with backed up ones
        foreach ($usergroups as $item)
        {
            $query  = $this->db->getQuery(true);

            $query->select($this->db->quoteName('id'));
            $query->from($this->db->quoteName('#__usergroups'));
            $query->where($this->db->quoteName('title') . ' = ' . $this->db->quote($item['title']));

            try
            {
                $this->db->setQuery($query);

                $result = $this->db->loadAssoc();
            }
            catch (RuntimeException $exception)
            {
                BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

                return -1;
            }

            // user group name not found
            if (!$result)
            {
                // If id of group to restore matches a Joomla default group id we assume these are used
                if (in_array((int)$item['id'], $defaultJoomlaGroups))
                {
                    $result = $item['id'];
                }
                else
                {
                    // insert new user group
                    $userModel = new GroupModel();

                    $data['id']        = 0;
                    $data['title']     = $item['title'];
                    $data['parent_id'] = $groups[$item['parent_id']]['new_id'];
                    $success           = $userModel->save($data);

                    if (!$success)
                    {
                        $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_PROCESS_USERGROUPS_INCOMPLETE', $item['title']);
                        $this->logWarning($message);

                        echo '<p class="text-warning">' . $message . '</p>';

                        continue;
                    }

                    // Get id of newly created user group
                    $query = $this->db->getQuery(true);
                    $query->select($this->db->quoteName('id'));
                    $query->from($this->db->quoteName('#__usergroups'));
                    $query->where($this->db->quoteName('title') . ' = ' . $this->db->quote($item['title']));

                    try
                    {
                        $this->db->setQuery($query);

                        $result = $this->db->loadResult();
                    }
                    catch (RuntimeException $exception)
                    {
                        BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

                        return -1;
                    }
                }

                $groups[$item['id']] = ['old_id' => $item['id'], 'new_id' => $result, 'title' => $item['title']];
            }
            // user group has new ID
            elseif ($result['id'] !== $item['id'])
            {
                // memorise new id
                $groups[$item['id']] = ['old_id' => $item['id'], 'new_id' => $result['id'], 'title' => $item['title']];
            }
        }

        if (count($groups))
        {
            return $groups;
        }
        else
        {
            return false;
        }
    }

    /**
     * Method to rewrite user groups in the assets. Needed, if backup file processed contains other usergroups than currently installed ones.
     * Done to read values, no database action here.
     *
     * @param string $table           component or table name of the assets are to rewrite
     * @param array  $assets          array of the table assets
     * @param array  $groupsToReplace array with old and new ID of changed user groups
     *
     * @return  bool
     *
     * @throws Exception
     *
     * @since    1.3.0
     */
    private function rewriteAssetUserGroups(string $table, array &$assets, array $groupsToReplace): bool
    {
        $modifiedAssets  = $this->restoreState !== null
            ? ($this->restoreState->modifiedAssets ?? [])
            : Factory::getApplication()->getUserState('com_bwpostman.maintenance.modifiedAssets', []);
        $old_ids         = [];

        foreach ($groupsToReplace as $groupToReplace)
        {
            $old_ids[] = $groupToReplace['old_id'];
        }

        // check assets
        $i = 0;

        foreach ($assets as $asset)
        {
            if (key_exists('rules', $asset))
            {
                if (empty($asset['rules']))
                {
                    continue;
                }

                $rules = json_decode($asset['rules'], true);

                if ($rules !== null)
                {
                    // rewrite user groups in rule
                    foreach ($rules as $action => $rule)
                    {
                        $rewrite = false;
                        $ruleNew = [];

                        foreach ($rule as $key => $value)
                        {
                            $found = in_array($key, $old_ids);

                            if ($found !== false)
                            {
                                $rewrite          = true;
                                $newKey           = $groupsToReplace[$key]['new_id'];
                                $ruleNew[$newKey] = $value;
                            }
                            else
                            {
                                $ruleNew[$key] = $value;
                            }
                        }
                        $rules[$action] = $ruleNew;

                        if ($rewrite)
                        {
                            if ($table == 'component')
                            {
                                $assets[$i]['rules'] = json_encode($rules);
                            }
                            else
                            {
                                // update table assets
                                $modifiedAssets[$table][$i]['rules'] = json_encode($rules);

                                if ($this->restoreState !== null)
                                {
                                    $this->restoreState->modifiedAssets = $modifiedAssets;
                                }
                                else
                                {
                                    Factory::getApplication()->setUserState('com_bwpostman.maintenance.modifiedAssets', $modifiedAssets);
                                }
                            }
                        }
                    }
                }
                else
                {
                    $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_REWRITE_USERGROUP_RULE_ERROR',    $asset['rules'], $table);
                    $this->logError($message);

                    return false;
                }

                $i++;
            }
        }

        return  true;
    }

    /**
     * Method to create tmp copies of affected tables. This is a very fast method to use as restore point. If error occurred,
     * only delete current tables and rename tmp names to the original ones. If all went well, delete tmp tables.
     *
     * @throws Exception
     *
     * @return bool
     *
     * @since    1.3.0
     */
    public function createRestorePoint(): bool
    {
        $result = $this->createRestorePointNeutral(new BwRestoreState());

        return $result['ok'];
    }

    /**
     * Neutral variant of createRestorePoint(): no echo, no UserState, no session.
     *
     * @param   BwRestoreState  $state  restore context (unused here, kept for a uniform signature)
     *
     * @return  array{ok: bool, message: string}
     *
     * @since  4.4.0
     */
    public function createRestorePointNeutral(BwRestoreState $state): array
    {
        $tables = $this->getAffectedTables();

        foreach ($tables as $table)
        {
            $tableNameGeneric = $table['tableNameGeneric'];

            // delete eventually remaining temporary tables
            $query = 'DROP TABLE IF EXISTS ' . $this->db->quoteName($tableNameGeneric . '_tmp');

            try
            {
                $this->db->setQuery($query);
                $this->db->execute();
            }
            catch (RuntimeException $exception)
            {
                $message = Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_CREATE_RESTORE_POINT_ERROR');

                BwPostmanHelper::logException($exception, 'MaintenanceModel BE', BwLogger::BW_ERROR, $message);

                return ['ok' => false, 'message' => $message];
            }

            // copy affected tables to temporary tables, structure part
            $query = 'CREATE TABLE ' . $this->db->quoteName($tableNameGeneric . '_tmp') . ' LIKE ' . $this->db->quoteName($tableNameGeneric);

            try
            {
                $this->db->setQuery($query);
                $this->db->execute();
            }
            catch (RuntimeException $exception)
            {
                $message = Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_CREATE_RESTORE_POINT_ERROR');

                BwPostmanHelper::logException($exception, 'MaintenanceModel BE', BwLogger::BW_ERROR, $message);

                return ['ok' => false, 'message' => $message];
            }

            // copy affected tables to temporary tables, data set part
            $query = 'INSERT IGNORE INTO ' . $this->db->quoteName($tableNameGeneric . '_tmp') . ' SELECT * FROM ' . $this->db->quoteName($tableNameGeneric);

            try
            {
                $this->db->setQuery($query);
                $this->db->execute();
            }
            catch (RuntimeException $exception)
            {
                $message = Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_CREATE_RESTORE_POINT_ERROR');

                BwPostmanHelper::logException($exception, 'MaintenanceModel BE', BwLogger::BW_ERROR, $message);

                return ['ok' => false, 'message' => $message];
            }
        }

        return ['ok' => true, 'message' => ''];
    }

    /**
     * Method to restore tmp copies of affected tables. This is a very fast method to use as restore point. If error occurred,
     * only delete current tables and rename tmp names to the original ones. If all went well, delete tmp tables.
     *
     * @throws Exception
     *
     * @return bool|string
     *
     * @since    1.3.0
     */
    public function restoreRestorePoint(): bool|string
    {
        $result = $this->restoreRestorePointNeutral(new BwRestoreState());

        return $result['ok'] ? true : $result['message'];
    }

    /**
     * Neutral variant of restoreRestorePoint(): no echo, no UserState, no session.
     *
     * @param   BwRestoreState  $state  restore context (unused here, kept for a uniform signature)
     *
     * @return  array{ok: bool, message: string}
     *
     * @since  4.4.0
     */
    public function restoreRestorePointNeutral(BwRestoreState $state): array
    {
        $tables      = $this->getAffectedTables(true);

        foreach ($tables as $table)
        {
            $tableToCheck = $table['tableNameDb'];

            if (is_null($tableToCheck)) {
                $tableToCheck = $table['tableNameGeneric'];
            }

            $query = 'SHOW TABLE STATUS WHERE ' . $this->db->quoteName('name') . ' = ' . $this->db->quote($tableToCheck . '_tmp');

            $this->db->setQuery($query);
            $tmpExists = $this->db->loadResult();

            if (!$tmpExists)
            {
                return ['ok' => false, 'message' => Text::sprintf('backup table %s does not exist! Perhaps second restore trial?', $tableToCheck . '_tmp', false)];
            }

            // !!!Do this only, if restore point is valid (temporary table exists!)
            // delete newly created tables
            $query = ('DROP TABLE IF EXISTS ' . $this->db->quoteName($table['tableNameGeneric']));

            try
            {
                $this->db->setQuery($query);
                $this->db->execute();
            }
            catch (RuntimeException $exception)
            {
                $message = Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_RESTORE_RESTORE_POINT_ERROR');

                BwPostmanHelper::logException($exception, 'MaintenanceModel BE', BwLogger::BW_ERROR, $message);

                return ['ok' => false, 'message' => $message];
            }

            // rename temporary tables to real ones
            $query = (
                'RENAME TABLE ' . $this->db->quoteName($table['tableNameGeneric'] . '_tmp') . ' TO ' . $this->db->quoteName($table['tableNameGeneric'])
            );

            try
            {
                $this->db->setQuery($query);
                $this->db->execute();

                // Rollback warning per table, table-specific like the success message
                // (COM_BWPOSTMAN_MAINTENANCE_RESTORE_STORE_SUCCESS). This is the restore
                // error path (rollback), so it logs with BW_ERROR, not BW_INFO.
                $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_POINT_RESTORED_WARNING_TABLE', $table['tableNameGeneric']);
                $this->logError($message);
            }
            catch (RuntimeException $exception)
            {
                $message = Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_RESTORE_RESTORE_POINT_ERROR');

                BwPostmanHelper::logException($exception, 'MaintenanceModel BE', BwLogger::BW_ERROR, $message);

                return ['ok' => false, 'message' => $message];
            }
        }

        return ['ok' => true, 'message' => ''];
    }

    /**
     * Method to delete tmp copies of affected tables. This is a very fast method to use as restore point. If error occurred,
     * only delete current tables and rename tmp names to the original ones. If all went well, delete tmp tables.
     *
     * @return bool|string
     *
     * @throws Exception
     *
     * @since    1.3.0
     */
    public function deleteRestorePoint(): bool|string
    {
        $result = $this->deleteRestorePointNeutral(new BwRestoreState());

        return $result['ok'] ? true : $result['message'];
    }

    /**
     * Neutral variant of deleteRestorePoint(): no echo, no UserState, no session.
     *
     * @param   BwRestoreState  $state  restore context (unused here, kept for a uniform signature)
     *
     * @return  array{ok: bool, message: string}
     *
     * @since  4.4.0
     */
    public function deleteRestorePointNeutral(BwRestoreState $state): array
    {
        $tables = $this->getAffectedTables();

        if (!$tables)
        {
            return ['ok' => false, 'message' => 'getAffectedTables failed'];
        }

            foreach ($tables as $table)
            {
                $query = ('DROP TABLE IF EXISTS ' . $this->db->quoteName($table['tableNameGeneric'] . '_tmp'));

                try
                {
                    $this->db->setQuery($query);
                    $this->db->execute();
                }
                catch (RuntimeException $exception)
                {
                    $message = Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_DELETE_RESTORE_POINT_ERROR') . $exception->getMessage();

                    BwPostmanHelper::logException($exception, 'MaintenanceModel BE', BwLogger::BW_ERROR, $message);

                    return ['ok' => false, 'message' => $message];
                }
            }

        return ['ok' => true, 'message' => ''];
    }

    /**
     * Method to get the affected tables for restore point, but without temporary tables. Affected tables are not only
     * all tables with bwpostman in their name, but also assets and usergroups
     *
     * @param bool $restore are we at restore mode
     *
     * @return  array|bool   $tableNames     array of affected tables
     *
     * @throws Exception
     *
     * @since    1.3.0
     */
    protected function getAffectedTables(bool $restore = false): bool|array
    {
        // get db prefix
        $prefix = $this->db->getPrefix();

        // get all names of installed BwPostman tables
        if ($this->getTableNamesFromDB($restore) === false)
        {
            return  false;
        }

        $tables = [];
        foreach ($this->tableNames as $table)
        {
            $tables[] = $table;
        }

        $table = [];

        $table['tableNameDb']      = $prefix . 'usergroups';
        $table['tableNameGeneric'] = $prefix . 'usergroups';

        $tables[] = $table;

        $table = [];

        $table['tableNameDb']      = $prefix . 'assets';
        $table['tableNameGeneric'] = $prefix . 'assets';

        $tables[] = $table;

        return $tables;
    }

    /**
     * Method to get the asset of a specific table, called base asset
     *
     * @param string $table_name_raw for which table we want to get the base asset
     * @param string $dot            if dot is present, we search for a specific table, else component is meant
     *
     * @return array|bool
     *
     * @since 2.0.0
     */
    private function getTableAssetData(string $table_name_raw, string $dot = '.'): bool|array
    {
        $endString = $dot;

        if ($dot == '.')
        {
            $endString .= '%';
        }

        // raw table names are plural, assets are singular
        $asset_name = '%com_bwpostman.' . substr($table_name_raw, 0, strlen($table_name_raw) - 1) . $endString;

        $query = $this->db->getQuery(true);

        // Get the assets for this table from database
        $query->select('*');
        $query->from($this->db->quoteName('#__assets'));
        $query->where($this->db->quoteName('name') . ' LIKE ' . $this->db->quote($asset_name));

        try
        {
            $this->db->setQuery($query);

            $data = $this->db->loadAssocList();
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }

        return $data;
    }

    /**
     * Method to get the table name with bwpostman prefix
     *
     * @param string $table table name to get value
     *
     * @return  string  $bwpmTableName
     *
     * @since    1.3.0
     *
     * @deprecated since 2.4.0, will be removed in 4.5ff
     * @noinspection PhpUnused
     */
    protected function getBwpmTableName(string $table): string
    {
        $start = strpos($table, '_', 3);

        if ($start === false)
        {
            $message = Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_GET_TABLE_NAME_ERROR');
            $this->logError($message);
        }

        return substr($table, $start + 1);
    }

    /**
     * @param string $tableName table name in format #__bwpostman_… (generic table name)
     *
     * @return string $tableNameRaw without leading and concluding part
     *
     * @since 2.0.0
     */
    private function getRawTableName(string $tableName): string
    {
        return str_replace('#__bwpostman_', '', $tableName);
    }

    /**
     * Method to get all installed BwPostman usergroups by a specific table/section
     *
     * @param string $table in format UC first
     *
     * @return array|bool
     *
     * @since 2.0.0
     */
    private function getBwPostmanUsergroups(string $table): bool|array
    {
        $searchValues = ["'BwPostmanAdmin'", "'BwPostmanManager'", "'BwPostmanPublisher'", "'BwPostmanEditor'"];

        if ($table != 'component')
        {
            $suffixes = ['Admin', 'Publisher', 'Editor'];

            foreach ($suffixes as $suffix)
            {
                $value = 'BwPostman';
                $value .= $table;
                $value .= $suffix;
                $value = $this->db->quote($value);

                $searchValues[] = $value;
            }
        }

        $query = $this->db->getQuery(true);

        $query->select($this->db->quoteName('title'));
        $query->select($this->db->quoteName('id'));
        $query->from($this->db->quoteName('#__usergroups'));
        $query->where($this->db->quoteName('title') . ' IN (' . implode(',', $searchValues) . ')');

        try
        {
            $this->db->setQuery($query);

            $bwpmUserGroups = $this->db->loadAssocList('title');
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }

        return $bwpmUserGroups;
    }

    /**
     * Method to get an array of name, title and rules as asset for a specific section (table or component)
     *
     * @param array $table
     *
     * @return array|bool
     *
     * @throws Exception
     *
     * @since 2.0.0
     */
    private function getBaseAssetItem(array $table): bool|array
    {
        // If state is set, use this
        $stateAssetsRaw = $this->restoreState !== null
            ? ($this->restoreState->comAssets ?? [])
            : Factory::getApplication()->getUserState('com_bwpostman.maintenance.com_assets', []);

        if (is_array($stateAssetsRaw) && count($stateAssetsRaw) > 0)
        {
            $asset = $this->extractBaseAssetFromState($table, $stateAssetsRaw);

            if ($asset !== false)
            {
                return $asset;
            }
        }

        $com_asset = $this->getBaseAsset();

        if ($com_asset === false)
        {
            return  false;
        }

        $rules = $this->sectionRules;
        $asset = [];

        switch ($table['tableNameUC'])
        {
            case 'Campaign':
                $asset['name']  = 'com_bwpostman.campaign';
                $asset['title'] = 'BwPostman Campaigns';
                $asset['rules'] = new Rules($rules);
                break;

            case 'Mailinglist':
                $asset['name']  = 'com_bwpostman.mailinglist';
                $asset['title'] = 'BwPostman Mailinglists';
                $asset['rules'] = new Rules($rules);
                break;

            case 'Newsletter':
                $asset['name']  = 'com_bwpostman.newsletter';
                $asset['title'] = 'BwPostman Newsletters';
                $asset['rules'] = new Rules($rules);
                break;

            case 'Subscriber':
                $asset['name']  = 'com_bwpostman.subscriber';
                $asset['title'] = 'BwPostman Subscribers';
                $asset['rules'] = new Rules($rules);
                break;

            case 'Template':
                $asset['name']  = 'com_bwpostman.template';
                $asset['title'] = 'BwPostman Templates';
                $asset['rules'] = new Rules($rules);
                break;

            case 'component':
            default:
                $asset['name']  = 'com_bwpostman';
                $asset['title'] = 'BwPostman Component';
                $asset['rules'] = $com_asset['rules'];
                break;
        }

        return $asset;
    }

    /**
     * Method to check if column asset_id exists for a specific table
     *
     * @param string $table as generic table name
     *
     * @return bool|int
     *
     * @since 2.0.0
     */
    public function checkForAsset(string $table): bool|int
    {
        $hasAsset = false;

        try
        {
            $columns = $this->db->getTableColumns($table);
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return -1;
        }

        if (array_key_exists('asset_id', $columns))
        {
            $hasAsset = true;
        }

        return $hasAsset;
    }

    /**
     * Method to preset rule values for all predefined bwpostman usergroups for a specific table/section
     *
     * @param array $table
     *
     * @return array|bool $mergedRules
     *
     * @since 2.0.0
     */
    private function presetSectionRules(array $table): bool|array
    {
        $tableName      = substr($table['tableNameRaw'], 0, -1) . '.';
        $tableNameUC    = $table['tableNameUC'];
        $bwpmUserGroups = $this->getBwPostmanUsergroups($tableNameUC);

        if (!$bwpmUserGroups)
        {
            return  false;
        }

        $sectionPublisher = 'BwPostman' . $tableNameUC . 'Publisher';
        $sectionEditor    = 'BwPostman' . $tableNameUC . 'Editor';

        // If there is no real table, component entries will be overridden. This makes it possible to assign rules in one run
        if (key_exists('BwPostmanAdmin', $bwpmUserGroups))
        {
            $rules['bwpm.' . $tableName . 'create'] = [
                $bwpmUserGroups['BwPostmanAdmin']['id'] => true,
            ];
        }

        // Set rules for edit/edit_own
        $tmpRule = [];
        if (key_exists('BwPostmanAdmin', $bwpmUserGroups))
        {
            $tmpRule[$bwpmUserGroups['BwPostmanAdmin']['id']] = true;
        }

        if (key_exists('BwPostmanEditor', $bwpmUserGroups))
        {
            $tmpRule[$bwpmUserGroups['BwPostmanEditor']['id']] = false;
        }

        if (key_exists($sectionEditor, $bwpmUserGroups))
        {
            $tmpRule[$bwpmUserGroups[$sectionEditor]['id']] = false;
        }

        $rules['bwpm.' . $tableName . 'edit'] = $tmpRule;

        if (key_exists('BwPostmanAdmin', $bwpmUserGroups))
        {
            $rules['bwpm.' . $tableName . 'edit.own'] = [
                $bwpmUserGroups['BwPostmanAdmin']['id'] => true,
            ];
        }

        // Set rules for edit_state
        $tmpRule = [];
        if (key_exists('BwPostmanAdmin', $bwpmUserGroups))
        {
            $tmpRule[$bwpmUserGroups['BwPostmanAdmin']['id']] = true;
        }

        if (key_exists('BwPostmanEditor', $bwpmUserGroups))
        {
            $tmpRule[$bwpmUserGroups['BwPostmanEditor']['id']] = false;
        }

        if (key_exists($sectionEditor, $bwpmUserGroups))
        {
            $tmpRule[$bwpmUserGroups[$sectionEditor]['id']] = false;
        }

        $rules['bwpm.' . $tableName . 'edit.state'] = $tmpRule;

        // Set rules for archive
        $tmpRule = [];
        if (key_exists('BwPostmanAdmin', $bwpmUserGroups))
        {
            $tmpRule[$bwpmUserGroups['BwPostmanAdmin']['id']] = true;
        }

        if (key_exists('BwPostmanPublisher', $bwpmUserGroups))
        {
            $tmpRule[$bwpmUserGroups['BwPostmanPublisher']['id']] = false;
        }

        if (key_exists($sectionPublisher, $bwpmUserGroups))
        {
            $tmpRule[$bwpmUserGroups[$sectionPublisher]['id']] = false;
        }

        $rules['bwpm.' . $tableName . 'archive'] = $tmpRule;

        // Set rules for restore
        $tmpRule = [];
        if (key_exists('BwPostmanAdmin', $bwpmUserGroups))
        {
            $tmpRule[$bwpmUserGroups['BwPostmanAdmin']['id']] = true;
        }

        if (key_exists('BwPostmanPublisher', $bwpmUserGroups))
        {
            $tmpRule[$bwpmUserGroups['BwPostmanPublisher']['id']] = false;
        }

        if (key_exists($sectionPublisher, $bwpmUserGroups))
        {
            $tmpRule[$bwpmUserGroups[$sectionPublisher]['id']] = false;
        }

        $rules['bwpm.' . $tableName . 'restore'] = $tmpRule;

        // Set rules for delete
        $tmpRule = [];
        if (key_exists('BwPostmanAdmin', $bwpmUserGroups))
        {
            $tmpRule[$bwpmUserGroups['BwPostmanAdmin']['id']] = true;
        }

        if (key_exists('BwPostmanPublisher', $bwpmUserGroups))
        {
            $tmpRule[$bwpmUserGroups['BwPostmanPublisher']['id']] = false;
        }

        if (key_exists($sectionPublisher, $bwpmUserGroups))
        {
            $tmpRule[$bwpmUserGroups[$sectionPublisher]['id']] = false;
        }

        $rules['bwpm.' . $tableName . 'delete'] = $tmpRule;

        // Set rules for send
        if ($tableNameUC == 'Newsletter')
        {
            $tmpRule = [];
            if (key_exists('BwPostmanAdmin', $bwpmUserGroups))
            {
                $tmpRule[$bwpmUserGroups['BwPostmanAdmin']['id']] = true;
            }
        }

        $rules['bwpm.' . $tableName . 'send'] = $tmpRule;

        // Merge specific rules with predefined (basic) rules
        $mergedRules = [];
        $keys        = array_keys($this->sectionRules);

        foreach ($keys as $key)
        {
            // If predefined rule exists at specific rules, then merge
            if (key_exists($key, $rules))
            {
                $mergedRules[$key] = array_replace($this->sectionRules[$key], $rules[$key]);
            }
            // Else take predefined rule
            else
            {
                $mergedRules[$key] = $this->sectionRules[$key];
            }
        }

        return $mergedRules;
    }

    /**
     * Method to initialise assets for component and sections with predefined basic rules at installation and update of component
     *
     * @param bool $updateComponent
     *
     * @return bool
     *
     * @throws Exception
     *
     * @since 2.0.0
     */
    public function createBaseAssets(bool $updateComponent = false): bool
    {
        if ($this->getTableNamesFromDB() === false)
        {
            return false;
        }

        // Get rules
        if (!$updateComponent)
        {
            if (!$this->initializeComponentAssets())
            {
                return false;
            }
            $rulesJson = $this->componentRules;
        }
        else
        {
            // @ToDo: get component rules from state
            $componentAsset = $this->getBaseAssetItem(['tableNameUC' => 'component']);

            if ($componentAsset === false)
            {
                return false;
            }

            $rulesJson = $componentAsset['rules'];
        }

        $rules = new Rules($rulesJson);

        if (!$this->updateComponentRules($rules))
        {
            return false;
        }

        if (!$this->initializeSectionAssets())
        {
            return false;
        }

        foreach ($this->tableNames as $table)
        {
            $hasAsset = $this->checkForAsset($table['tableNameGeneric']);

            if ($hasAsset === -1)
            {
                return false;
            }

            if ($hasAsset)
            {
                $sectionRules = $this->presetSectionRules($table);

                if ($sectionRules === false)
                {
                    return false;
                }

                $sectionName = substr($table['tableNameRaw'], 0, -1);

                $sectionAssetExists = $this->getAssetFromAssetsTableByName('com_bwpostman.' . $sectionName);

                if ($sectionAssetExists === false)
                {
                    return false;
                }

                if (!is_null($sectionAssetExists))
                {
                    if (!$this->updateSectionAsset($sectionName, $sectionRules))
                    {
                        return false;
                    }
                }
                elseif ($this->insertBaseAsset($table, false) === false)
                {
                    return false;
                }
            }
        }

        return  true;
    }

    /**
     * Method to update component rules
     *
     * @param Rules $rules
     *
     * @return bool
     *
     * @since 2.0.0
     */
    private function updateComponentRules(Rules $rules): bool
    {
        $query = $this->db->getQuery(true);

        $query->update($this->db->quoteName('#__assets'));
        $query->set($this->db->quoteName('rules') . ' = ' . $this->db->quote($rules));
        $query->where($this->db->quoteName('name') . ' = ' . $this->db->quote('com_bwpostman'));

        try
        {
            $this->db->setQuery($query);

            $writeAsset = $this->db->execute();
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }

        return $writeAsset;
    }

    /**
     * Method to initialise asset for component
     * All possible actions for all usergroups BwPostman delivers are set.
     *
     * @return bool
     *
     * @since 2.0.0
     */
    private function initializeComponentAssets(): bool
    {
        $rules = [];

        // Get all BwPostman usergroups
        $bwpmUserGroups = $this->getAllBwpmUserGroups();

        if ($bwpmUserGroups === false)
        {
            return false;
        }

        $joomlaGroups = $this->getJoomlaGroups();

        if ($joomlaGroups === false)
        {
            return false;
        }

        $usedGroups = array_merge($bwpmUserGroups, $joomlaGroups);

        $rules['core.admin'] = [
            $usedGroups['Administrator']['id']    => true,
            $usedGroups['BwPostmanAdmin']['id']   => true,
            $usedGroups['BwPostmanManager']['id'] => false,
        ];

        $rules['core.login.admin'] = [
            $usedGroups['Administrator']['id']  => true,
            $usedGroups['BwPostmanAdmin']['id'] => true,
        ];

        $rules['core.manage'] = [
            $usedGroups['Administrator']['id']  => true,
            $usedGroups['Manager']['id']        => true,
            $usedGroups['BwPostmanAdmin']['id'] => true,
        ];

        $rules['bwpm.create'] = [
            $usedGroups['Administrator']['id']  => true,
            $usedGroups['Manager']['id']        => true,
            $usedGroups['BwPostmanAdmin']['id'] => true,
        ];

        $rules['bwpm.delete'] = [
            $usedGroups['Administrator']['id']                 => true,
            $usedGroups['Manager']['id']                       => true,
            $usedGroups['BwPostmanAdmin']['id']                => true,
            $usedGroups['BwPostmanPublisher']['id']            => false,
            $usedGroups['BwPostmanCampaignPublisher']['id']    => false,
            $usedGroups['BwPostmanMailinglistPublisher']['id'] => false,
            $usedGroups['BwPostmanNewsletterPublisher']['id']  => false,
            $usedGroups['BwPostmanSubscriberPublisher']['id']  => false,
            $usedGroups['BwPostmanTemplatePublisher']['id']    => false,
        ];

        $rules['bwpm.edit'] = [
            $usedGroups['Administrator']['id']              => true,
            $usedGroups['Manager']['id']                    => true,
            $usedGroups['BwPostmanAdmin']['id']             => true,
            $usedGroups['BwPostmanEditor']['id']            => false,
            $usedGroups['BwPostmanCampaignEditor']['id']    => false,
            $usedGroups['BwPostmanMailinglistEditor']['id'] => false,
            $usedGroups['BwPostmanNewsletterEditor']['id']  => false,
            $usedGroups['BwPostmanSubscriberEditor']['id']  => false,
            $usedGroups['BwPostmanTemplateEditor']['id']    => false,
        ];

        $rules['bwpm.edit.own'] = [
            $usedGroups['Administrator']['id']  => true,
            $usedGroups['Manager']['id']        => true,
            $usedGroups['BwPostmanAdmin']['id'] => true,
        ];

        $rules['bwpm.edit.state'] = [
            $usedGroups['Administrator']['id']              => true,
            $usedGroups['Manager']['id']                    => true,
            $usedGroups['BwPostmanAdmin']['id']             => true,
            $usedGroups['BwPostmanEditor']['id']            => false,
            $usedGroups['BwPostmanCampaignEditor']['id']    => false,
            $usedGroups['BwPostmanMailinglistEditor']['id'] => false,
            $usedGroups['BwPostmanNewsletterEditor']['id']  => false,
            $usedGroups['BwPostmanSubscriberEditor']['id']  => false,
            $usedGroups['BwPostmanTemplateEditor']['id']    => false,
        ];

        $rules['bwpm.archive'] = [
            $usedGroups['Administrator']['id']                 => true,
            $usedGroups['Manager']['id']                       => true,
            $usedGroups['BwPostmanAdmin']['id']                => true,
            $usedGroups['BwPostmanPublisher']['id']            => false,
            $usedGroups['BwPostmanCampaignPublisher']['id']    => false,
            $usedGroups['BwPostmanMailinglistPublisher']['id'] => false,
            $usedGroups['BwPostmanNewsletterPublisher']['id']  => false,
            $usedGroups['BwPostmanSubscriberPublisher']['id']  => false,
            $usedGroups['BwPostmanTemplatePublisher']['id']    => false,
        ];

        $rules['bwpm.restore'] = [
            $usedGroups['Administrator']['id']                 => true,
            $usedGroups['Manager']['id']                       => true,
            $usedGroups['BwPostmanAdmin']['id']                => true,
            $usedGroups['BwPostmanPublisher']['id']            => false,
            $usedGroups['BwPostmanCampaignPublisher']['id']    => false,
            $usedGroups['BwPostmanMailinglistPublisher']['id'] => false,
            $usedGroups['BwPostmanNewsletterPublisher']['id']  => false,
            $usedGroups['BwPostmanSubscriberPublisher']['id']  => false,
            $usedGroups['BwPostmanTemplatePublisher']['id']    => false,
        ];

        $rules['bwpm.send'] = [
            $usedGroups['Administrator']['id']             => true,
            $usedGroups['Manager']['id']                   => true,
            $usedGroups['BwPostmanAdmin']['id']            => true,
            $usedGroups['BwPostmanCampaignAdmin']['id']    => false,
            $usedGroups['BwPostmanMailinglistAdmin']['id'] => false,
            $usedGroups['BwPostmanSubscriberAdmin']['id']  => false,
            $usedGroups['BwPostmanTemplateAdmin']['id']    => false,
        ];

        $rules['bwpm.view.archive'] = [
            $usedGroups['Administrator']['id']                 => true,
            $usedGroups['Manager']['id']                       => true,
            $usedGroups['BwPostmanAdmin']['id']                => true,
            $usedGroups['BwPostmanPublisher']['id']            => false,
            $usedGroups['BwPostmanCampaignPublisher']['id']    => false,
            $usedGroups['BwPostmanMailinglistPublisher']['id'] => false,
            $usedGroups['BwPostmanNewsletterPublisher']['id']  => false,
            $usedGroups['BwPostmanSubscriberPublisher']['id']  => false,
            $usedGroups['BwPostmanTemplatePublisher']['id']    => false,
        ];

        $rules['bwpm.view.maintenance'] = [
            $usedGroups['Administrator']['id']             => true,
            $usedGroups['Manager']['id']                   => true,
            $usedGroups['BwPostmanAdmin']['id']            => true,
            $usedGroups['BwPostmanManager']['id']          => false,
            $usedGroups['BwPostmanCampaignAdmin']['id']    => false,
            $usedGroups['BwPostmanMailinglistAdmin']['id'] => false,
            $usedGroups['BwPostmanNewsletterAdmin']['id']  => false,
            $usedGroups['BwPostmanSubscriberAdmin']['id']  => false,
            $usedGroups['BwPostmanTemplateAdmin']['id']    => false,
        ];
/*
        $rules['bwpm.view.manage'] = [
            $usedGroups['Administrator']['id']             => true,
            $usedGroups['Manager']['id']                   => true,
            $usedGroups['BwPostmanPublisher']['id']        => false,
            $usedGroups['BwPostmanAdmin']['id']            => true,
            $usedGroups['BwPostmanPublisher']['id']        => false,
            $usedGroups['BwPostmanCampaignAdmin']['id']    => false,
            $usedGroups['BwPostmanMailinglistAdmin']['id'] => false,
            $usedGroups['BwPostmanNewsletterAdmin']['id']  => false,
            $usedGroups['BwPostmanSubscriberAdmin']['id']  => false,
            $usedGroups['BwPostmanTemplateAdmin']['id']    => false,
        ];
*/
        $rules['bwpm.view.campaign'] = [
            $usedGroups['Administrator']['id']             => true,
            $usedGroups['Manager']['id']                   => true,
            $usedGroups['BwPostmanAdmin']['id']            => true,
            $usedGroups['BwPostmanMailinglistAdmin']['id'] => false,
            $usedGroups['BwPostmanNewsletterAdmin']['id']  => false,
            $usedGroups['BwPostmanSubscriberAdmin']['id']  => false,
            $usedGroups['BwPostmanTemplateAdmin']['id']    => false,
        ];

        $rules['bwpm.view.mailinglist'] = [
            $usedGroups['Administrator']['id']            => true,
            $usedGroups['Manager']['id']                  => true,
            $usedGroups['BwPostmanAdmin']['id']           => true,
            $usedGroups['BwPostmanCampaignAdmin']['id']   => false,
            $usedGroups['BwPostmanNewsletterAdmin']['id'] => false,
            $usedGroups['BwPostmanSubscriberAdmin']['id'] => false,
            $usedGroups['BwPostmanTemplateAdmin']['id']   => false,
        ];

        $rules['bwpm.view.newsletter'] = [
            $usedGroups['Administrator']['id']             => true,
            $usedGroups['Manager']['id']                   => true,
            $usedGroups['BwPostmanAdmin']['id']            => true,
            $usedGroups['BwPostmanCampaignAdmin']['id']    => false,
            $usedGroups['BwPostmanMailinglistAdmin']['id'] => false,
            $usedGroups['BwPostmanSubscriberAdmin']['id']  => false,
            $usedGroups['BwPostmanTemplateAdmin']['id']    => false,
        ];

        $rules['bwpm.view.subscriber'] = [
            $usedGroups['Administrator']['id']             => true,
            $usedGroups['Manager']['id']                   => true,
            $usedGroups['BwPostmanAdmin']['id']            => true,
            $usedGroups['BwPostmanCampaignAdmin']['id']    => false,
            $usedGroups['BwPostmanMailinglistAdmin']['id'] => false,
            $usedGroups['BwPostmanNewsletterAdmin']['id']  => false,
            $usedGroups['BwPostmanTemplateAdmin']['id']    => false,
        ];

        $rules['bwpm.view.template'] = [
            $usedGroups['Administrator']['id']             => true,
            $usedGroups['Manager']['id']                   => true,
            $usedGroups['BwPostmanAdmin']['id']            => true,
            $usedGroups['BwPostmanCampaignAdmin']['id']    => false,
            $usedGroups['BwPostmanMailinglistAdmin']['id'] => false,
            $usedGroups['BwPostmanNewsletterAdmin']['id']  => false,
            $usedGroups['BwPostmanSubscriberAdmin']['id']  => false,
        ];

        $rules['bwpm.admin.campaign'] = [
            $usedGroups['Administrator']['id']              => true,
            $usedGroups['Manager']['id']                    => true,
            $usedGroups['BwPostmanAdmin']['id']             => true,
            $usedGroups['BwPostmanPublisher']['id']         => false,
            $usedGroups['BwPostmanMailinglistAdmin']['id']  => false,
            $usedGroups['BwPostmanNewsletterAdmin']['id']   => false,
            $usedGroups['BwPostmanSubscriberAdmin']['id']   => false,
            $usedGroups['BwPostmanTemplateAdmin']['id']     => false,
            $usedGroups['BwPostmanCampaignPublisher']['id'] => false,
        ];

        $rules['bwpm.admin.mailinglist'] = [
            $usedGroups['Administrator']['id']                 => true,
            $usedGroups['Manager']['id']                       => true,
            $usedGroups['BwPostmanAdmin']['id']                => true,
            $usedGroups['BwPostmanPublisher']['id']            => false,
            $usedGroups['BwPostmanCampaignAdmin']['id']        => false,
            $usedGroups['BwPostmanNewsletterAdmin']['id']      => false,
            $usedGroups['BwPostmanSubscriberAdmin']['id']      => false,
            $usedGroups['BwPostmanTemplateAdmin']['id']        => false,
            $usedGroups['BwPostmanMailinglistPublisher']['id'] => false,
        ];

        $rules['bwpm.admin.newsletter'] = [
            $usedGroups['Administrator']['id']                => true,
            $usedGroups['Manager']['id']                      => true,
            $usedGroups['BwPostmanAdmin']['id']               => true,
            $usedGroups['BwPostmanPublisher']['id']           => false,
            $usedGroups['BwPostmanCampaignAdmin']['id']       => false,
            $usedGroups['BwPostmanMailinglistAdmin']['id']    => false,
            $usedGroups['BwPostmanSubscriberAdmin']['id']     => false,
            $usedGroups['BwPostmanTemplateAdmin']['id']       => false,
            $usedGroups['BwPostmanNewsletterPublisher']['id'] => false,
        ];

        $rules['bwpm.admin.subscriber'] = [
            $usedGroups['Administrator']['id']                => true,
            $usedGroups['Manager']['id']                      => true,
            $usedGroups['BwPostmanPublisher']['id']           => false,
            $usedGroups['BwPostmanAdmin']['id']               => true,
            $usedGroups['BwPostmanCampaignAdmin']['id']       => false,
            $usedGroups['BwPostmanMailinglistAdmin']['id']    => false,
            $usedGroups['BwPostmanNewsletterAdmin']['id']     => false,
            $usedGroups['BwPostmanTemplateAdmin']['id']       => false,
            $usedGroups['BwPostmanSubscriberPublisher']['id'] => false,
        ];

        $rules['bwpm.admin.template'] = [
            $usedGroups['Administrator']['id']              => true,
            $usedGroups['Manager']['id']                    => true,
            $usedGroups['BwPostmanAdmin']['id']             => true,
            $usedGroups['BwPostmanPublisher']['id']         => false,
            $usedGroups['BwPostmanCampaignAdmin']['id']     => false,
            $usedGroups['BwPostmanMailinglistAdmin']['id']  => false,
            $usedGroups['BwPostmanNewsletterAdmin']['id']   => false,
            $usedGroups['BwPostmanSubscriberAdmin']['id']   => false,
            $usedGroups['BwPostmanTemplatePublisher']['id'] => false,
        ];

        $this->componentRules = $rules;

        return true;
    }

    /**
     * Method to initialise assets for all sections/tables over all possible usergroups
     * To prevent warnings at restore, usergroups are reduced to them that are installed
     *
     * @return bool
     *
     * @since 2.0.0
     */
    private function initializeSectionAssets(): bool
    {
        // Set all actions possible in and with sections
        $actions = ['create', 'edit', 'edit.own', 'edit.state', 'archive', 'restore', 'delete', 'send'];

        $rules = $this->componentRules;

        // Get all actions of usergroups which might have to do with BwPostman and which exists at this installation
        $reducedGroupsActions = $this->getReducedSampleRightsArray();

        if ($reducedGroupsActions === false)
        {
            return false;
        }

        foreach ($this->tableNames as $table)
        {
            $hasAsset = $this->checkForAsset($table['tableNameGeneric']);

            if ($hasAsset === -1)
            {
                return false;
            }

            if ($hasAsset)
            {
                $singularTableName = substr($table['tableNameRaw'], 0, -1);

                foreach ($actions as $action)
                {
                    if ($action == 'send' && $singularTableName != 'newsletter')
                    {
                        continue;
                    }

                    if ($action != 'send')
                    {
                        $rules['bwpm.' . $singularTableName . '.' . $action] = $reducedGroupsActions[$action];
                    }
                    else
                    {
                        $rules['bwpm.' . $singularTableName . '.' . $action] = $reducedGroupsActions['newsletter.' . $action];
                    }

                    $BwPmSectionAdmin     = 'BwPostman' . ucfirst($singularTableName) . 'Admin';
                    $BwPmSectionPublisher = 'BwPostman' . ucfirst($singularTableName) . 'Publisher';
                    $BwPmSectionEditor    = 'BwPostman' . ucfirst($singularTableName) . 'Editor';

                    //@ToDo: Set permissions for section groups
                    $rules['bwpm.' . $singularTableName . '.' . $action][$BwPmSectionAdmin] = true;

                    switch ($action)
                    {
                        case 'create':
                        case 'edit.own':
                        case 'send':
                            $rules['bwpm.' . $singularTableName . '.' . $action][$BwPmSectionPublisher] = true;
                            $rules['bwpm.' . $singularTableName . '.' . $action][$BwPmSectionEditor]    = true;
                            break;

                        case 'edit':
                        case 'edit.state':
                            $rules['bwpm.' . $singularTableName . '.' . $action][$BwPmSectionPublisher] = true;
                            $rules['bwpm.' . $singularTableName . '.' . $action][$BwPmSectionEditor]    = false;
                            break;

                        case 'archive':
                        case 'restore':
                        case 'delete':
                            $rules['bwpm.' . $singularTableName . '.' . $action][$BwPmSectionPublisher] = false;
                            $rules['bwpm.' . $singularTableName . '.' . $action][$BwPmSectionEditor]    = false;
                            break;
                    }
                }
            }
        }

        $reducedRules = $this->reduceRightsForInstalledGroups($rules);

        $this->sectionRules = $reducedRules;

        return true;
    }

    /**
     * Method to get all predefined (sample) rules, reduced to installed usergroups
     *
     * @return array|bool
     *
     * @since 2.0.0
     */
    private function getReducedSampleRightsArray(): bool|array
    {
        $bwpmUserGroups = $this->getAllBwpmUserGroups();

        if ($bwpmUserGroups === false)
        {
            return false;
        }

        $joomlaGroups   = $this->getJoomlaGroups();

        if ($joomlaGroups === false)
        {
            return false;
        }

        $usedGroups     = array_merge($bwpmUserGroups, $joomlaGroups);

        $allRightsForInstalledGroups = [];

        // First: Set general rules for all sample BwPostman and basic Joomla! usergroups
        $actions['create'] = [
            'Administrator'             => true,
            'Manager'                   => true,
            'Publisher'                 => true,
            'Editor'                    => true,
            'BwPostmanAdmin'            => true,
            'BwPostmanManager'          => true,
            'BwPostmanPublisher'        => true,
            'BwPostmanEditor'           => true,
            'BwPostmanCampaignAdmin'    => false,
            'BwPostmanMailinglistAdmin' => false,
            'BwPostmanNewsletterAdmin'  => false,
            'BwPostmanSubscriberAdmin'  => false,
            'BwPostmanTemplateAdmin'    => false,
        ];

        $actions['edit'] = [
            'Administrator'             => true,
            'Manager'                   => true,
            'Publisher'                 => true,
            'Editor'                    => true,
            'BwPostmanAdmin'            => true,
            'BwPostmanManager'          => true,
            'BwPostmanPublisher'        => true,
            'BwPostmanEditor'           => false,
            'BwPostmanCampaignAdmin'    => false,
            'BwPostmanMailinglistAdmin' => false,
            'BwPostmanNewsletterAdmin'  => false,
            'BwPostmanSubscriberAdmin'  => false,
            'BwPostmanTemplateAdmin'    => false,
        ];

        $actions['edit.own'] = [
            'Administrator'             => true,
            'Manager'                   => true,
            'Publisher'                 => true,
            'Editor'                    => true,
            'BwPostmanAdmin'            => true,
            'BwPostmanManager'          => true,
            'BwPostmanPublisher'        => true,
            'BwPostmanEditor'           => true,
            'BwPostmanCampaignAdmin'    => false,
            'BwPostmanMailinglistAdmin' => false,
            'BwPostmanNewsletterAdmin'  => false,
            'BwPostmanSubscriberAdmin'  => false,
            'BwPostmanTemplateAdmin'    => false,
        ];

        $actions['edit.state'] = [
            'Administrator'             => true,
            'Manager'                   => true,
            'Publisher'                 => true,
            'Editor'                    => true,
            'BwPostmanAdmin'            => true,
            'BwPostmanManager'          => true,
            'BwPostmanPublisher'        => true,
            'BwPostmanEditor'           => false,
            'BwPostmanCampaignAdmin'    => false,
            'BwPostmanMailinglistAdmin' => false,
            'BwPostmanNewsletterAdmin'  => false,
            'BwPostmanSubscriberAdmin'  => false,
            'BwPostmanTemplateAdmin'    => false,
        ];

        $actions['archive'] = [
            'Administrator'             => true,
            'Manager'                   => true,
            'Publisher'                 => true,
            'Editor'                    => true,
            'BwPostmanAdmin'            => true,
            'BwPostmanManager'          => true,
            'BwPostmanPublisher'        => false,
            'BwPostmanEditor'           => false,
            'BwPostmanCampaignAdmin'    => false,
            'BwPostmanMailinglistAdmin' => false,
            'BwPostmanNewsletterAdmin'  => false,
            'BwPostmanSubscriberAdmin'  => false,
            'BwPostmanTemplateAdmin'    => false,
        ];

        $actions['restore'] = [
            'Administrator'             => true,
            'Manager'                   => true,
            'Publisher'                 => true,
            'Editor'                    => true,
            'BwPostmanAdmin'            => true,
            'BwPostmanManager'          => true,
            'BwPostmanPublisher'        => false,
            'BwPostmanEditor'           => false,
            'BwPostmanCampaignAdmin'    => false,
            'BwPostmanMailinglistAdmin' => false,
            'BwPostmanNewsletterAdmin'  => false,
            'BwPostmanSubscriberAdmin'  => false,
            'BwPostmanTemplateAdmin'    => false,
        ];

        $actions['delete'] = [
            'Administrator'             => true,
            'Manager'                   => true,
            'Publisher'                 => true,
            'Editor'                    => true,
            'BwPostmanAdmin'            => true,
            'BwPostmanManager'          => true,
            'BwPostmanPublisher'        => false,
            'BwPostmanEditor'           => false,
            'BwPostmanCampaignAdmin'    => false,
            'BwPostmanMailinglistAdmin' => false,
            'BwPostmanNewsletterAdmin'  => false,
            'BwPostmanSubscriberAdmin'  => false,
            'BwPostmanTemplateAdmin'    => false,
        ];

        $actions['newsletter.send'] = [
            'Administrator'             => true,
            'Manager'                   => true,
            'Publisher'                 => true,
            'Editor'                    => true,
            'BwPostmanAdmin'            => true,
            'BwPostmanManager'          => true,
            'BwPostmanPublisher'        => true,
            'BwPostmanEditor'           => true,
            'BwPostmanCampaignAdmin'    => false,
            'BwPostmanMailinglistAdmin' => false,
            'BwPostmanNewsletterAdmin'  => true,
            'BwPostmanSubscriberAdmin'  => false,
            'BwPostmanTemplateAdmin'    => false,
        ];

        // Second:; Check if usergroups are installed. If so, take the rule in return array
        // @ToDo: Also remove child groups, if noting changed related to parent
        foreach ($actions as $action => $groupRules)
        {
            if (key_exists('Administrator', $usedGroups))
            {
                $allRightsForInstalledGroups[$action][$usedGroups['Administrator']['title']] = $groupRules['Administrator'];
            }

            if (key_exists('Manager', $usedGroups))
            {
                $allRightsForInstalledGroups[$action][$usedGroups['Manager']['title']] = $groupRules['Manager'];
            }

            if (key_exists('Publisher', $usedGroups))
            {
                $allRightsForInstalledGroups[$action][$usedGroups['Publisher']['title']] = $groupRules['Publisher'];
            }

            if (key_exists('Editor', $usedGroups))
            {
                $allRightsForInstalledGroups[$action][$usedGroups['Editor']['title']] = $groupRules['Editor'];
            }

            if (key_exists('BwPostmanAdmin', $usedGroups))
            {
                $allRightsForInstalledGroups[$action][$usedGroups['BwPostmanAdmin']['title']] = $groupRules['BwPostmanAdmin'];
            }

            if (key_exists('BwPostmanManager', $usedGroups))
            {
                $allRightsForInstalledGroups[$action][$usedGroups['BwPostmanManager']['title']] = $groupRules['BwPostmanManager'];
            }

            if (key_exists('BwPostmanPublisher', $usedGroups))
            {
                $allRightsForInstalledGroups[$action][$usedGroups['BwPostmanPublisher']['title']] = $groupRules['BwPostmanPublisher'];
            }

            if (key_exists('BwPostmanEditor', $usedGroups))
            {
                $allRightsForInstalledGroups[$action][$usedGroups['BwPostmanEditor']['title']] = $groupRules['BwPostmanEditor'];
            }

            if (key_exists('BwPostmanCampaignAdmin', $usedGroups))
            {
                $allRightsForInstalledGroups[$action][$usedGroups['BwPostmanCampaignAdmin']['title']] = $groupRules['BwPostmanCampaignAdmin'];
            }

            if (key_exists('BwPostmanMailinglistAdmin', $usedGroups))
            {
                $allRightsForInstalledGroups[$action][$usedGroups['BwPostmanMailinglistAdmin']['title']] = $groupRules['BwPostmanMailinglistAdmin'];
            }

            if (key_exists('BwPostmanNewsletterAdmin', $usedGroups))
            {
                $allRightsForInstalledGroups[$action][$usedGroups['BwPostmanNewsletterAdmin']['title']] = $groupRules['BwPostmanNewsletterAdmin'];
            }

            if (key_exists('BwPostmanSubscriberAdmin', $usedGroups))
            {
                $allRightsForInstalledGroups[$action][$usedGroups['BwPostmanSubscriberAdmin']['title']] = $groupRules['BwPostmanSubscriberAdmin'];
            }

            if (key_exists('BwPostmanTemplateAdmin', $usedGroups))
            {
                $allRightsForInstalledGroups[$action][$usedGroups['BwPostmanTemplateAdmin']['title']] = $groupRules['BwPostmanTemplateAdmin'];
            }
        }

        $this->usedGroups = $usedGroups;

        return $allRightsForInstalledGroups;
    }

    /**
     * Method to compare rules with that of parent to reduce redundant entries
     *
     * @param array $actionRules
     *
     * @return array $reducedRules
     *
     * @since 2.0.0
     */
    private function reduceRightsForInstalledGroups(array $actionRules): array
    {
        $groups = $this->usedGroups;

        $reducedRules = [];

        foreach ($actionRules as $action => $groupRules)
        {
            $reducedRule = [];
            for ($i = 0; $i < count($groupRules); $i++)
            {
                if (key_exists('Administrator', $groupRules))
                {
                    $reducedRule[$groups['Administrator']['id']] = $groupRules['Administrator'];
                }

                if (key_exists('Manager', $groupRules)
                    && key_exists('Administrator', $groupRules)
                    && $groupRules['Manager'] != $groupRules['Administrator'])
                {
                    $reducedRule[$groups['Manager']['id']] = $groupRules['Manager'];
                }

                if (key_exists('Publisher', $groupRules)
                    && key_exists('Manager', $groupRules)
                    && $groupRules['Publisher'] != $groupRules['Manager'])
                {
                    $reducedRule[$groups['Publisher']['id']] = $groupRules['Publisher'];
                }
                elseif (key_exists('Publisher', $groupRules)
                    && key_exists('Administrator', $groupRules)
                    && $groupRules['Publisher'] != $groupRules['Administrator'])
                {
                    $reducedRule[$groups['Publisher']['id']] = $groupRules['Publisher'];
                }

                if (key_exists('Editor', $groupRules)
                    && key_exists('Publisher', $groupRules)
                    && $groupRules['Editor'] != $groupRules['Manager'])
                {
                    $reducedRule[$groups['Editor']['id']] = $groupRules['Editor'];
                }

                if (key_exists('BwPostmanAdmin', $groupRules))
                {
                    $reducedRule[$groups['BwPostmanAdmin']['id']] = $groupRules['BwPostmanAdmin'];
                }

                if (key_exists('BwPostmanPublisher', $groupRules)
                    && key_exists('BwPostmanAdmin', $groupRules)
                    && $groupRules['BwPostmanPublisher'] != $groupRules['BwPostmanAdmin'])
                {
                    $reducedRule[$groups['BwPostmanPublisher']['id']] = $groupRules['BwPostmanPublisher'];
                }

                if (key_exists('BwPostmanEditor', $groupRules)
                    && key_exists('BwPostmanPublisher', $groupRules)
                    && $groupRules['BwPostmanEditor'] != $groupRules['BwPostmanPublisher'])
                {
                    $reducedRule[$groups['BwPostmanEditor']['id']] = $groupRules['BwPostmanEditor'];
                }

                if (key_exists('BwPostmanCampaignAdmin', $groupRules))
                {
                    $reducedRule[$groups['BwPostmanCampaignAdmin']['id']] = $groupRules['BwPostmanCampaignAdmin'];
                }

                if (key_exists('BwPostmanCampaignPublisher', $groupRules)
                    && key_exists('BwPostmanCampaignAdmin', $groupRules)
                    && $groupRules['BwPostmanCampaignPublisher'] != $groupRules['BwPostmanCampaignAdmin'])
                {
                    $reducedRule[$groups['BwPostmanCampaignPublisher']['id']] = $groupRules['BwPostmanCampaignPublisher'];
                }

                if (key_exists('BwPostmanCampaignEditor', $groupRules)
                    && key_exists('BwPostmanCampaignPublisher', $groupRules)
                    && $groupRules['BwPostmanCampaignEditor'] != $groupRules['BwPostmanCampaignPublisher'])
                {
                    $reducedRule[$groups['BwPostmanCampaignEditor']['id']] = $groupRules['BwPostmanCampaignEditor'];
                }

                if (key_exists('BwPostmanMailinglistAdmin', $groupRules))
                {
                    $reducedRule[$groups['BwPostmanMailinglistAdmin']['id']] = $groupRules['BwPostmanMailinglistAdmin'];
                }

                if (key_exists('BwPostmanMailinglistPublisher', $groupRules)
                    && key_exists('BwPostmanMailinglistAdmin', $groupRules)
                    && $groupRules['BwPostmanMailinglistPublisher'] != $groupRules['BwPostmanMailinglistAdmin'])
                {
                    $reducedRule[$groups['BwPostmanMailinglistPublisher']['id']] = $groupRules['BwPostmanMailinglistPublisher'];
                }

                if (key_exists('BwPostmanMailinglistEditor', $groupRules)
                    && key_exists('BwPostmanMailinglistPublisher', $groupRules)
                    && $groupRules['BwPostmanMailinglistEditor'] != $groupRules['BwPostmanMailinglistPublisher'])
                {
                    $reducedRule[$groups['BwPostmanMailinglistEditor']['id']] = $groupRules['BwPostmanMailinglistEditor'];
                }

                if (key_exists('BwPostmanNewsletterAdmin', $groupRules))
                {
                    $reducedRule[$groups['BwPostmanNewsletterAdmin']['id']] = $groupRules['BwPostmanNewsletterAdmin'];
                }

                if (key_exists('BwPostmanNewsletterPublisher', $groupRules)
                    && key_exists('BwPostmanNewsletterAdmin', $groupRules)
                    && $groupRules['BwPostmanNewsletterPublisher'] != $groupRules['BwPostmanNewsletterAdmin'])
                {
                    $reducedRule[$groups['BwPostmanNewsletterPublisher']['id']] = $groupRules['BwPostmanNewsletterPublisher'];
                }

                if (key_exists('BwPostmanNewsletterEditor', $groupRules)
                    && key_exists('BwPostmanNewsletterPublisher', $groupRules)
                    && $groupRules['BwPostmanNewsletterEditor'] != $groupRules['BwPostmanNewsletterPublisher'])
                {
                    $reducedRule[$groups['BwPostmanNewsletterEditor']['id']] = $groupRules['BwPostmanNewsletterEditor'];
                }

                if (key_exists('BwPostmanSubscriberAdmin', $groupRules))
                {
                    $reducedRule[$groups['BwPostmanSubscriberAdmin']['id']] = $groupRules['BwPostmanSubscriberAdmin'];
                }

                if (key_exists('BwPostmanSubscriberPublisher', $groupRules)
                    && key_exists('BwPostmanSubscriberAdmin', $groupRules)
                    && $groupRules['BwPostmanSubscriberPublisher'] != $groupRules['BwPostmanSubscriberAdmin'])
                {
                    $reducedRule[$groups['BwPostmanSubscriberPublisher']['id']] = $groupRules['BwPostmanSubscriberPublisher'];
                }

                if (key_exists('BwPostmanSubscriberEditor', $groupRules)
                    && key_exists('BwPostmanSubscriberPublisher', $groupRules)
                    && $groupRules['BwPostmanSubscriberEditor'] != $groupRules['BwPostmanSubscriberPublisher'])
                {
                    $reducedRule[$groups['BwPostmanSubscriberEditor']['id']] = $groupRules['BwPostmanSubscriberEditor'];
                }

                if (key_exists('BwPostmanTemplateAdmin', $groupRules))
                {
                    $reducedRule[$groups['BwPostmanTemplateAdmin']['id']] = $groupRules['BwPostmanTemplateAdmin'];
                }

                if (key_exists('BwPostmanTemplatePublisher', $groupRules)
                    && key_exists('BwPostmanTemplateAdmin', $groupRules)
                    && $groupRules['BwPostmanTemplatePublisher'] != $groupRules['BwPostmanTemplateAdmin'])
                {
                    $reducedRule[$groups['BwPostmanTemplatePublisher']['id']] = $groupRules['BwPostmanTemplatePublisher'];
                }

                if (key_exists('BwPostmanTemplateEditor', $groupRules)
                    && key_exists('BwPostmanTemplatePublisher', $groupRules)
                    && $groupRules['BwPostmanTemplateEditor'] != $groupRules['BwPostmanTemplatePublisher'])
                {
                    $reducedRule[$groups['BwPostmanTemplateEditor']['id']] = $groupRules['BwPostmanTemplateEditor'];
                }
            }

            $reducedRules[$action] = $reducedRule;
        }

        return $reducedRules;
    }

    /**
     * Method to provide space for new asset by shifting right value by 2 since parent asset
     * Shift is 2 to provide space for new left and right value
     *
     * @param $com_asset
     *
     * @return bool
     *
     * @since 2.0.0
     */
    private function shiftRightAssets($com_asset): bool
    {
        $query = $this->db->getQuery(true);

        $query->update($this->db->quoteName('#__assets'));
        $query->set($this->db->quoteName('rgt') . ' = (' . $this->db->quoteName('rgt') . ' + 2 ) ');
        $query->where($this->db->quoteName('rgt') . ' >= ' . (int)$com_asset['rgt']);

        try
        {
            $this->db->setQuery($query);

            $move_asset_right = $this->db->execute();
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }

        return $move_asset_right;
    }

    /**
     * Method to provide space for new asset by shifting left value by 2 above parent asset
     * Shift is 2 to provide space for new left and right value
     *
     * @param $com_asset
     *
     * @return bool
     *
     * @since 2.0.0
     */
    private function shiftLeftAssets($com_asset): bool
    {
        $query = $this->db->getQuery(true);

        $query->update($this->db->quoteName('#__assets'));
        $query->set($this->db->quoteName('lft') . ' = (' . $this->db->quoteName('lft') . ' + 2 ) ');
        $query->where($this->db->quoteName('lft') . ' > ' . (int)$com_asset['rgt']);

        try
        {
            $this->db->setQuery($query);

            $move_asset_left = $this->db->execute();
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }

        return $move_asset_left;
    }

    /**
     * Method to insert new asset at space provided by shiftRightAsset() and shiftLeftAsset()
     *
     * @param array $com_asset
     * @param array $asset
     *
     * @return bool
     *
     * @since 2.0.0
     */
    private function insertAssetToTable(array $com_asset, array $asset): bool
    {
        $query = $this->db->getQuery(true);

        $query->insert($this->db->quoteName('#__assets'));

        $query->columns(
            [
                $this->db->quoteName('id'),
                $this->db->quoteName('parent_id'),
                $this->db->quoteName('lft'),
                $this->db->quoteName('rgt'),
                $this->db->quoteName('level'),
                $this->db->quoteName('name'),
                $this->db->quoteName('title'),
                $this->db->quoteName('rules')
            ]
        );
        $query->values(
            $this->db->quote(0) . ',' .
            $this->db->quote($com_asset['id']) . ',' .
            $this->db->quote((int) $com_asset['rgt']) . ',' .
            $this->db->quote((int) $com_asset['rgt'] + 1) . ',' .
            $this->db->quote((int) $com_asset['level'] + 1) . ',' .
            $this->db->quote($asset['name']) . ',' .
            $this->db->quote($asset['title']) . ',' .
            $this->db->quote($asset['rules'])
        );

        try
        {
            $this->db->setQuery($query);

            $insert_asset = $this->db->execute();
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }

        return $insert_asset;
    }

    /**
     * Get complete asset from assets table by asset name
     *
     * @param   string  $assetName
     *
     * @return bool|array|null
     *
     * @since 2.0.0
     */
    private function getAssetFromAssetsTableByName(string $assetName): bool|array|null
    {
        $query = $this->db->getQuery(true);

        $query->select('*');
        $query->from($this->db->quoteName('#__assets'));
        $query->where($this->db->quoteName('name') . ' = ' . $this->db->quote($assetName));

        try
        {
            $this->db->setQuery($query);

            $base_asset = $this->db->loadAssoc();
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }

        return $base_asset;
    }

    /**
     * Extracts base asset from provided array. Used for getting asset from state array.
     *
     * @param array $table
     * @param array $stateAssetsRaw
     *
     * @return mixed array|bool
     *
     * @since 2.0.0
     */
    protected function extractBaseAssetFromState(array $table, array $stateAssetsRaw): mixed
    {
        $assetName = 'com_bwpostman';

        if ($table['tableNameUC'] != 'component')
        {
            $assetName .= '.' . strtolower($table['tableNameUC']);
        }

        foreach ($stateAssetsRaw as $asset)
        {
            if (key_exists('name', $asset) && $asset['name'] == $assetName)
            {
                return $asset;
            }
        }

        return true;
    }

    /**
     * Method to get section asset from table by provided raw table name. Also, usable for component asset
     *
     * @param string $table
     *
     * @return mixed array|bool
     *
     * @since 2.0.0
     */
    protected function getBaseAssetFromTable(string $table): mixed
    {
        $searchValue = 'com_bwpostman';

        if ($table != 'component')
        {
            $searchValue .= '.' . substr($table, 0, -1);
        }

        $query = $this->db->getQuery(true);

        $query->select('*');
        $query->from($this->db->quoteName('#__assets'));
        $query->where($this->db->quoteName('name') . ' = ' . $this->db->quote($searchValue));

        try
        {
            $this->db->setQuery($query);

            $base_asset = $this->db->loadAssoc();
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }

        return $base_asset;
    }

    /**
     * Method to get asset title for a specific table (hard coded)
     *
     * @param   array|string  $table
     *
     * @return string
     *
     * @since 2,0.0
     */
    protected function getAssetTitle(array|string $table): string
    {
        $switchValue = $table;

        if (is_array($table))
        {
            $switchValue = $table['tableNameGeneric'];
        }

        switch ($switchValue)
        {
            case '#__bwpostman_campaigns':
            case '#__bwpostman_mailinglists':
            case '#__bwpostman_templates':
            default:
                $title = 'title';
                break;
            case '#__bwpostman_newsletters':
                $title = 'subject';
                break;
            case '#__bwpostman_subscribers':
                $title = 'name';
                break;
        }

        return $title;
    }

    /**
     * Method to get all BwPostman usergroups, which are used at sections with assets
     *
     * @return array|bool
     *
     * @since 2.0.0
     */
    private function getAllBwpmUserGroups(): bool|array
    {
        $bwpmUserGroups = [];

        foreach ($this->tableNames as $table)
        {
            $hasAsset = $this->checkForAsset($table['tableNameGeneric']);

            if ($hasAsset === -1)
            {
                return false;
            }

            if ($hasAsset)
            {
                $bwpmTableGroups = $this->getBwPostmanUsergroups($table['tableNameUC']);

                if ($bwpmTableGroups === false)
                {
                    return false;
                }

                $bwpmUserGroups = array_merge($bwpmTableGroups, $bwpmUserGroups);
            }
        }

        return $bwpmUserGroups;
    }

    /**
     * Method to get all Joomla! usergroups that might be used at BwPostman
     *
     * @return array|bool
     *
     * @since 2.0.0
     */
    private function getJoomlaGroups(): bool|array
    {
        $searchValues = [7, 6, 5, 4];

        $query = $this->db->getQuery(true);

        $query->select($this->db->quoteName('title'));
        $query->select($this->db->quoteName('id'));
        $query->from($this->db->quoteName('#__usergroups'));
        $query->where($this->db->quoteName('id') . ' IN (' . implode(',', $searchValues) . ')');

        try
        {
            $this->db->setQuery($query);

            $joomlaGroups = $this->db->loadAssocList('title');
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }

        return $joomlaGroups;
    }

    /**
     * Method to get all assets of BwPostman to save
     *
     * @return array|mixed
     *
     * @since 2.4.0
     */
    protected function getAllBwPostmanAssetsToSave(): mixed
    {
        $query = $this->db->getQuery(true);

        // Get the assets for component from database
        $query->select('*');
        $query->from($this->db->quoteName('#__assets'));
        $query->where($this->db->quoteName('name') . ' = ' . $this->db->quote('com_bwpostman'));

        try
        {
            $this->db->setQuery($query);

            $assets = $this->db->loadAssocList();
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }

        return $assets;
    }

    /**
     * Method to get all ids and asset_ids of a table with assets of BwPostman
     *
     * @param string $tableNameGeneric
     *
     * @return array|bool
     *
     * @since 2.4.0
     *
     */
    private function getItemAssetList(string $tableNameGeneric): bool|array
    {
        $query = $this->db->getQuery(true);
        $query->select('id');
        $query->select('asset_id');
        $query->from($this->db->quoteName($tableNameGeneric));

        try
        {
            $this->db->setQuery($query);

            $items = $this->db->loadObjectList();
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }

        return $items;
    }

    /**
     * Method to check if an asset_id exists at assets table
     *
     * @param int $assetId
     *
     * @return bool|int
     *
     * @since 2.4.0
     *
     */
    private function checkAssetIdExists(int $assetId): bool|int
    {
        $query = $this->db->getQuery(true);
        $query->select('id');
        $query->from($this->db->quoteName('#__assets'));
        $query->where($this->db->quoteName('id') . ' = ' . $assetId);

        try
        {
            $this->db->setQuery($query);

            $res = $this->db->loadResult();
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return -1;
        }

        if ($res === $assetId)
        {
            return true;
        }

        return false;
    }

    /**
     * Method to get all Items of a table of BwPostman, which have asset_id = 0. This is the indicator that an asset is needed
     * but not present at asset table.
     *
     * @param int $assetId
     * @param string  $assetName
     *
     * @return bool|int
     *
     * @since 2.4.0
     *
     */
    private function checkAssetNameFits(int $assetId, string $assetName): bool|int
    {
        $query = $this->db->getQuery(true);
        $query->select('name');
        $query->from($this->db->quoteName('#__assets'));
        $query->where($this->db->quoteName('id') . ' = ' . $assetId);

        try
        {
            $this->db->setQuery($query);

            $res = $this->db->loadResult();
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return -1;
        }

        if ($res === $assetName)
        {
            return true;
        }

        return false;
    }

    /**
     * Method to get an asset id by an asset name. If the name exists returns the asset id, else false
     *
     * @param string $assetName
     *
     * @return int|bool
     *
     * @since 2.4.0
     *
     */
    private function getAssetIdByAssetName(string $assetName): bool|int
    {
        $query = $this->db->getQuery(true);
        $query->select('id');
        $query->from($this->db->quoteName('#__assets'));
        $query->where($this->db->quoteName('name') . ' = ' . $this->db->quote($assetName));

        try
        {
            $this->db->setQuery($query);

            $assetId = (int) $this->db->loadResult();
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return -1;
        }

        return $assetId;
    }

    /**
     * Method to update the asset ids at a specific table of BwPostman
     *
     * @param string $tableNameGeneric
     * @param array  $assetIdsByName itemId|assetId
     *
     * @return bool
     *
     * @since 2.4.0
     *
     */
    private function healAssetsAtItemsTable(string $tableNameGeneric, array $assetIdsByName): bool
    {
        // @ToDo: Here a simple foreach loop is used because it is expected, that there are less entries at the array. Perhaps
        // a more speed-friendly version with a bunch of updates at the same time is needed
        foreach ($assetIdsByName as $id => $assetId)
        {
            $query = $this->db->getQuery(true);
            $query->update($this->db->quoteName($tableNameGeneric));
            $query->set($this->db->quoteName('asset_id') . ' = ' . $this->db->quote($assetId));
            $query->where($this->db->quoteName('id') . ' = ' . $this->db->quote($id));

            try
            {
                $this->db->setQuery($query);
                $this->db->execute();
            }
            catch (RuntimeException $exception)
            {
                BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

                return false;
            }
        }
        return true;
    }

    /**
     * Method to get all items (complete as assoc arrays) of a table of BwPostman, which have asset_id = 0. This is the indicator that an asset is needed
     * but not present at asset table. The ids of items with asset_id = 0 are known
     *
     * @param string $tableNameGeneric
     * @param array  $itemIds
     *
     * @return array|bool   list of assoc arrays of complete item data
     *
     * @since 2.4.0
     *
     */
    private function getCompleteItemsWithoutAssetId(string $tableNameGeneric, array $itemIds): bool|array
    {
        $query = $this->db->getQuery(true);
        $query->select('*');
        $query->from($this->db->quoteName($tableNameGeneric));
        $query->where($this->db->quoteName('id') . ' IN (' . implode(',', $itemIds) . ')');

        try
        {
            $this->db->setQuery($query);

            $items = $this->db->loadAssocList();
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }

        return $items;
    }

    /**
     * Method to prepare collected values (array) to a string used by insert query for multiple inserts
     *
     * @param array  $default_asset asset that holds current preset for new asset
     * @param array  $item
     * @param string $title
     *
     * @return string
     *
     * @since 2.0.0
     */
    private function writeInsertStringFromCurrentItem(array &$default_asset, array $item, string $title): string
    {
        $curr_asset          = $default_asset;
        $curr_asset['lft']   = $default_asset['lft'];
        $curr_asset['rgt']   = $default_asset['rgt'];
        $curr_asset['name']  = $default_asset['name'] . '.' . $item['id'];
        $curr_asset['title'] = $this->db->escape($item[$title]);

        $default_asset['lft'] += 2;
        $default_asset['rgt'] += 2;

        $dataset = '(';

        foreach ($this->assetColnames as $colName)
        {
            $dataset .= "'" . $curr_asset[$colName] . "',";
        }

        return substr($dataset, 0, -1) . ')';
    }

    /**
     * Method to quote the values of an array for use as strings with database
     *
     * @param array $arrayData
     *
     * @return array
     *
     * @since 2.0.0
     */
    private function dbQuoteArray(array $arrayData): array
    {

        return array_map(function ($v) {
            return $this->db->quote($v);
        }, $arrayData);
    }

    /**
     * Method to loop over given items without assets, prepare the insert query sting and write the query.
     * To prevent memory overflow or runtime exceptions, there is a (conservatively hard coded) max value for one insert task.
     * Also, there is a mapping created to hold the newly created asset ids to update items. Remember: asset_id was 0 at item,
     * now there is an asset_id which the item should know about
     *
     * @param array $itemsWithoutAsset
     * @param array $table
     *
     * @return array|bool
     *
     * @throws exception
     *
     * @since 2.0.0
     */
    private function insertAssets(array $itemsWithoutAsset, array $table): bool|array
    {
        $sectionAsset = $this->getBaseAsset($table['tableNameRaw'], true);

        if ($sectionAsset === false)
        {
            return  false;
        }

        if (!is_array($sectionAsset) || !key_exists('rules', $sectionAsset))
        {
            $sectionAsset = $this->insertBaseAsset($table);
        }

        if ($sectionAsset === false)
        {
            return false;
        }

        $default_asset = $this->getDefaultAsset($sectionAsset, strtolower($table['tableNameUC']));
        $title         = $this->getAssetTitle($table['tableNameGeneric']);

        $assetLoopCounter = 0;
        $asset_loop       = 0;
        $asset_loop_max   = 200;
        $asset_max        = count($itemsWithoutAsset);

        $mapOldAssetIdsToNew = [];

        $this->assetColnames = array_keys($this->db->getTableColumns('#__assets'));

        // Collect assets data sets
        foreach ($itemsWithoutAsset as $item)
        {
            $asset_loop++;

            $mapOldAssetIdsToNew[$assetLoopCounter]['ItemId'] = $item['id'];

            $dataset[] = $this->writeInsertStringFromCurrentItem($default_asset, $item, $title);

            $assetLoopCounter++;

            // if asset loop max is reached or last data set, insert into table
            if (($asset_loop == $asset_loop_max) || ($assetLoopCounter == $asset_max))
            {
                // write collected assets to table
                if (!$this->writeLoopAssets($dataset, $assetLoopCounter, $sectionAsset, $mapOldAssetIdsToNew))
                {
                    return false;
                }

                //reset loop values
                $asset_loop = 0;
                $dataset    = [];
            }
        }

        return $mapOldAssetIdsToNew;
    }

    /**
     * Method to write items with newly created asset_ids
     * This method could be used for newly created items (e.g. at installation) as well as while restoring tables
     *
     * @param array         $itemsWithoutAsset
     * @param string        $tableNameGeneric
     * @param   bool|array  $mapOldAssetIdsToNew
     *
     * @return bool
     *
     * @since 2.0.0
     *
     */
    private function insertItems(array $itemsWithoutAsset, string $tableNameGeneric, bool|array $mapOldAssetIdsToNew): bool
    {
        /*
         * Import item data (can't use table bind/store, because we have IDs and Joomla sets mode to update,
         * if ID is set, but in empty tables there is nothing to update)
         */
        $max_count        = ini_get('max_execution_time');
        $assetLoopCounter = 0;
        $count            = 0;
        $data_loop_max    = $this->getDataLoopMax($tableNameGeneric);
        $data_max         = count($itemsWithoutAsset);

        if ($count++ == $data_max)
        {
            $count = 0;
            ini_set('max_execution_time', ini_get('max_execution_time'));
        }

        // If there are data sets
        if ($data_max)
        {
            $dataset   = [];
            $data_loop = 0;

            // … insert data sets…
            foreach ($itemsWithoutAsset as $item)
            {
                $data_loop++;

                // update asset_id
                for ($i = 0; $i < count($mapOldAssetIdsToNew); $i++)
                {
                    $itemIdentified = in_array($item['id'], $mapOldAssetIdsToNew[$i]);
                    if ($itemIdentified !== false)
                    {
                        $item['asset_id'] = (int) $mapOldAssetIdsToNew[$i]['newAssetId'];
                        break;
                    }
                }

                if ($count++ == $max_count)
                {
                    $count = 0;
                    ini_set('max_execution_time', ini_get('max_execution_time'));
                }

                // collect data sets until loop max
                $values = $this->dbQuoteArray($item);

                $dataset[] = '(' . implode(',', $values) . ')';
                $assetLoopCounter++;

                // if data loop max is reached or last data set, insert into table
                if (($data_loop == $data_loop_max) || ($assetLoopCounter == $data_max))
                {
                    // write collected data sets to table
                    if (!$this->writeLoopDatasets($dataset, $tableNameGeneric))
                    {
                        return false;
                    }

                    // reset loop values
                    $data_loop = 0;
                    $dataset   = [];
                }
            } // end foreach table items
        } // endif data sets exists

        return true;
    }

    /**
     * Method to delete a specific BwPostman table
     *
     * @param string $table
     *
     * @return bool
     *
     * @since 2.0.0
     *
     */
    protected function deleteBwPostmanTable(string $table): bool
    {
        try
        {
            $drop_table = $this->db->dropTable($table);

            if (!$drop_table)
            {
                $message =  Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_DROP_TABLE_ERROR', $table);
                $this->logError($message);

                return false;
            }
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }
        $message =  Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_DROP_TABLE_SUCCESS', $table);
        $this->logInfo($message);

        echo '<p class="text-success">' . $message . '</p>';

        return  true;
    }

    /**
     * Method to create a specific BwPostman table anew.
     * Used while restoring tables from backup. The create query comes from backup file, because we have to meet
     * BwPostman/table version appropriate to saved tables. After restoring a check of tables is automatically done by
     * BwPostman to ensure tables now meet installed BwPostman version.
     *
     * @param string $table         table to create
     * @param array  $tablesQueries query used for creation
     *
     * @return    bool|string bool on success, string with error message on failure
     *
     * @throws Exception
     *
     * @since 2.0.0
     *
     */
    protected function createBwPostmanTableAnew(string $table, array $tablesQueries): bool|string
    {
        if ($table != 'component')
        {
//            $tablePrefix   = $this->db->getPrefix();
            $query         = str_replace("\n", '', $tablesQueries[$table]['queries']);

            $tableProps = new stdClass();

            $this->getCharset($query, $tableProps);
            $this->getCollation($query, $tableProps);
            $mainPartCollation = substr($tableProps->collation, 0, strpos($tableProps->collation, '_'));

            if ($tableProps->charset !== $mainPartCollation)
            {
                // Replace columns collation
                $search   = 'COLLATE ' . $mainPartCollation;
                $replace  = 'COLLATE ' . $tableProps->charset;
                $newQuery1 = str_replace($search, $replace, $query);

                // Replace columns collation
                $search    = 'COLLATE=' . $mainPartCollation;
                $replace   = 'COLLATE=' . $tableProps->charset;
                $newQuery2 = str_replace($search, $replace, $newQuery1);

                $query    = $newQuery2;
            }

            try
            {
                $this->db->setQuery($query);

                $create_table = $this->db->execute();

                if (!$create_table)
                {
                    $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_CREATE_TABLE_ERROR', $table);
                    $this->logError($message);
                }
            }
            catch (RuntimeException $exception)
            {
                BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

                return $exception->getMessage();
            }

            $message =  Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_CREATE_TABLE_SUCCESS', $table);
            $this->logInfo($message);

            echo '<p class="text-success">' . $message . '</p>';
        }

        return true;
    }

    /**
     * Method to prepare asset dataset for write to asset table
     * Rewrite parent_id, lft and rgt, reset id to 0 to be able to insert
     *
     * @param array   $asset               asset to prepare
     * @param array   $asset_transform     array to hold map for item id, old asset id and newly created asset id
     *                                     item id is already written, old asset id is entered here
     * @param int $s                   control counter
     * @param array   $base_asset          base asset to get parent id
     * @param int $asset_siblings      variable to memorize current values for rgt and lft
     *
     * @return string
     *
     * @since 2.0.0
     */
    protected function prepareAssetValues(array $asset, array &$asset_transform, int $s, array $base_asset, int &$asset_siblings): string
    {
        $values = [];

        foreach ($asset as $k => $v)
        {
            // rewrite parent_id, lft and rgt
            switch ($k)
            {
                case 'id':
                    $asset_transform[$s]['old'] = $v;
                    $values['id']               = 0;
                    break;
                case 'parent_id':
                    $values['parent_id'] = $base_asset['id'];
                    break;
                case 'lft':
                    $values['lft'] = $asset_siblings++;
                    break;
                case 'rgt':
                    $values['rgt'] = $asset_siblings++;
                    break;
                default:
                    $values[$k] = $this->db->quote($v);
                    break;
            }
        }

        return '(' . implode(',', $values) . ')';
    }

    /**
     * Method to get the table data of a BwPostman table for saving
     *
     * @param string $tableName the name of the table to save
     *
     * @return array|bool false on failure
     *
     * @since 2.4.0
     */
    private function getTableDataToSave(string $tableName): bool|array
    {
        $query = $this->db->getQuery(true);

        // Get the data from table
        $query->select('*');
        $query->from($this->db->quoteName($tableName));

        try
        {
            $this->db->setQuery($query);

            $data = $this->db->loadAssocList();
        }
        catch (RuntimeException $exception)
        {
            BwPostmanHelper::logException($exception, 'MaintenanceModel BE');

            return false;
        }

        return $data;
    }

    /**
     * @param string   $query
     * @param stdClass $table
     *
     * @return void
     *
     * @since 3.1.3
     */
    private function getCharset(string $query, stdClass $table): void
    {
        $start1 = stripos($query, 'DEFAULT CHARSET');

        if ($start1 !== false)
        {
            $start2         = strpos($query, '=', $start1);
            $stop           = stripos($query, ' ', $start2);
            $length         = $stop - $start2;
            $table->charset = substr($query, $start2, $length);
            $table->charset = str_replace('=', '', $table->charset);
        }
    }

    /**
     * @param string   $query
     * @param stdClass $table
     *
     * @return void
     *
     * @since 3.1.3
     */
    private function getCollation(string $query, stdClass $table): void
    {
        $start = strripos($query, 'COLLATE');

        if ($start !== false)
        {
            $table->collation = substr($query, $start + 8);
            $table->collation = str_replace(';', '', $table->collation);
        }
    }

    /**
     * Method to get the differences between column properties of needed tables and installed tables
     * - Check for needed key to exist
     * - Check for installed value to be same as needed value
     *
     * @param array $neededColumn
     * @param array $installedColumn
     *
     * @return array
     *
     * @since 4.2.5
     */
    protected function getColumnDiff(array $neededColumn, array $installedColumn): array
    {
        $diffArray = [];

        foreach ($neededColumn as $key => $value)
        {
            if (!array_key_exists($key, $installedColumn))
            {
                $diffArray[$key] = $value;
                continue;
            }

            // Compare types with the integer display width normalized away: MySQL 8
            // does not store display widths (int(11) is stored as int), so without
            // this the comparison diffs on every integer column on every run
            if ($key === 'Type')
            {
                $value = $this->normalizeColumnType((string) $value);
                $installedColumn[$key] = $this->normalizeColumnType((string) $installedColumn[$key]);
            }

            if ($installedColumn[$key] !== $value)
            {
                $diffArray[$key] = $value;
            }
        }
        return $diffArray;
    }

    /**
     * Normalize a column type for comparison: strip the display width of INTEGER
     * types only (tinyint, smallint, mediumint, int, bigint), because MySQL 8 no
     * longer stores integer display widths while the install SQL still declares
     * them (int(11)). Lengths and precisions of all other types (varchar, char,
     * decimal, ...) are kept untouched, so a real length drift still diffs.
     *
     * @param   string  $type  The column type as read from the source
     *
     * @return  string  The normalized type
     *
     * @since   4.4.0
     */
    protected function normalizeColumnType(string $type): string
    {
        if (preg_match('/^(tinyint|smallint|mediumint|int|bigint)\(\d+\)/i', trim($type), $matches))
        {
            return $matches[1] . substr($type, strlen($matches[0]));
        }

        return $type;
    }

    /**
     * Normalize a column default value to its canonical raw form.
     *
     * The server type is read from the database driver at runtime ('mysql' or
     * 'mariadb'). A SQL NULL default maps to null (SHOW FULL COLUMNS renders it as
     * the string 'NULL' on both server families). Quoted values are unwrapped one
     * quoting level on BOTH sides: the needed side comes from SQL literal text
     * (install file / XML), the installed side from the server, and MySQL 8
     * reports even numeric defaults quoted ('0') while MariaDB reports them raw.
     * Non-literal defaults (e.g. CURRENT_TIMESTAMP) pass through untouched. A
     * quoted empty default '' becomes the empty string while a drifted
     * six-apostrophe default '''''' becomes the two-apostrophe value '' —
     * a drifted default and an empty default never collapse to the same value.
     *
     * @param   mixed  $default        The default value as read from the source
     * @param   bool   $fromSqlLiteral True when the value comes from a SQL literal
     *                                 (install file / XML), false for server values
     *
     * @return  string|null  The normalized default, null for a SQL NULL default
     *
     * @since   4.4.0
     */
    protected function normalizeColumnDefault(mixed $default, bool $fromSqlLiteral = false): ?string
    {
        if ($default === null)
        {
            return null;
        }

        $value      = (string) $default;
        $serverType = $this->db->getServerType();

        // SHOW FULL COLUMNS renders a SQL NULL default as the string 'NULL' on both families
        if (strtoupper($value) === 'NULL')
        {
            return null;
        }

        $isQuotedLiteral = strlen($value) >= 2 && $value[0] === "'" && substr($value, -1) === "'";

        // Unwrap one quoting level on both sides; the $isQuotedLiteral guard keeps
        // non-literal defaults (e.g. CURRENT_TIMESTAMP) untouched
        if ($isQuotedLiteral)
        {
            $inner = substr($value, 1, -1);

            // MariaDB doubles apostrophes inside literals, MySQL may backslash-escape them
            $value = $serverType === 'mariadb'
                ? str_replace("''", "'", $inner)
                : str_replace(["\\'", "''"], "'", $inner);
        }

        return $value;
    }

    /**
     * Method to get a buffer file
     * @param   CMSApplicationInterface|null  $app
     *
     * @return array  Buffer file name, file pointer resource
     *
     * @throws BwException
     *
     * @since 4.4.0
     */
    private function getBufferFile(?CMSApplicationInterface $app): array
    {
        $tmp_file = $app->getConfig()->get('tmp_path') . '/bwpostman_restore.tmp';
        $fp       = fopen($tmp_file, 'w+');

        if ($fp === false)
        { // File cannot be opened
            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_OPEN_TMPFILE_ERROR', $tmp_file);
            $this->logError($message);

            throw new BwException($message, 10199);
        }

        // empty buffer file
        if (ftruncate($fp, 0) === false)
        { // File cannot be truncated
            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_TRUNCATE_TMPFILE_ERROR', $tmp_file);
            $this->logError($message);

            throw new BwException($message, 10199);
        }

        return [$tmp_file, $fp];
    }

    /**
     * Method to extract the installation query from import and writes it to a buffer array
     * If the prefix is different from the current one, adjust it
     *
     * @param   object  $tmp_table
     *
     * @return string
     *
     * @since 4.4.0
     */
    private function extractInstallQuery(object $tmp_table): string
    {
        $current_prefix = $this->db->getPrefix();
        $import_prefix  = null;

        // Safely access nested XML properties
        $query = '';
        if (isset($tmp_table->table_structure->install_query->query)) {
            $query = (string) $tmp_table->table_structure->install_query->query;
        }

        // Robust Prefix recognition with regex
        if (!empty($query) && preg_match('/CREATE TABLE `([a-zA-Z0-9_]+)bwpostman/', $query, $matches))
        {
            $import_prefix = $matches[1];
        }

        if ($import_prefix !== null && $import_prefix !== $current_prefix)
        {
            $query = str_replace($import_prefix, $current_prefix, $query);
        }

        return $query;

        $memoryConsumption = memory_get_usage(true) / (1024.0 * 1024.0);
        $message =  sprintf('Memory consumption while parsing at loop with query: %01.3f MB', $memoryConsumption);
        $this->logDevelopment($message);

        return $query;
    }

    /**
     * Method to extract table assets from import
     *
     * @param   object  $tmp_table table to extract assets from
     *
     * @return array   Modified list of rewritten table data
     *
     * @since 4.4.0
     */
    private function extractTableAssets(object $tmp_table): array
    {
        $extracted_items = [];
        $imported_items  = isset($tmp_table->table_assets) ? (array) $tmp_table->table_assets : [];

        if (key_exists('dataset', $imported_items))
        {
            if (is_array($imported_items['dataset']))
            {
                foreach ($imported_items['dataset'] as $item)
                {
                    $single_asset = [];
                    $properties   = get_object_vars($item);

                    foreach ($properties as $key => $value)
                    {
                        $single_asset[$key] = (string) $value;
                    }

                    $extracted_items[] = $single_asset;
                }
            }
            else
            {
                $extracted_items[] = get_object_vars($imported_items['dataset']);
            }
        }

        $items_to_write = $extracted_items;

        unset($extracted_items);

        $memoryConsumption = memory_get_usage(true) / (1024.0 * 1024.0);
        $message =  sprintf('Memory consumption while parsing at loop with assets: %01.3f MB', $memoryConsumption);
        $this->logDevelopment($message);

        return $items_to_write;
    }

    /**
     * Method to extract table data from import
     * Cannot directly use get_object_vars() because this returns empty objects on empty values, not empty array fields
     *
     * @param   object  $tmp_table
     *
     * @return array Extracted table data
     *
     * @since 4.4.0
     */
    private function extractTableData(object $tmp_table): array
    {
        $extracted_items = [];
        $imported_items = isset($tmp_table->table_data) ? (array) $tmp_table->table_data : [];
        unset($tmp_table);

        if (key_exists('dataset', $imported_items))
        {
            if (is_array($imported_items['dataset']))
            {
                foreach ($imported_items['dataset'] as $item)
                {
                    $single_item = [];
                    $properties  = get_object_vars($item);

                    foreach ($properties as $key => $value)
                    {
                        $single_item[$key] = (string) $value;
                    }

                    $extracted_items[] = $single_item;
                }
            }
            else
            {
                $single_item = [];
                $properties  = get_object_vars($imported_items['dataset']);

                foreach ($properties as $key => $value)
                {
                    $single_item[$key] = (string) $value;
                }

                $extracted_items[] = $single_item;
            }
        }

        $items_to_write = $extracted_items;

        $memoryConsumption = memory_get_usage(true) / (1024.0 * 1024.0);
        $message           = sprintf('Memory consumption while parsing at loop with data sets: %01.3f MB',
            $memoryConsumption);
        $this->logDevelopment($message);

        unset($extracted_items);

        return $items_to_write;
    }

    /**
     * Method to write table data to a buffer file
     * @param   mixed  $i
     * @param   array  $table_names
     * @param   array  $w_table
     * @param   mixed  $fp
     * @param   mixed  $tmp_file
     *
     * @return void
     *
     * @throws BwException
     *
     * @since 4.4.0
     */
    private function writeTableDataToBufferFile(
        mixed $i,
        array $table_names,
        array $w_table,
        mixed $fp,
        mixed $tmp_file
    ): void

    {
        $write_data = '';

        if ($i === 0)
        {
            $write_data .= 'a:' . count($table_names) . ':{';
        }

        // Safely get table name, use generic name if not available
        $table_name = isset($table_names[$i]) && is_string($table_names[$i]) ? $table_names[$i] : 'unknown_' . $i;
        $write_data .= 's:' . strlen($table_name) . ':"' . $table_name . '";';
        $write_data .= serialize($w_table);
        unset($w_table);

        if ($i === (count($table_names) - 1))
        {
            $write_data .= '}';
        }

        if (false === fwrite($fp, $write_data))
        {
            $message = Text::sprintf('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_WRITE_TMPFILE_ERROR', $tmp_file);
            $this->logError($message);

            throw new BwException($message, 1016);
        }

        $memoryConsumption = memory_get_usage(true) / (1024.0 * 1024.0);
        $tableNameForLog = isset($table_names[$i]) && is_string($table_names[$i]) ? $table_names[$i] : 'unknown_' . $i;
        $message           = sprintf('Memory consumption while parsing of table %s: %01.3f MB', $tableNameForLog,
            $memoryConsumption);
        $this->logDevelopment($message);
    }

    /**
     * Method to write the asset data into the table data to be able to use model->save(…)
     *
     * @param   array  $w_table
     *
     * @return array  $w_table
     *
     * @since 4.4.0
     */
    private function mergeAssetsInTableData(array $w_table): array
    {
        return $w_table;
    }

    /**
     * Method to check the validity of the XML file against the DTD
     *
     * @param           $xmlString
     *
     * @return array
     *
     * @throws BwException
     *
     * @since 4.4.0
     */
    private function checkDTDValidity($xmlString): array
    {
        // Remove existing XML declaration if present to avoid duplication
        $xmlString = preg_replace('/^<\?xml.*?\?>\s*/', '', $xmlString);

        // Enhance XML string with DOCTYPE and XML declaration
        $xmlWithDtd = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<!DOCTYPE mysqldump SYSTEM "' .
            Uri::root() . 'media/com_bwpostman/dtd/bwpostman_backup.dtd">' . PHP_EOL . $xmlString;

        // Do validity check
        libxml_use_internal_errors(true);
        $dom    = new DOMDocument();
        $dom->loadXML($xmlWithDtd);
        $errors = libxml_get_errors();
        libxml_use_internal_errors(false);
        libxml_clear_errors();

        return $errors;
    }
}
