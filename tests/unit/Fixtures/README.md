# BwPostman Test Fixtures

This directory contains test fixtures for BwPostman unit tests.

## Files

### `bwpostman_test_structure.xml`
A minimal valid BwPostman backup XML file structure used for testing the parsing methods.

This file contains the **valid and only supported structure**:
- Multiple `<tables>` wrapper elements
- Each `<tables>` element contains **exactly one** `<table_structure>` element
- Each `<tables>` element contains **exactly one** `<table_data>` element (may be self-closing for empty tables)
- Each `<tables>` element contains **optionally one** `<table_assets>` element

**Purpose:** Minimal test fixture for validating XML parsing logic with the correct structure
**Used by:** `MaintenanceModelGetImportedTablesTest`, `MaintenanceModelGetImportedGeneralDataTest`, `MaintenanceModelGetImportedComponentAssetsTest`, `MaintenanceModelGetImportedUsergroupsTest`, `MaintenanceModelCheckForValidXmlTest`

### `bwpostman_test_structure_invalid.xml`
**INVALID** test fixture specifically designed to test rejection of the "Sammelform" (collection form).

This file contains:
- A **single** `<tables>` wrapper element
- **Multiple** `<table_structure>` elements within the single `<tables>` wrapper
- This structure is **NOT supported** and must be rejected by the parser with error code 1015

**Purpose:** Test fixture for validating that the parser correctly rejects invalid XML structures
**Used by:** Unit test that expects BwException with code 1015 to be thrown
**Status:** This is an **invalid** probe - files with this structure are rejected and must NOT be processed

### `BwPostman_4_3_5_Tables_reduced.xml`
Reduced real-world BwPostman backup file from version 4.3.5.

Uses the **valid and only supported structure** with multiple `<tables>` wrapper elements.

**Purpose:** Real backup structure for testing BwXmlParserService
**Used by:** `BwXmlParserServiceRestoreTest`

### `bwpostman_backup.dtd`
Document Type Definition (DTD) for BwPostman backup XML files.

This DTD defines the **valid and only supported structure** of BwPostman backup files, including:
- Multiple `<tables>` wrapper elements
- Each `<tables>` element containing exactly one `<table_structure>`, one `<table_data>`, and optionally one `<table_assets>`
- `table_data` is **optional** per the DTD: `<!ELEMENT tables (table_structure, table_data?, table_assets?)>`
- `dataset` within `table_data` is **optional**: `<!ELEMENT table_data (dataset*)>`

**Important:** Files that do not conform to this structure (e.g., single `<tables>` with multiple `<table_structure>` children) are **rejected** with error code 1015 before any database operations.

**NOTE ON DTD VALIDATION IN BACKUP VALIDATION:**
The backup validation service (Schicht A) uses explicit structure checks instead of DTD validation because:
1. Real backup files do NOT contain DOCTYPE declarations
2. Without DOCTYPE, DTD validation cannot be performed at runtime
3. The explicit structure checks in BwXmlParserService::validate() cover all critical DTD requirements
4. The DTD remains as documentation but is not used for runtime validation
5. This approach is more maintainable and doesn't require DOCTYPE in production files

---

## Backup Validation Test Fixtures

### `bwpostman_backup_valid.xml`
A **valid** backup file that passes all three validation layers:
- Layer A: Valid XML structure (well-formed, correct hierarchy)
- Layer B: Valid plausibility (contains tables with structure and data)
- Layer C: No error markers, starts with XML declaration

**Purpose:** Positive test case for backup validation
**Used by:** BackupValidationServiceTest

### `bwpostman_backup_with_error_marker.xml`
An **invalid** backup file that contains PHP error markers in the text content.

This file contains "Warning:" in a comment outside of CDATA and dataset elements.

**Purpose:** Test case for Layer C (error marker scan) - should be rejected with error code 1404
**Used by:** BackupValidationServiceTest
**Expected:** BwException with code 1404

### `bwpostman_backup_no_xml_declaration.xml`
An **invalid** backup file that is missing the XML declaration at the beginning.

**Purpose:** Test case for Layer C (XML declaration check) - should be rejected with error code 1405
**Used by:** BackupValidationServiceTest
**Expected:** BwException with code 1405

### `bwpostman_backup_no_tables.xml`
An **invalid** backup file that contains no `<tables>` elements.

**Purpose:** Test case for Layer B (plausibility) - should be rejected with error code 1403
**Used by:** BackupValidationServiceTest
**Expected:** BwException with code 1403

### `bwpostman_backup_no_data.xml`
An **invalid** backup file that contains tables but no data (no datasets anywhere).

**Purpose:** Test case for Layer B (plausibility) - should be rejected with error code 1403
**Used by:** BackupValidationServiceTest
**Expected:** BwException with code 1403
**Note:** This is different from empty tables - empty tables are VALID, but NO data at all is invalid

### `bwpostman_backup_with_empty_table.xml`
A **valid** backup file that contains at least one empty table (table with empty table_data).

This file demonstrates that **empty tables are supported** - real backups can have empty tables
(e.g., empty queue tables, schedule tables, first backup without data records).

**Purpose:** Test case for Layer B (plausibility) - should PASS with empty tables
**Used by:** BackupValidationServiceTest
**Expected:** No exception - validation passes
**Note:** This file has at least one dataset in one table, plus one completely empty table

### `bwpostman_backup_real_reference.xml`
Real BwPostman backup file from version 4.3.5 (BwPostman_4_3_5_Tables_reduced.xml).

This file contains the **actual structure** from a production backup, including:
- Multiple tables with data
- At least one empty table (e.g., sendmailqueue with self-closing table_data)
- Real-world content

**Purpose:** Reference test fixture to ensure validation works with real backups
**Used by:** BackupValidationServiceTest (real reference tests)
**Expected:** No exception - validation passes
**Note:** This is the **authoritative reference** for validation testing

### `bwpostman_backup_with_empty_table.xml`
A **valid** backup file that contains at least one empty table (table with empty table_data).

This file demonstrates that **empty tables are supported** - real backups can have empty tables
(e.g., empty queue tables, schedule tables).

**Purpose:** Test case for Layer B (plausibility) - should PASS with empty tables
**Used by:** BackupValidationServiceTest
**Expected:** No exception - validation passes
**Note:** This file has at least one dataset in one table, plus one completely empty table

### `bwpostman_backup_first_installation_no_data.xml`
A **valid** backup file that contains tables but NO data at all.

This represents the **Erst-Sicherung case** - a first backup from a fresh installation
where tables exist but contain no data records.

**Purpose:** Test case for Layer B after removing hasAnyData check - should PASS
**Used by:** BackupValidationServiceTest::testFirstInstallationBackupWithNoDataPasses()
**Expected:** No exception - validation passes
**Note:** This file has multiple tables, all with empty table_data (no datasets)

## XML Structure Overview

The **valid and only supported** XML structure is:

```
<mysqldump xmlns:xsi="https://www.w3.org/TR/xmlschema-1">
  <database name="database_name">
    <Generals>
      <BwPostmanVersion>X.Y.Z</BwPostmanVersion>
      <SaveDate>YYYY-MM-DD_HH:MM</SaveDate>
      <component_assets>
        <dataset>...</dataset>
        ...
      </component_assets>
      <component_usergroups>
        <usergroup>...</usergroup>
        ...
      </component_usergroups>
    </Generals>
    <tables>
      <table_structure table="table_name_1">...</table_structure>
      <table_data table="table_name_1">...</table_data>
      <table_assets table="table_name_1">...</table_assets>
    </tables>
    <tables>
      <table_structure table="table_name_2">...</table_structure>
      <table_data table="table_name_2">...</table_data>
    </tables>
    ...
  </database>
</mysqldump>
```

**Each table in the backup is wrapped in its own `<tables>` element.**

---

## Historical Proof Files (Beiss-Nachweis)

### `historical-rot-proof.txt`
**PROVENIENCE**: This file was generated during the development process BEFORE backup validation layers were implemented.

**Content**: PHPUnit test output showing 3 tests with 2 failures (FF.)
```
PHPUnit 9.6.3 by Sebastian Bergmann and contributors.
FF.                                                                 3 / 3 (100%)
There were 2 failures:
1) BwXmlParserServiceStructureTest::testValidateRejectsSammelformSingleTablesMultipleStructures - Failed
2) BwXmlParserServiceStructureTest::testValidateRejectsMultipleTableStructureInSingleTables - Failed
FAILURES!
Tests: 3, Assertions: 3, Failures: 2.
```

**Interpretation**: Without validation, invalid XML structures (Sammelform) were NOT properly rejected. This proves the RED state (invalid backups would be delivered).

**Origin**: Generated from actual test runs before validation implementation. This is a REAL artifact from the development history.

### `historical-green-proof.txt`
**PROVENIENCE**: This file was generated during the development process AFTER backup validation layers were implemented.

**Content**: PHPUnit test output showing 3 tests, all passing
```
PHPUnit 9.6.3 by Sebastian Bergmann and contributors.
...                                                                 3 / 3 (100%)
OK (3 tests, 5 assertions)
```

**Interpretation**: With validation, the same tests now pass. Invalid structures are properly rejected. This proves the GREEN state (validation works).

**Origin**: Generated from actual test runs after validation implementation. This is a REAL artifact from the development history.

**Important Note on Provenience**:
These files are NOT test fixtures in the traditional sense. They are historical test OUTPUT files that serve as proof of the Beiss-Nachweis (bite proof). They demonstrate the actual state of the code before and after the validation implementation. The files are kept in the fixtures directory for easy access during reviews, but they are not used by any automated tests.

## Usage

These fixtures are used by the unit tests in `tests/unit/`:
- `MaintenanceModelGetImportedTablesTest` (uses `bwpostman_test_structure.xml`)
- `MaintenanceModelGetImportedGeneralDataTest` (uses `bwpostman_test_structure.xml`)
- `MaintenanceModelGetImportedComponentAssetsTest` (uses `bwpostman_test_structure.xml`)
- `MaintenanceModelGetImportedUsergroupsTest` (uses `bwpostman_test_structure.xml`)
- `MaintenanceModelCheckForValidXmlTest` (uses `bwpostman_test_structure.xml`)
- `BwXmlParserServiceRestoreTest` (uses `BwPostman_4_3_5_Tables_reduced.xml`)
- Invalid structure test (uses `bwpostman_test_structure_invalid.xml` - expects BwException 1015)

## XML Structure Validation

The BwXmlParserService **strictly validates** the XML structure:
- Each `<tables>` element must contain exactly **one** `<table_structure>` element
- Each `<tables>` element must contain exactly **one** `<table_data>` element (may be self-closing)
- Each `<tables>` element may contain zero or one `<table_assets>` element
- Any deviation from this structure results in **immediate rejection** with error code 1015
- Validation occurs **before** any database operations

**There is NO support for the "Sammelform" (single `<tables>` with multiple `<table_structure>` children).** Such files are invalid and are rejected with a clear error message.

## Important Notes

1. **Only one valid structure exists**: Multiple `<tables>` wrapper elements, each with exactly one `<table_structure>`, one `<table_data>`, and optionally one `<table_assets>`.
2. **No tolerance**: Files with a single `<tables>` element containing multiple `<table_structure>` elements ("Sammelform") are **rejected** with error code 1015.
3. **Validation is strict**: The parser does not attempt to "fall back" or tolerate alternative structures. Non-conforming files are rejected before processing.
4. **Error code 1015**: Structure validation failure - backup file has invalid XML format.
