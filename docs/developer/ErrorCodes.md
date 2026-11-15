# BwPostman Error Codes Documentation

## Overview

BwPostman uses a centralized error code system to provide clear, unambiguous error reporting for both CLI and GUI operations. This document describes the error code hierarchy and provides a reference for all defined error codes.

---

## Error Code Hierarchy

### CLI Exit Codes (for shell scripts and Cron jobs)

These are the **only** values returned as process exit codes and are intentionally kept simple for scripting purposes:

| Exit Code | Name | Description | Use Case |
|-----------|------|-------------|----------|
| 0 | `EXIT_SUCCESS` | Operation completed successfully | Normal operation |
| 1 | `EXIT_FUNCTIONAL_ERROR` | Functional error - business logic or validation failed | File not found, invalid data, restore aborted |
| 254 | `EXIT_INIT_ERROR` | Initialization error - component or dependencies missing | Component not installed, MVCFactory unavailable |
| 255 | `EXIT_FATAL_ERROR` | Fatal error - unexpected exceptions | Missing critical dependencies, runtime exceptions |

**Important:** CLI commands **always** return one of these four exit codes, regardless of the internal error code.

### Internal Error Codes (for logging and support)

Internal error codes provide detailed information for debugging and support. They are **never** returned as process exit codes.

#### Code Ranges:

| Range | Category | Description |
|-------|----------|-------------|
| 1000-1099 | Parse/Validation | Errors during XML parsing and data validation |
| 1100-1199 | Check/Verification | Errors during pre-restore checks |
| 1200-1299 | Restore | Errors during table restore operations |
| 1300-1399 | System/Infrastructure | Errors in system-level operations (restore points, assets) |
| 1400-1499 | Backup | Errors during backup creation |
| 2000-2099 | CLI-specific | Errors specific to CLI command execution |

---

## Error Code Reference

### Parse/Validation Errors (1000-1099)

| Code | Constant | CLI Exit | Description | Language Key |
|------|----------|----------|-------------|--------------|
| 1010 | `ERROR_RESTORE_NO_TABLES` | 1 | Backup file contains no tables | `COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_NO_TABLES_ERROR` |
| 1011 | `ERROR_PARSE_TABLES_FAILED` | 1 | Error parsing backup file | `COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_PARSE_ERROR` |
| 1012 | `ERROR_OUTPUT_GENERALS_FAILED` | 1 | Error processing general data | `COM_BWPOSTMAN_MAINTENANCE_RESTORE_GENERALS_ERROR` |
| 1013 | `ERROR_XML_PARSING_FAILED` | 1 | XML parsing error in BwXmlParserService | `COM_BWPOSTMAN_MAINTENANCE_RESTORE_XML_PARSE_ERROR` |
| 1014 | `ERROR_XML_VALIDATION_FAILED` | 1 | XML structure validation error | `COM_BWPOSTMAN_MAINTENANCE_RESTORE_XML_VALIDATE_ERROR` |
| 1015 | `ERROR_CHECK_TABLE_NAMES` | 1 | Error checking table names | `COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_CHECK_NAMES_ERROR` |
| 1016 | `ERROR_CHECK_TABLE_COLUMNS` | 1 | Error checking table columns | `COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_CHECK_COLS_ERROR` |

### Check/Verification Errors (1100-1199)

| Code | Constant | CLI Exit | Description | Language Key |
|------|----------|----------|-------------|--------------|
| 1101 | `ERROR_CHECK_ASSET_IDS` | 1 | Error checking asset IDs | `COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_ASSETS_WARN` |
| 1110 | `ERROR_CHECK_USER_IDS` | 1 | Error checking user IDs in subscriber table | `COM_BWPOSTMAN_MAINTENANCE_CHECK_TABLES_USER_ID_WARN` |

### Restore Errors (1200-1299)

| Code | Constant | CLI Exit | Description | Language Key |
|------|----------|----------|-------------|--------------|
| 1201 | `ERROR_HEAL_ASSET_USERGROUPS` | 1 | Error healing asset user groups | `COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_PROCESS_USERGROUPS_GENERAL_ERROR` |
| 1202 | `ERROR_DELETE_SUB_ASSETS` | 1 | Error deleting sub assets | `COM_BWPOSTMAN_MAINTENANCE_RESTORE_ASSET_DELETE_ERROR` |
| 1203 | `ERROR_HEAL_ASSETS_TABLE` | 1 | Error healing assets table | `COM_BWPOSTMAN_MAINTENANCE_RESTORE_ASSET_REPAIR_ERROR` |
| 1204 | `ERROR_RECREATE_TABLES` | 1 | Error recreating BwPostman tables | `COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_CREATE_ANEW_TABLE_ERROR` |
| 1205 | `ERROR_REWRITE_TABLES` | 1 | Error rewriting table data | `COM_BWPOSTMAN_MAINTENANCE_RESTORE_REWRITE_TABLE_ERROR` |

### System/Infrastructure Errors (1300-1399)

| Code | Constant | CLI Exit | Description | Language Key |
|------|----------|----------|-------------|--------------|
| 1360 | `ERROR_CREATE_RESTORE_POINT` | 1 | Error creating restore point | `COM_BWPOSTMAN_MAINTENANCE_RESTORE_CREATE_RESTORE_POINT_ERROR` |
| 1370 | `ERROR_DELETE_RESTORE_POINT` | 1 | Error deleting restore point | `COM_BWPOSTMAN_MAINTENANCE_RESTORE_DELETE_RESTORE_POINT_ERROR` |

### Backup Errors (1400-1499)

| Code | Constant | CLI Exit | Description | Language Key |
|------|----------|----------|-------------|--------------|
| 1400 | `ERROR_BACKUP_WRITE_FAILED` | 1 | Error creating backup - file write failed | `COM_BWPOSTMAN_MAINTENANCE_BACKUP_WRITE_ERROR` |
| 1401 | `ERROR_BACKUP_COMPRESSION_FAILED` | 1 | Error creating backup - compression failed | `COM_BWPOSTMAN_MAINTENANCE_BACKUP_COMPRESSION_ERROR` |

### CLI-specific Errors (2000-2099)

| Code | Constant | CLI Exit | Description | Language Key |
|------|----------|----------|-------------|--------------|
| 2001 | `ERROR_CLI_FILENAME_EMPTY` | 1 | CLI filename is empty | `COM_BWPOSTMAN_CLI_BACKUP_RESTORE_ERR_FILENAME_EMPTY` |
| 2002 | `ERROR_CLI_FILENAME_INVALID` | 1 | CLI filename is invalid (path traversal) | `COM_BWPOSTMAN_CLI_BACKUP_RESTORE_ERR_FILENAME_INVALID` |
| 2003 | `ERROR_CLI_FILE_NOT_FOUND` | 1 | CLI backup file not found | `COM_BWPOSTMAN_CLI_BACKUP_RESTORE_ERR_FILE_NOT_FOUND` |
| 2004 | `ERROR_CLI_RESTORE_NOT_IMPLEMENTED` | 1 | CLI restore not yet implemented | `COM_BWPOSTMAN_CLI_BACKUP_RESTORE_NOT_IMPLEMENTED` |
| 2005 | `ERROR_CLI_JOOMLA_VERSION_UNSUPPORTED` | 1 | Joomla version < 5.1 (console group not available) | `COM_BWPOSTMAN_CLI_JOOMLA_VERSION_UNSUPPORTED` |

---

## Usage Guidelines

### For Developers

#### Throwing Exceptions with Error Codes

```php
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwPostmanErrorCodes;
use BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwException;

throw new BwException(
    Text::_('COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_NO_TABLES_ERROR'),
    BwPostmanErrorCodes::ERROR_RESTORE_NO_TABLES
);
```

#### CLI Commands: Returning Exit Codes

```php
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwPostmanErrorCodes;

public function doExecute(InputInterface $input, OutputInterface $output): int
{
    try {
        // ... operation ...
        return BwPostmanErrorCodes::EXIT_SUCCESS;
    } catch (BwException $e) {
        $this->ioStyle->error(BwPostmanErrorCodes::formatError($e->getCode()));
        return BwPostmanErrorCodes::toExitCode($e->getCode());
    } catch (Throwable $e) {
        $this->ioStyle->error($e->getMessage());
        return BwPostmanErrorCodes::EXIT_FATAL_ERROR;
    }
}
```

### For Support

When users report errors, the format will be:

```
[1010] COM_BWPOSTMAN_MAINTENANCE_RESTORE_TABLES_NO_TABLES_ERROR
```

The number in brackets is the **internal error code** that uniquely identifies the error type, regardless of language. This allows support staff to:

1. Search the codebase for the exact error code
2. Find the corresponding language string
3. Understand the context without language barriers

### For Users (CLI)

CLI commands return simple exit codes for scripting:

```bash
# Check if restore succeeded
bwpostman:backup:restore backup.xml
if [ $? -eq 0 ]; then
    echo "Restore succeeded"
else
    echo "Restore failed"
fi
```

For detailed error information, use the verbose option (if available) or check the application logs.

---

## Implementation Notes

### Error Code Philosophy

- **CLI Exit Codes**: Minimal set (0, 1, 254, 255) for maximum compatibility with shell scripts
- **Internal Codes**: Detailed codes for debugging and support, never exposed as exit codes
- **Language Strings**: One string per code, consistent across GUI and CLI

### Adding New Error Codes

When adding a new error code:

1. Add the constant to `BwPostmanErrorCodes` class
2. Add the language string to the appropriate language file
3. Add an entry to this documentation
4. Ensure the code falls within the appropriate range

### Backward Compatibility

Error codes are **never** reused or renamed. Once assigned, a code retains its meaning permanently.

---

## See Also

- [BwPostmanErrorCodes.php](../../src/administrator/components/com_bwpostman/src/Service/BwPostmanErrorCodes.php) - Implementation
- [CLI Commands Documentation](../cli/Commands.md) - CLI command reference
