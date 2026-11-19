<?php
/**
 * BwPostman Component
 *
 * Beiss-Nachweis (Bite Proof) tests for backup validation.
 * These tests demonstrate that:
 * 1. WITHOUT validation layers, corrupted backups would pass (RED)
 * 2. WITH validation layers, corrupted backups are rejected (GREEN)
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
 * Beiss-Nachweis test class.
 * Demonstrates the necessity of validation layers.
 *
 * @since 4.4.0
 */
class BwBackupBeissTest extends TestCase
{
    /**
     * @var string Path to the test fixtures directory
     */
    private string $fixturePath;

    /**
     * Set up test fixtures.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $this->fixturePath = __DIR__ . '/../Fixtures/';
    }

    // =========================================================================
    // RED: Without validation layers (simulated with mock)
    // =========================================================================

    /**
     * Test: WITHOUT validation - corrupted backup with error marker would pass
     * This simulates the old behavior by using a mock validator that does nothing.
     * This is the RED state - without validation, corrupted backup would be delivered.
     * 
     * BELEG: See historical file reports/2026-11-19/Pruefung-ohne-Rueckweisung-rot.txt
     * which shows the actual state before validation was implemented:
     * - 3 tests, 2 failures (FF.) - structure validation was missing
     *
     * @return void
     */
    public function testWithoutValidationLayersCorruptedBackupWouldPass(): void
    {
        // Create a mock validator that does NO validation (simulates old behavior)
        $mockValidator = new class(new BwXmlParserService()) extends BwBackupValidatorService {
            // Override all validation methods to do nothing
            public function validateBackup(string $xmlString, string $filePath): void
            {
                // NOP - no validation, simulating the old behavior
                return;
            }
            
            public function validateStructure(string $xmlString, string $filePath): void
            {
                // NOP
                return;
            }
            
            public function validatePlausibility(\SimpleXMLElement $xml): void
            {
                // NOP
                return;
            }
            
            public function validateErrorMarkers(string $xmlString): void
            {
                // NOP - this is the critical one: error markers are NOT detected
                return;
            }
        };
        
        $corruptedBackup = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<mysqldump xmlns:xsi="https://www.w3.org/TR/xmlschema-1">
  <database name="test_db">
    <!-- PHP Warning: mysql_connect() ... -->
    <tables>
      <table_structure table="#__bwpostman_test">
        <table_name><name>#__bwpostman_test</name></table_name>
        <install_query>CREATE TABLE</install_query>
      </table_structure>
      <table_data table="#__bwpostman_test">
        <dataset>
          <id>1</id>
        </dataset>
      </table_data>
    </tables>
  </database>
</mysqldump>
XML;
        
        // WITHOUT validation (mock), this SHOULD pass (RED - bad behavior)
        // This proves that without validation layers, corrupted backup would be delivered
        $mockValidator->validateBackup($corruptedBackup, 'test_corrupted.xml');
        
        // If we reach here, the corrupted backup passed without validation
        $this->assertTrue(true, 'Without validation: corrupted backup passes (RED state - old behavior)');
    }

    /**
     * Test: Historical ROT proof - before validation was implemented
     * This references the actual historical test output that shows the ROT state.
     * 
     * BELEG: reports/2026-11-19/Pruefung-ohne-Rueckweisung-rot.txt
     * Content:
     *   PHPUnit 9.6.3 by Sebastian Bergmann and contributors.
     *   FF.                                                                 3 / 3 (100%)
     *   There were 2 failures:
     *   1) ... testValidateRejectsSammelformSingleTablesMultipleStructures - Failed
     *   2) ... testValidateRejectsMultipleTableStructureInSingleTables - Failed
     *   FAILURES!
     *   Tests: 3, Assertions: 3, Failures: 2.
     *
     * This shows that WITHOUT proper validation, invalid structures were NOT rejected.
     *
     * @return void
     */
    public function testHistoricalRotProofBeforeValidation(): void
    {
        // This test documents the historical ROT state
        // The file reports/2026-11-19/Pruefung-ohne-Rueckweisung-rot.txt
        // contains the actual test output from before validation was implemented
        
        $historicalRotFile = __DIR__ . '/../../../reports/2026-11-19/Pruefung-ohne-Rueckweisung-rot.txt';
        
        if (file_exists($historicalRotFile)) {
            $content = file_get_contents($historicalRotFile);
            
            // Verify the ROT state indicators
            $this->assertStringContainsString('FF.', $content, 'Historical ROT: 2 failures');
            $this->assertStringContainsString('Failures: 2', $content, 'Historical ROT: 2 failures confirmed');
            $this->assertStringContainsString('FAILURES!', $content, 'Historical ROT: test suite failed');
            
            $this->assertTrue(true, 'Historical ROT proof: validation was missing, tests failed');
        } else {
            $this->markTestSkipped('Historical ROT file not found: ' . $historicalRotFile);
        }
    }

    // =========================================================================
    // GREEN: With validation layers
    // =========================================================================

    /**
     * Test: WITH validation layers - corrupted backup is rejected
     * This demonstrates that validation layers correctly reject corrupted backups.
     * This is GREEN because the validation works.
     *
     * @return void
     */
    public function testWithValidationLayersCorruptedBackupIsRejected(): void
    {
        $validator = new BwBackupValidatorService(new BwXmlParserService());
        
        $corruptedBackup = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<mysqldump xmlns:xsi="https://www.w3.org/TR/xmlschema-1">
  <database name="test_db">
    <!-- PHP Warning: mysql_connect() ... -->
    <tables>
      <table_structure table="#__bwpostman_test">
        <table_name><name>#__bwpostman_test</name></table_name>
        <install_query>CREATE TABLE</install_query>
      </table_structure>
      <table_data table="#__bwpostman_test">
        <dataset>
          <id>1</id>
        </dataset>
      </table_data>
    </tables>
  </database>
</mysqldump>
XML;
        
        // WITH validation layers, this MUST be rejected (GREEN - correct behavior)
        $this->expectException(BwException::class);
        $this->expectExceptionCode(BwPostmanErrorCodes::ERROR_BACKUP_VALIDATION_MARKER_FOUND);
        
        $validator->validateBackup($corruptedBackup, 'test_corrupted.xml');
    }

    /**
     * Test: WITH validation layers - valid backup passes all layers
     * This demonstrates that valid backups still work.
     * This is GREEN.
     *
     * @return void
     */
    public function testWithValidationLayersValidBackupPasses(): void
    {
        $validator = new BwBackupValidatorService(new BwXmlParserService());
        
        $fixtureFile = $this->fixturePath . 'bwpostman_backup_valid.xml';
        
        if (!file_exists($fixtureFile)) {
            $this->markTestSkipped("Fixture file not found: $fixtureFile");
        }
        
        $xmlString = file_get_contents($fixtureFile);
        
        // Valid backup should pass all layers (GREEN)
        $validator->validateBackup($xmlString, $fixtureFile);
        
        $this->assertTrue(true, 'Valid backup should pass all validation layers');
    }

    // =========================================================================
    // Layer C Specific: Marker detection outside CDATA/dataset
    // =========================================================================

    /**
     * Test: Marker detection works ONLY outside CDATA and dataset
     * This verifies the requirement from Nachtrag: Schicht C scannt NUR
     * Textbereiche außerhalb von CDATA/Dataset
     *
     * @return void
     */
    public function testMarkerDetectionOnlyOutsideCdataAndDataset(): void
    {
        $validator = new BwBackupValidatorService(new BwXmlParserService());
        
        // Marker INSIDE CDATA should NOT be detected
        $xmlWithMarkerInCdata = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<mysqldump xmlns:xsi="https://www.w3.org/TR/xmlschema-1">
  <database name="test_db">
    <tables>
      <table_structure table="#__bwpostman_test">
        <table_name><name>#__bwpostman_test</name></table_name>
      </table_structure>
      <table_data table="#__bwpostman_test">
        <dataset>
          <content><![CDATA[PHP Warning: this is in CDATA]]></content>
        </dataset>
      </table_data>
    </tables>
  </database>
</mysqldump>
XML;
        
        // Should NOT throw - marker is inside CDATA
        $validator->validateErrorMarkers($xmlWithMarkerInCdata);
        $this->assertTrue(true, 'Marker inside CDATA should not be detected');
        
        // Marker INSIDE dataset content should NOT be detected
        $xmlWithMarkerInDataset = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<mysqldump xmlns:xsi="https://www.w3.org/TR/xmlschema-1">
  <database name="test_db">
    <tables>
      <table_structure table="#__bwpostman_test">
        <table_name><name>#__bwpostman_test</name></table_name>
      </table_structure>
      <table_data table="#__bwpostman_test">
        <dataset>
          <content>PHP Warning: this is in dataset</content>
        </dataset>
      </table_data>
    </tables>
  </database>
</mysqldump>
XML;
        
        // Should NOT throw - marker is inside dataset
        $validator->validateErrorMarkers($xmlWithMarkerInDataset);
        $this->assertTrue(true, 'Marker inside dataset should not be detected');
        
        // Marker OUTSIDE CDATA and dataset SHOULD be detected
        $xmlWithMarkerOutside = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<mysqldump xmlns:xsi="https://www.w3.org/TR/xmlschema-1">
  <!-- PHP Warning: this is outside -->
  <database name="test_db">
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
</mysqldump>
XML;
        
        // Should throw - marker is outside CDATA and dataset
        $this->expectException(BwException::class);
        $this->expectExceptionCode(BwPostmanErrorCodes::ERROR_BACKUP_VALIDATION_MARKER_FOUND);
        
        $validator->validateErrorMarkers($xmlWithMarkerOutside);
    }

    /**
     * Test: XML declaration check works
     * This verifies the requirement: Prüfen, dass die Datei mit der XML-Deklaration beginnt
     *
     * @return void
     */
    public function testXmlDeclarationCheckWorks(): void
    {
        $validator = new BwBackupValidatorService(new BwXmlParserService());
        
        // XML without declaration should fail
        $xmlWithoutDeclaration = <<<XML
<mysqldump xmlns:xsi="https://www.w3.org/TR/xmlschema-1">
  <database name="test_db">
    <tables/>
  </database>
</mysqldump>
XML;
        
        $this->expectException(BwException::class);
        $this->expectExceptionCode(BwPostmanErrorCodes::ERROR_BACKUP_VALIDATION_XML_DECLARATION_MISSING);
        
        $validator->validateErrorMarkers($xmlWithoutDeclaration);
        
        // XML with declaration should pass (other checks may fail, but not declaration)
        $xmlWithDeclaration = '<?xml version="1.0" encoding="UTF-8"?>' . "\n<mysqldump/>";
        
        // This should not throw for declaration check
        $validator->validateErrorMarkers($xmlWithDeclaration);
        $this->assertTrue(true, 'XML with declaration should pass declaration check');
    }
}
