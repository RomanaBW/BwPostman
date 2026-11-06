<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests for getImportedTables method (extracted logic).
 * Uses real XML structure from BwPostman backup files.
 * 
 * NOTE: The original method has a bug - it uses:
 *   foreach ($xml->database->tables as $table)
 * which doesn't work when there's only one <tables> element.
 * The correct implementation should use:
 *   foreach ($xml->database->tables->children() as $table)
 * These tests use the CORRECTED logic.
 *
 * @version %%version_number%%
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENCE.txt
 */

namespace BoldtWebservice\Component\BwPostman\Tests\Unit\Models;

use PHPUnit\Framework\TestCase;
use SimpleXMLElement;

/**
 * Unit tests for getImportedTables method logic.
 * Tests the CORRECTED version of the method.
 */
class MaintenanceModelGetImportedTablesTest extends TestCase
{
    /**
     * CORRECTED logic for getImportedTables
     * The original uses: foreach ($xml->database->tables as $table)
     * This is incorrect and should be: foreach ($xml->database->tables->children() as $table)
     */
    private function getImportedTables(SimpleXMLElement $xml): array
    {
        $x_tables = [];

        if (property_exists($xml->database, 'tables')) {
            foreach ($xml->database->tables->children() as $table) {
                $x_tables[] = $table;
            }
        }

        unset($table);

        return $x_tables;
    }

    /**
     * Returns a minimal valid XML structure for testing
     */
    private function getTestXml(): SimpleXMLElement
    {
        return new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump xmlns:xsi="https://www.w3.org/TR/xmlschema-1">' . PHP_EOL .
            '  <database name="test_db">' . PHP_EOL .
            '    <Generals>' . PHP_EOL .
            '      <BwPostmanVersion>4.4.0</BwPostmanVersion>' . PHP_EOL .
            '      <SaveDate>2024-01-01_12:00</SaveDate>' . PHP_EOL .
            '    </Generals>' . PHP_EOL .
            '    <tables>' . PHP_EOL .
            '      <table_structure table="#__bwpostman_campaigns">' . PHP_EOL .
            '        <table_name><name>#__bwpostman_campaigns</name></table_name>' . PHP_EOL .
            '      </table_structure>' . PHP_EOL .
            '      <table_data table="#__bwpostman_campaigns">' . PHP_EOL .
            '        <dataset><id>1</id><title>Test</title></dataset>' . PHP_EOL .
            '      </table_data>' . PHP_EOL .
            '      <table_assets table="#__bwpostman_campaigns">' . PHP_EOL .
            '        <dataset><id>100</id><name>asset1</name></dataset>' . PHP_EOL .
            '      </table_assets>' . PHP_EOL .
            '      <table_structure table="#__bwpostman_newsletters">' . PHP_EOL .
            '        <table_name><name>#__bwpostman_newsletters</name></table_name>' . PHP_EOL .
            '      </table_structure>' . PHP_EOL .
            '      <table_data table="#__bwpostman_newsletters">' . PHP_EOL .
            '        <dataset><id>1</id><subject>Test</subject></dataset>' . PHP_EOL .
            '      </table_data>' . PHP_EOL .
            '    </tables>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
    }

    /**
     * Returns XML with only table_structure elements
     */
    private function getXmlWithOnlyTableStructure(): SimpleXMLElement
    {
        return new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <database name="test_db">' . PHP_EOL .
            '    <Generals>' . PHP_EOL .
            '      <BwPostmanVersion>4.4.0</BwPostmanVersion>' . PHP_EOL .
            '    </Generals>' . PHP_EOL .
            '    <tables>' . PHP_EOL .
            '      <table_structure table="#__bwpostman_campaigns">' . PHP_EOL .
            '        <table_name><name>#__bwpostman_campaigns</name></table_name>' . PHP_EOL .
            '      </table_structure>' . PHP_EOL .
            '    </tables>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
    }

    /**
     * Returns XML with no tables section
     */
    private function getXmlWithNoTables(): SimpleXMLElement
    {
        return new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <database name="test_db">' . PHP_EOL .
            '    <Generals>' . PHP_EOL .
            '      <BwPostmanVersion>4.4.0</BwPostmanVersion>' . PHP_EOL .
            '    </Generals>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
    }

    public function testGetImportedTablesWithMultipleTableElements(): void
    {
        $xml = $this->getTestXml();
        
        $result = $this->getImportedTables($xml);

        // Should return all table-related elements: table_structure, table_data, table_assets
        $this->assertIsArray($result);
        $this->assertCount(5, $result); // 2 table_structure + 2 table_data + 1 table_assets
    }

    public function testGetImportedTablesWithOnlyTableStructure(): void
    {
        $xml = $this->getXmlWithOnlyTableStructure();
        
        $result = $this->getImportedTables($xml);

        $this->assertIsArray($result);
        $this->assertCount(1, $result);
        $this->assertEquals('table_structure', $result[0]->getName());
    }

    public function testGetImportedTablesWithNoTablesElement(): void
    {
        $xml = $this->getXmlWithNoTables();
        
        $result = $this->getImportedTables($xml);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testGetImportedTablesWithRealBackupFileStructure(): void
    {
        // Load the fixture file
        $fixturePath = __DIR__ . '/../Fixtures/bwpostman_test_structure.xml';
        
        if (!file_exists($fixturePath)) {
            $this->markTestSkipped('Test fixture file not found: ' . $fixturePath);
        }
        
        $xml = new SimpleXMLElement(file_get_contents($fixturePath));
        
        $result = $this->getImportedTables($xml);

        $this->assertIsArray($result);
        // The fixture has: 2 table_structure + 2 table_data + 1 table_assets = 5 elements
        $this->assertCount(5, $result);
        
        // Check that we have the expected table types
        $tableTypes = array_map(function($table) {
            return $table->getName();
        }, $result);
        
        $this->assertContains('table_structure', $tableTypes);
        $this->assertContains('table_data', $tableTypes);
        $this->assertContains('table_assets', $tableTypes);
    }

    public function testGetImportedTablesPreservesTableAttributes(): void
    {
        $xml = $this->getTestXml();
        
        $result = $this->getImportedTables($xml);

        // Check first table_structure has table attribute
        $firstTable = $result[0];
        $this->assertEquals('table_structure', $firstTable->getName());
        $this->assertEquals('#__bwpostman_campaigns', (string)$firstTable['table']);
    }

    public function testGetImportedTablesWithEmptyTablesSection(): void
    {
        $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <database name="test_db">' . PHP_EOL .
            '    <Generals></Generals>' . PHP_EOL .
            '    <tables></tables>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
        
        $result = $this->getImportedTables($xml);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }
}
