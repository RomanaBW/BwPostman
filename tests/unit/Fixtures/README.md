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

**Important:** Files that do not conform to this structure (e.g., single `<tables>` with multiple `<table_structure>` children) are **rejected** with error code 1015 before any database operations.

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
