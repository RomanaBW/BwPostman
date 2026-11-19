<?php
/**
 * BwPostman Component
 *
 * Unit tests for BwBackupValidatorService.
 * Tests all three validation layers:
 * - Layer A: XML structure validation (same as restore)
 * - Layer B: Plausibility validation (tables count, structure + data presence)
 * - Layer C: Error marker scan (outside CDATA/dataset, XML declaration check)
 *
 * @package BwPostman-Unit
 * @subpackage Service
 *
 * @since 4.4.0
 */

namespace BoldtWebservice\Component\BwPostman\Unit\Service;

use BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwException;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwBackupValidatorService;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwPostmanErrorCodes;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwXmlParserService;
use PHPUnit\Framework\TestCase;

/**
 * Test class for BwBackupValidatorService.
 * Tests all three validation layers and their error codes.
 *
 * @since 4.4.0
 */
class BwBackupValidatorServiceTest extends TestCase
{
    /**
     * @var string Path to the test fixtures directory
     */
    private string $fixturePath;

    /**
     * @var BwBackupValidatorService The service under test
     */
    private BwBackupValidatorService $validator;

    /**
     * Set up test fixtures.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $this->fixturePath = __DIR__ . '/../Fixtures/';
        
        // Create the validator service with XML parser
        $xmlParser = new BwXmlParserService();
        $this->validator = new BwBackupValidatorService($xmlParser);
    }

    // =========================================================================
    // Layer A: XML Structure Validation Tests
    // =========================================================================

    /**
     * Test: Valid backup passes Layer A (structure validation)
     * This tests that a valid backup XML structure passes the parse + validate check.
     *
     * @return void
     */
    public function testLayerAValidStructurePasses(): void
    {
        $fixtureFile = $this->fixturePath . 'bwpostman_backup_valid.xml';
        
        if (!file_exists($fixtureFile)) {
            $this->markTestSkipped("Fixture file not found: $fixtureFile");
        }
        
        $xmlString = file_get_contents($fixtureFile);
        
        // Should not throw - valid structure
        $this->validator->validateStructure($xmlString, $fixtureFile);
        
        $this->assertTrue(true, 'Valid backup structure should pass Layer A validation');
    }

    /**
     * Test: Invalid structure (Sammelform) fails Layer A
     * This tests that a backup with single <tables> containing multiple table_structure fails.
     *
     * @return void
     */
    public function testLayerAInvalidStructureFails(): void
    {
        $fixtureFile = $this->fixturePath . 'bwpostman_test_structure_invalid.xml';
        
        if (!file_exists($fixtureFile)) {
            $this->markTestSkipped("Fixture file not found: $fixtureFile");
        }
        
        $xmlString = file_get_contents($fixtureFile);
        
        $this->expectException(BwException::class);
        $this->expectExceptionCode(BwPostmanErrorCodes::ERROR_BACKUP_VALIDATION_STRUCTURE_FAILED);
        
        $this->validator->validateStructure($xmlString, $fixtureFile);
    }

    // =========================================================================
    // Layer B: Plausibility Validation Tests
    // =========================================================================

    /**
     * Test: Valid backup with tables passes Layer B (plausibility)
     *
     * @return void
     */
    public function testLayerBValidPlausibilityPasses(): void
    {
        $fixtureFile = $this->fixturePath . 'bwpostman_backup_valid.xml';
        
        if (!file_exists($fixtureFile)) {
            $this->markTestSkipped("Fixture file not found: $fixtureFile");
        }
        
        $xmlString = file_get_contents($fixtureFile);
        $xml = new \SimpleXMLElement($xmlString);
        
        // Should not throw - valid plausibility
        $this->validator->validatePlausibility($xml);
        
        $this->assertTrue(true, 'Valid backup with tables should pass Layer B validation');
    }

    /**
     * Test: Backup without tables fails Layer B
     *
     * @return void
     */
    public function testLayerBNoTablesFails(): void
    {
        // Create XML with database and tables element but no actual table wrappers
        $xmlString = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<mysqldump xmlns:xsi="https://www.w3.org/TR/xmlschema-1">
  <database name="test_db">
    <Generals>
      <BwPostmanVersion>4.4.0</BwPostmanVersion>
      <SaveDate>2026-11-19_12_00</SaveDate>
    </Generals>
    <tables/>
  </database>
</mysqldump>
XML;
        
        $xml = new \SimpleXMLElement($xmlString);
        
        $this->expectException(BwException::class);
        $this->expectExceptionCode(BwPostmanErrorCodes::ERROR_BACKUP_VALIDATION_PLAUSIBILITY_FAILED);
        
        $this->validator->validatePlausibility($xml);
    }

    // =========================================================================
    // Layer C: Error Marker Scan Tests
    // =========================================================================

    /**
     * Test: Valid backup without error markers passes Layer C
     *
     * @return void
     */
    public function testLayerCValidNoMarkersPasses(): void
    {
        $fixtureFile = $this->fixturePath . 'bwpostman_backup_valid.xml';
        
        if (!file_exists($fixtureFile)) {
            $this->markTestSkipped("Fixture file not found: $fixtureFile");
        }
        
        $xmlString = file_get_contents($fixtureFile);
        
        // Should not throw - no error markers
        $this->validator->validateErrorMarkers($xmlString);
        
        $this->assertTrue(true, 'Valid backup without error markers should pass Layer C validation');
    }

    /**
     * Test: Backup with error marker in text content fails Layer C
     *
     * @return void
     */
    public function testLayerCErrorMarkerFails(): void
    {
        $fixtureFile = $this->fixturePath . 'bwpostman_backup_with_error_marker.xml';
        
        if (!file_exists($fixtureFile)) {
            $this->markTestSkipped("Fixture file not found: $fixtureFile");
        }
        
        $xmlString = file_get_contents($fixtureFile);
        
        $this->expectException(BwException::class);
        $this->expectExceptionCode(BwPostmanErrorCodes::ERROR_BACKUP_VALIDATION_MARKER_FOUND);
        $this->expectExceptionMessageMatches('/marker/');
        
        $this->validator->validateErrorMarkers($xmlString);
    }

    /**
     * Test: Backup without XML declaration fails Layer C
     *
     * @return void
     */
    public function testLayerCNoXmlDeclarationFails(): void
    {
        $fixtureFile = $this->fixturePath . 'bwpostman_backup_no_xml_declaration.xml';
        
        if (!file_exists($fixtureFile)) {
            $this->markTestSkipped("Fixture file not found: $fixtureFile");
        }
        
        $xmlString = file_get_contents($fixtureFile);
        
        $this->expectException(BwException::class);
        $this->expectExceptionCode(BwPostmanErrorCodes::ERROR_BACKUP_VALIDATION_XML_DECLARATION_MISSING);
        
        $this->validator->validateErrorMarkers($xmlString);
    }

    /**
     * Test: Backup with empty table passes all validation layers
     * This verifies that empty tables (with empty table_data) are accepted
     *
     * @return void
     */
    public function testBackupWithEmptyTablePasses(): void
    {
        $fixtureFile = $this->fixturePath . 'bwpostman_backup_with_empty_table.xml';
        
        if (!file_exists($fixtureFile)) {
            $this->markTestSkipped("Fixture file not found: $fixtureFile");
        }
        
        $xmlString = file_get_contents($fixtureFile);
        
        // Should pass all layers - empty tables are valid
        $this->validator->validateBackup($xmlString, $fixtureFile);
        
        $this->assertTrue(true, 'Backup with empty table should pass all validation layers');
    }

    /**
     * Test: Backup with marker in CDATA should pass Layer C
     * CDATA sections can contain arbitrary text, including our error markers.
     * This test verifies that markers inside CDATA are NOT detected.
     *
     * @return void
     */
    public function testLayerCMarkerInCdataPasses(): void
    {
        // Create XML with error marker inside CDATA
        $xmlString = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<mysqldump xmlns:xsi="https://www.w3.org/TR/xmlschema-1">
  <database name="test_db">
    <Generals>
      <BwPostmanVersion>4.4.0</BwPostmanVersion>
      <SaveDate>2026-11-19_12_00</SaveDate>
    </Generals>
    <tables>
      <table_structure table="#__bwpostman_newsletters">
        <table_name><name>#__bwpostman_newsletters</name></table_name>
        <install_query>CREATE TABLE</install_query>
      </table_structure>
      <table_data table="#__bwpostman_newsletters">
        <dataset>
          <content><![CDATA[This is a Warning: in user content]]></content>
        </dataset>
      </table_data>
    </tables>
  </database>
</mysqldump>
XML;
        
        // Should not throw - marker is inside CDATA
        $this->validator->validateErrorMarkers($xmlString);
        
        $this->assertTrue(true, 'Error markers inside CDATA should not trigger validation failure');
    }

    /**
     * Test: Backup with marker in dataset element should pass Layer C
     * Dataset elements contain user data that might legitimately contain our error markers.
     * This test verifies that markers inside dataset are NOT detected.
     *
     * @return void
     */
    public function testLayerCMarkerInDatasetPasses(): void
    {
        // Create XML with error marker inside dataset
        $xmlString = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<mysqldump xmlns:xsi="https://www.w3.org/TR/xmlschema-1">
  <database name="test_db">
    <Generals>
      <BwPostmanVersion>4.4.0</BwPostmanVersion>
      <SaveDate>2026-11-19_12_00</SaveDate>
    </Generals>
    <tables>
      <table_structure table="#__bwpostman_newsletters">
        <table_name><name>#__bwpostman_newsletters</name></table_name>
        <install_query>CREATE TABLE</install_query>
      </table_structure>
      <table_data table="#__bwpostman_newsletters">
        <dataset>
          <content>This is a Warning: in user content</content>
        </dataset>
      </table_data>
    </tables>
  </database>
</mysqldump>
XML;
        
        // Should not throw - marker is inside dataset
        $this->validator->validateErrorMarkers($xmlString);
        
        $this->assertTrue(true, 'Error markers inside dataset should not trigger validation failure');
    }

    // =========================================================================
    // Full Validation (All Three Layers) Tests
    // =========================================================================

    /**
     * Test: Valid backup passes all three validation layers
     *
     * @return void
     */
    public function testFullValidationValidPasses(): void
    {
        $fixtureFile = $this->fixturePath . 'bwpostman_backup_valid.xml';
        
        if (!file_exists($fixtureFile)) {
            $this->markTestSkipped("Fixture file not found: $fixtureFile");
        }
        
        $xmlString = file_get_contents($fixtureFile);
        
        // Should not throw - all layers pass
        $this->validator->validateBackup($xmlString, $fixtureFile);
        
        $this->assertTrue(true, 'Valid backup should pass all three validation layers');
    }

    /**
     * Test: Backup with error marker fails full validation at Layer C
     *
     * @return void
     */
    public function testFullValidationErrorMarkerFailsAtLayerC(): void
    {
        $fixtureFile = $this->fixturePath . 'bwpostman_backup_with_error_marker.xml';
        
        if (!file_exists($fixtureFile)) {
            $this->markTestSkipped("Fixture file not found: $fixtureFile");
        }
        
        $xmlString = file_get_contents($fixtureFile);
        
        $this->expectException(BwException::class);
        $this->expectExceptionCode(BwPostmanErrorCodes::ERROR_BACKUP_VALIDATION_MARKER_FOUND);
        
        $this->validator->validateBackup($xmlString, $fixtureFile);
    }

    /**
     * Test: Backup without XML declaration fails full validation at Layer C
     *
     * @return void
     */
    public function testFullValidationNoXmlDeclarationFailsAtLayerC(): void
    {
        $fixtureFile = $this->fixturePath . 'bwpostman_backup_no_xml_declaration.xml';
        
        if (!file_exists($fixtureFile)) {
            $this->markTestSkipped("Fixture file not found: $fixtureFile");
        }
        
        $xmlString = file_get_contents($fixtureFile);
        
        $this->expectException(BwException::class);
        $this->expectExceptionCode(BwPostmanErrorCodes::ERROR_BACKUP_VALIDATION_XML_DECLARATION_MISSING);
        
        $this->validator->validateBackup($xmlString, $fixtureFile);
    }

    /**
     * Test: Backup with empty dataset passes full validation
     * After removing hasAnyData check, empty datasets are valid (Erst-Sicherung case)
     *
     * @return void
     */
    public function testFullValidationEmptyDatasetPasses(): void
    {
        // Create XML with valid structure but empty dataset
        $xmlString = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<mysqldump xmlns:xsi="https://www.w3.org/TR/xmlschema-1">
  <database name="test_db">
    <Generals>
      <BwPostmanVersion>4.4.0</BwPostmanVersion>
      <SaveDate>2026-11-19_12_00</SaveDate>
    </Generals>
    <tables>
      <table_structure table="#__bwpostman_newsletters">
        <table_name><name>#__bwpostman_newsletters</name></table_name>
        <install_query>CREATE TABLE</install_query>
      </table_structure>
      <table_data table="#__bwpostman_newsletters">
      </table_data>
    </tables>
  </database>
</mysqldump>
XML;
        
        // Should NOT throw - empty datasets are valid (Erst-Sicherung)
        $this->validator->validateBackup($xmlString, 'test_empty_dataset.xml');
        
        $this->assertTrue(true, 'Backup with empty dataset should pass validation (Erst-Sicherung case)');
    }

    /**
     * Test: Invalid structure fails full validation at Layer A
     *
     * @return void
     */
    public function testFullValidationInvalidStructureFailsAtLayerA(): void
    {
        $fixtureFile = $this->fixturePath . 'bwpostman_test_structure_invalid.xml';
        
        if (!file_exists($fixtureFile)) {
            $this->markTestSkipped("Fixture file not found: $fixtureFile");
        }
        
        $xmlString = file_get_contents($fixtureFile);
        
        $this->expectException(BwException::class);
        $this->expectExceptionCode(BwPostmanErrorCodes::ERROR_BACKUP_VALIDATION_STRUCTURE_FAILED);
        
        $this->validator->validateBackup($xmlString, $fixtureFile);
    }

    // =========================================================================
    // Real Reference Backup Tests (BwPostman_4_3_5_Tables_reduced.xml)
    // =========================================================================

    /**
     * Test: Real reference backup passes all validation layers
     * This tests against the actual BwPostman_4_3_5 backup with empty tables
     *
     * @return void
     */
    public function testRealReferenceBackupPassesAllLayers(): void
    {
        $fixtureFile = $this->fixturePath . 'bwpostman_backup_real_reference.xml';
        
        if (!file_exists($fixtureFile)) {
            $this->markTestSkipped("Fixture file not found: $fixtureFile");
        }
        
        $xmlString = file_get_contents($fixtureFile);
        
        // This backup has empty tables (e.g., sendmailqueue) - must pass validation
        $this->validator->validateBackup($xmlString, $fixtureFile);
        
        $this->assertTrue(true, 'Real reference backup with empty tables should pass all validation layers');
    }

    /**
     * Test: Real reference backup passes Layer C (no error markers)
     *
     * @return void
     */
    public function testRealReferenceBackupLayerCPasses(): void
    {
        $fixtureFile = $this->fixturePath . 'bwpostman_backup_real_reference.xml';
        
        if (!file_exists($fixtureFile)) {
            $this->markTestSkipped("Fixture file not found: $fixtureFile");
        }
        
        $xmlString = file_get_contents($fixtureFile);
        
        $this->validator->validateErrorMarkers($xmlString);
        
        $this->assertTrue(true, 'Real reference backup should pass Layer C validation');
    }

    /**
     * Test: Real reference backup passes Layer A (structure)
     *
     * @return void
     */
    public function testRealReferenceBackupLayerAPasses(): void
    {
        $fixtureFile = $this->fixturePath . 'bwpostman_backup_real_reference.xml';
        
        if (!file_exists($fixtureFile)) {
            $this->markTestSkipped("Fixture file not found: $fixtureFile");
        }
        
        $xmlString = file_get_contents($fixtureFile);
        
        $this->validator->validateStructure($xmlString, $fixtureFile);
        
        $this->assertTrue(true, 'Real reference backup should pass Layer A validation');
    }

    /**
     * Test: Real reference backup passes Layer B (plausibility with empty tables)
     * This verifies that empty tables are accepted
     *
     * @return void
     */
    public function testRealReferenceBackupLayerBPassesWithEmptyTables(): void
    {
        $fixtureFile = $this->fixturePath . 'bwpostman_backup_real_reference.xml';
        
        if (!file_exists($fixtureFile)) {
            $this->markTestSkipped("Fixture file not found: $fixtureFile");
        }
        
        $xmlString = file_get_contents($fixtureFile);
        $xml = new \SimpleXMLElement($xmlString);
        
        // This should pass even with empty tables
        $this->validator->validatePlausibility($xml);
        
        $this->assertTrue(true, 'Real reference backup with empty tables should pass Layer B validation');
    }

    // =========================================================================
    // Edge Cases
    // =========================================================================

    /**
     * Test: Empty string fails at Layer C (no XML declaration)
     *
     * @return void
     */
    public function testEmptyStringFails(): void
    {
        $this->expectException(BwException::class);
        $this->expectExceptionCode(BwPostmanErrorCodes::ERROR_BACKUP_VALIDATION_XML_DECLARATION_MISSING);
        
        $this->validator->validateErrorMarkers('');
    }

    /**
     * Test: Whitespace only fails at Layer C (no XML declaration)
     *
     * @return void
     */
    public function testWhitespaceOnlyFails(): void
    {
        $this->expectException(BwException::class);
        $this->expectExceptionCode(BwPostmanErrorCodes::ERROR_BACKUP_VALIDATION_XML_DECLARATION_MISSING);
        
        $this->validator->validateErrorMarkers('   ');
    }

    /**
     * Test: XML with only declaration and no content passes Layer C
     * This is technically valid XML, though it would fail Layer B
     *
     * @return void
     */
    public function testXmlDeclarationOnlyPassesLayerC(): void
    {
        $xmlString = '<?xml version="1.0" encoding="UTF-8"?>';
        
        // Should not throw at Layer C - has XML declaration and no error markers
        $this->validator->validateErrorMarkers($xmlString);
        
        $this->assertTrue(true, 'XML with only declaration should pass Layer C');
    }

    /**
     * Test: First installation backup with no data passes all validation layers
     * This is the Erst-Sicherung case: tables exist but no data records yet
     * After removing hasAnyData check, this should pass
     *
     * @return void
     */
    public function testFirstInstallationBackupWithNoDataPassesAllLayers(): void
    {
        $fixtureFile = $this->fixturePath . 'bwpostman_backup_first_installation_no_data.xml';
        
        if (!file_exists($fixtureFile)) {
            $this->markTestSkipped("Fixture file not found: $fixtureFile");
        }
        
        $xmlString = file_get_contents($fixtureFile);
        
        // First installation with empty tables should pass all layers
        $this->validator->validateBackup($xmlString, $fixtureFile);
        
        $this->assertTrue(true, 'First installation backup with no data should pass all validation layers');
    }

    /**
     * Test: All error markers are detected
     *
     * @return void
     */
    public function testAllErrorMarkersAreDetected(): void
    {
        $errorMarkers = [
            'Warning:', 'Fatal error:', 'Deprecated:', 'Strict standards:',
            'Exception', 'SQL syntax', 'Error:', 'Notice:', 'PHP '
        ];
        
        foreach ($errorMarkers as $marker) {
            // Create XML with the marker as the only content
            $xmlString = '<?xml version="1.0" encoding="UTF-8"?>' . "\n<root>$marker</root>";
            
            try {
                $this->validator->validateErrorMarkers($xmlString);
                $this->fail("Expected exception for marker: $marker");
            } catch (BwException $e) {
                $this->assertSame(BwPostmanErrorCodes::ERROR_BACKUP_VALIDATION_MARKER_FOUND, $e->getCode(),
                    "Exception should have code ERROR_BACKUP_VALIDATION_MARKER_FOUND for marker: $marker");
                $this->assertStringContainsString($marker, $e->getMessage(), 
                    "Exception message should contain the marker: $marker");
            }
        }
    }

    // =========================================================================
    // Beiss-Nachweis (Bite Proof) Test
    // =========================================================================

    /**
     * Test: Beiss-Nachweis - backup with error marker MUST be rejected
     * This is the critical acceptance test: a corrupted backup must not be delivered.
     *
     * @return void
     */
    public function testBeissNachweisCorruptedBackupRejected(): void
    {
        // Create a backup with PHP warning in the content
        $corruptedBackup = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<mysqldump xmlns:xsi="https://www.w3.org/TR/xmlschema-1">
  <database name="test_db">
    <Generals>
      <BwPostmanVersion>4.4.0</BwPostmanVersion>
      <SaveDate>2026-11-19_12_00</SaveDate>
    </Generals>
    <!-- PHP Warning: mysql_connect() ... -->
    <tables>
      <table_structure table="#__bwpostman_newsletters">
        <table_name><name>#__bwpostman_newsletters</name></table_name>
        <install_query>CREATE TABLE</install_query>
      </table_structure>
      <table_data table="#__bwpostman_newsletters">
        <dataset>
          <id>1</id>
        </dataset>
      </table_data>
    </tables>
  </database>
</mysqldump>
XML;
        
        // This backup MUST be rejected
        $this->expectException(BwException::class);
        $this->expectExceptionCode(BwPostmanErrorCodes::ERROR_BACKUP_VALIDATION_MARKER_FOUND);
        
        $this->validator->validateBackup($corruptedBackup, 'test_corrupted.xml');
    }

    /**
     * Test: Beiss-Nachweis - backup with Fatal error MUST be rejected
     *
     * @return void
     */
    public function testBeissNachweisFatalErrorRejected(): void
    {
        $corruptedBackup = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<mysqldump xmlns:xsi="https://www.w3.org/TR/xmlschema-1">
  <database name="test_db">
    <Generals>
      <BwPostmanVersion>4.4.0</BwPostmanVersion>
    </Generals>
    <tables>
      <table_structure table="#__bwpostman_test">
        <table_name><name>#__bwpostman_test</name></table_name>
      </table_structure>
      <table_data table="#__bwpostman_test">
        <dataset>
          <id>1</id>
        </dataset>
      </table_data>
    </tables>
  </database>
  Fatal error: Call to undefined function
</mysqldump>
XML;
        
        // This backup MUST be rejected
        $this->expectException(BwException::class);
        $this->expectExceptionCode(BwPostmanErrorCodes::ERROR_BACKUP_VALIDATION_MARKER_FOUND);
        
        $this->validator->validateBackup($corruptedBackup, 'test_fatal.xml');
    }
}
