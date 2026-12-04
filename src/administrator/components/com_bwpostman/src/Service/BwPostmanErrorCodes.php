<?php
/**
 * BwPostman component
 *
 * Central error code definitions for BwPostman.
 *
 * @version %%version_number%%
 * @package BwPostman-Administrator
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

use BoldtWebservice\Component\BwPostman\Administrator\Exception\BwPostmanRestoreException;
use BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwException;
use Throwable;

/**
 * Central error code definitions for BwPostman.
 *
 * CLI EXIT CODES (for shell scripts/Cron):
 * - 0: Success
 * - 1: Functional error (restore failed, validation failed, etc.)
 * - 254: Initialization error (component not available, model not loadable)
 * - 255: Fatal error (unexpected exceptions, missing dependencies)
 *
 * INTERNAL ERROR CODES (for logging and support):
 * - 1000-1099: Parse/Validation errors
 * - 1100-1199: Check/Verification errors
 * - 1200-1299: Restore errors
 * - 1300-1399: System/Infrastructure errors
 * - 1400-1499: Backup errors
 *
 * Usage pattern:
 * - Throw BwException with internal code: throw new BwException($message, BwPostmanErrorCodes::ERROR_RESTORE_NO_TABLES);
 * - CLI commands return exit code based on error category, not the internal code
 * - GUI displays: internal code + localized message for support reference
 *
 * @since   4.4.0
 */
final class BwPostmanErrorCodes
{
    // =========================================================================
    // CLI EXIT CODES (for shell scripts, Cron jobs)
    // These are the ONLY values returned as process exit codes
    // =========================================================================

    /**
     * Success - operation completed without errors
     *
     * @var int
     * @since 4.4.0
     */
    public const EXIT_SUCCESS = 0;

    /**
     * Functional error - operation failed due to business logic/validation
     * Example: file not found, invalid data, restore aborted
     *
     * @var int
     * @since 4.4.0
     */
    public const EXIT_FUNCTIONAL_ERROR = 1;

    /**
     * Initialization error - component or model could not be loaded
     * Example: com_bwpostman not installed, MVCFactory unavailable
     *
     * @var int
     * @since 4.4.0
     */
    public const EXIT_INIT_ERROR = 254;

    /**
     * Fatal error - unexpected exceptions, missing critical dependencies
     *
     * @var int
     * @since 4.4.0
     */
    public const EXIT_FATAL_ERROR = 255;

    // =========================================================================
    // INTERNAL ERROR CODES: Parse/Validation (1000-1099)
    // =========================================================================

    /**
     * Backup file contains no tables
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_RESTORE_NO_TABLES = 1010;

    /**
     * Error parsing backup file
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_PARSE_TABLES_FAILED = 1011;

    /**
     * Error in outputGeneralInformation
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_OUTPUT_GENERALS_FAILED = 1012;

    /**
     * XML parsing error in BwXmlParserService
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_XML_PARSING_FAILED = 1013;

    /**
     * XML structure validation error
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_XML_VALIDATION_FAILED = 1014;

    /**
     * Error checking table names
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_CHECK_TABLE_NAMES = 1015;

    /**
     * Error checking table columns
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_CHECK_TABLE_COLUMNS = 1016;

    // =========================================================================
    // INTERNAL ERROR CODES: Check/Verification (1100-1199)
    // =========================================================================

    /**
     * Error checking asset IDs
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_CHECK_ASSET_IDS = 1101;

    /**
     * Error checking user IDs in subscriber table
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_CHECK_USER_IDS = 1110;

    // =========================================================================
    // INTERNAL ERROR CODES: Restore (1200-1299)
    // =========================================================================

    /**
     * Error healing asset user groups
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_HEAL_ASSET_USERGROUPS = 1201;

    /**
     * Error deleting sub assets
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_DELETE_SUB_ASSETS = 1202;

    /**
     * Error healing assets table
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_HEAL_ASSETS_TABLE = 1203;

    /**
     * Error recreating BwPostman tables
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_RECREATE_TABLES = 1204;

    /**
     * Error rewriting table data
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_REWRITE_TABLES = 1205;

    // =========================================================================
    // INTERNAL ERROR CODES: System/Infrastructure (1300-1399)
    // =========================================================================

    /**
     * Error creating restore point
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_CREATE_RESTORE_POINT = 1360;

    /**
     * Error deleting restore point
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_DELETE_RESTORE_POINT = 1370;

    // =========================================================================
    // INTERNAL ERROR CODES: Backup (1400-1499)
    // =========================================================================

    /**
     * Error creating backup - file write failed
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_BACKUP_WRITE_FAILED = 1400;

    /**
     * Error creating backup - compression failed
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_BACKUP_COMPRESSION_FAILED = 1401;

    /**
     * Error creating backup - XML structure validation failed
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_BACKUP_VALIDATION_STRUCTURE_FAILED = 1402;

    /**
     * Error creating backup - plausibility validation failed
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_BACKUP_VALIDATION_PLAUSIBILITY_FAILED = 1403;

    /**
     * Error creating backup - error marker found in backup file
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_BACKUP_VALIDATION_MARKER_FOUND = 1404;

    /**
     * Error creating backup - XML declaration missing
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_BACKUP_VALIDATION_XML_DECLARATION_MISSING = 1405;

    // =========================================================================
    // INTERNAL ERROR CODES: CLI-specific (2000-2099)
    // =========================================================================

    /**
     * CLI filename is empty
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_CLI_FILENAME_EMPTY = 2001;

    /**
     * CLI filename is invalid (path traversal detected)
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_CLI_FILENAME_INVALID = 2002;

    /**
     * CLI backup file not found
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_CLI_FILE_NOT_FOUND = 2003;

    /**
     * CLI restore not yet implemented
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_CLI_RESTORE_NOT_IMPLEMENTED = 2004;

    /**
     * CLI: Joomla version check failed (console group requires 5.1+)
     *
     * @var int
     * @since 4.4.0
     */
    public const ERROR_CLI_JOOMLA_VERSION_UNSUPPORTED = 2005;

    // =========================================================================
    // ERROR CODE TO EXIT CODE MAPPING
    // =========================================================================

    /**
     * Map internal error codes to CLI exit codes
     *
     * @param int $internalCode The internal error code
     *
     * @return int The CLI exit code
     *
     * @since 4.4.0
     */
    public static function toExitCode(int $internalCode): int
    {
        // CLI-specific errors (2000+) and functional errors (1000-1999) → EXIT_FUNCTIONAL_ERROR
        if ($internalCode >= 1000 && $internalCode < 3000)
        {
            return self::EXIT_FUNCTIONAL_ERROR;
        }

        // Unknown codes default to functional error
        return self::EXIT_FUNCTIONAL_ERROR;
    }

    /**
     * Map a thrown exception to a CLI exit code.
     *
     * Expected domain errors (BwPostmanRestoreException 3100-3199, BwException
     * with internal codes 1000-2999) map to EXIT_FUNCTIONAL_ERROR. Everything
     * else maps to EXIT_FATAL_ERROR, because an unhandled throwable would land
     * at the process as exit code 1 (Joomla console maps 0 to 1), so the driver
     * must catch fatal cases itself and return 255 explicitly.
     *
     * @param   Throwable  $throwable  The thrown exception
     *
     * @return  int  The CLI exit code
     *
     * @since   4.4.0
     */
    public static function toExitCodeForThrowable(Throwable $throwable): int
    {
        if ($throwable instanceof BwPostmanRestoreException)
        {
            return self::EXIT_FUNCTIONAL_ERROR;
        }

        if ($throwable instanceof BwException)
        {
            $code = $throwable->getCode();

            // 10199 is thrown by MaintenanceModel::getBufferFile() when the temp
            // buffer file cannot be opened/truncated. It lies OUTSIDE the
            // 1000-2999 range but is a functional error, so it maps to
            // EXIT_FUNCTIONAL_ERROR. The thrown code itself is NOT changed.
            if (($code >= 1000 && $code < 3000) || $code === 10199 || ($code >= 3100 && $code <= 3199))
            {
                return self::EXIT_FUNCTIONAL_ERROR;
            }
        }

        return self::EXIT_FATAL_ERROR;
    }

    // =========================================================================
    // ERROR CODE TO LOCALIZED MESSAGE
    // =========================================================================

    /**
     * Get the language key for an error code
     *
     * @param int $code The error code
     *
     * @return string The language key
     *
     * @since 4.4.0
     */
    public static function getLanguageKey(int $code): string
    {
        return match ($code) {
            // Parse/Validation errors
            self::ERROR_RESTORE_NO_TABLES => 'COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_NO_TABLES_ERROR',
            self::ERROR_PARSE_TABLES_FAILED => 'COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_PARSE_ERROR',
            self::ERROR_OUTPUT_GENERALS_FAILED => 'COM_BWPOSTMAN_MAINTENANCE_RESTORE_GENERALS_ERROR',
            self::ERROR_XML_PARSING_FAILED => 'COM_BWPOSTMAN_MAINTENANCE_RESTORE_XML_PARSE_ERROR',
            self::ERROR_XML_VALIDATION_FAILED => 'COM_BWPOSTMAN_MAINTENANCE_RESTORE_XML_VALIDATE_ERROR',
            self::ERROR_CHECK_TABLE_NAMES => 'COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_CHECK_NAMES_ERROR',
            self::ERROR_CHECK_TABLE_COLUMNS => 'COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_CHECK_COLS_ERROR',
            
            // Check/Verification errors
            self::ERROR_CHECK_ASSET_IDS => 'COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_ASSETS_WARN',
            self::ERROR_CHECK_USER_IDS => 'COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_USER_ID_WARN',
            
            // Restore errors
            self::ERROR_HEAL_ASSET_USERGROUPS => 'COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_PROCESS_USERGROUPS_GENERAL_ERROR',
            self::ERROR_DELETE_SUB_ASSETS => 'COM_BWPOSTMAN_MAINTENANCE_RESTORE_ASSET_DELETE_ERROR',
            self::ERROR_HEAL_ASSETS_TABLE => 'COM_BWPOSTMAN_MAINTENANCE_RESTORE_ASSET_REPAIR_ERROR',
            self::ERROR_RECREATE_TABLES => 'COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_CREATE_ANEW_TABLE_ERROR',
            self::ERROR_REWRITE_TABLES => 'COM_BWPOSTMAN_MAINTENANCE_RESTORE_REWRITE_TABLE_ERROR',
            
            // System errors
            self::ERROR_CREATE_RESTORE_POINT => 'COM_BWPOSTMAN_MAINTENANCE_RESTORE_CREATE_RESTORE_POINT_ERROR',
            self::ERROR_DELETE_RESTORE_POINT => 'COM_BWPOSTMAN_MAINTENANCE_RESTORE_DELETE_RESTORE_POINT_ERROR',
            
            // Backup errors
            self::ERROR_BACKUP_WRITE_FAILED => 'COM_BWPOSTMAN_MAINTENANCE_BACKUP_WRITE_ERROR',
            self::ERROR_BACKUP_COMPRESSION_FAILED => 'COM_BWPOSTMAN_MAINTENANCE_BACKUP_COMPRESSION_ERROR',
            self::ERROR_BACKUP_VALIDATION_STRUCTURE_FAILED => 'COM_BWPOSTMAN_MAINTENANCE_BACKUP_VALIDATION_STRUCTURE_ERROR',
            self::ERROR_BACKUP_VALIDATION_PLAUSIBILITY_FAILED => 'COM_BWPOSTMAN_MAINTENANCE_BACKUP_VALIDATION_PLAUSIBILITY_ERROR',
            self::ERROR_BACKUP_VALIDATION_MARKER_FOUND => 'COM_BWPOSTMAN_MAINTENANCE_BACKUP_VALIDATION_MARKER_ERROR',
            self::ERROR_BACKUP_VALIDATION_XML_DECLARATION_MISSING => 'COM_BWPOSTMAN_MAINTENANCE_BACKUP_VALIDATION_XML_DECLARATION_ERROR',
            
            // CLI-specific errors
            self::ERROR_CLI_FILENAME_EMPTY => 'COM_BWPOSTMAN_CLI_BACKUP_RESTORE_ERR_FILENAME_EMPTY',
            self::ERROR_CLI_FILENAME_INVALID => 'COM_BWPOSTMAN_CLI_BACKUP_RESTORE_ERR_FILENAME_INVALID',
            self::ERROR_CLI_FILE_NOT_FOUND => 'COM_BWPOSTMAN_CLI_BACKUP_RESTORE_ERR_FILE_NOT_FOUND',
            self::ERROR_CLI_RESTORE_NOT_IMPLEMENTED => 'COM_BWPOSTMAN_CLI_BACKUP_RESTORE_NOT_IMPLEMENTED',
            self::ERROR_CLI_JOOMLA_VERSION_UNSUPPORTED => 'COM_BWPOSTMAN_CLI_JOOMLA_VERSION_UNSUPPORTED',
            
            default => 'COM_BWPOSTMAN_ERROR_UNKNOWN',
        };
    }

    // =========================================================================
    // FORMATTED ERROR MESSAGE FOR OUTPUT
    // =========================================================================

    /**
     * Format an error message with code and localized text
     *
     * @param int    $code       The error code
     * @param string $customMsg  Optional custom message to prepend
     *
     * @return string Formatted error message: "[Code] Message"
     *
     * @since 4.4.0
     */
    public static function formatError(int $code, string $customMsg = ''): string
    {
        $langKey = self::getLanguageKey($code);
        $message = $customMsg !== '' ? $customMsg . ' ' : '';
        
        // If we have a language key, use it; otherwise use the custom message
        if ($langKey !== 'COM_BWPOSTMAN_ERROR_UNKNOWN' || $customMsg !== '')
        {
            return sprintf('[%d] %s%s', $code, $message, $langKey);
        }
        
        return sprintf('[%d] %s', $code, $customMsg);
    }
}
