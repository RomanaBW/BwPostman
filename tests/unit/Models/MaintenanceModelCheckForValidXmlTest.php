<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests for checkForValidXML method (extracted logic).
 * Uses real XML structure from BwPostman backup files.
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
 * Unit tests for checkForValidXML method logic.
 * Tests the method directly by copying its logic.
 */
class MaintenanceModelCheckForValidXmlTest extends TestCase
{
    /**
     * Extracted logic from MaintenanceModel::checkForValidXML
     * Note: The original method accepts SimpleXMLElement or null
     */
    private function checkForValidXML(?SimpleXMLElement $xml, string $file): void
    {
        if (!is_object($xml)) {
            throw new \Exception("Invalid XML in file: " . $file, 1013);
        }

        if (!property_exists($xml, 'database')) {
            throw new \Exception("Wrong file type in file: " . $file, 1014);
        }
    }

    /**
     * Returns a valid XML structure with database element
     */
    private function getValidXml(): SimpleXMLElement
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

    /**
     * Returns XML without database element (wrong structure)
     */
    private function getXmlWithoutDatabase(): SimpleXMLElement
    {
        return new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <some_other_element>content</some_other_element>' . PHP_EOL .
            '</mysqldump>');
    }

    public function testCheckForValidXmlWithValidXml(): void
    {
        $xml = $this->getValidXml();
        $file = '/path/to/file.xml';
        
        // Should not throw an exception
        $this->checkForValidXML($xml, $file);
        $this->assertTrue(true);
    }

    public function testCheckForValidXmlWithNull(): void
    {
        $file = '/path/to/file.xml';
        
        $this->expectException(\Exception::class);
        $this->expectExceptionCode(1013);
        $this->checkForValidXML(null, $file);
    }

    public function testCheckForValidXmlWithMissingDatabaseProperty(): void
    {
        $xml = $this->getXmlWithoutDatabase();
        $file = '/path/to/file.xml';
        
        $this->expectException(\Exception::class);
        $this->expectExceptionCode(1014);
        $this->checkForValidXML($xml, $file);
    }

    public function testCheckForValidXmlWithRealBackupFileStructure(): void
    {
        // Load the fixture file
        $fixturePath = __DIR__ . '/../Fixtures/bwpostman_test_structure.xml';
        
        if (!file_exists($fixturePath)) {
            $this->markTestSkipped('Test fixture file not found: ' . $fixturePath);
        }
        
        $xml = new SimpleXMLElement(file_get_contents($fixturePath));
        $file = $fixturePath;
        
        // Should not throw an exception
        $this->checkForValidXML($xml, $file);
        $this->assertTrue(true);
    }

    public function testCheckForValidXmlWithEmptyDatabaseElement(): void
    {
        $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <database name="test_db"></database>' . PHP_EOL .
            '</mysqldump>');
        $file = '/path/to/file.xml';
        
        // Should not throw an exception - database exists
        $this->checkForValidXML($xml, $file);
        $this->assertTrue(true);
    }

    public function testCheckForValidXmlWithDatabaseAsRootElementFails(): void
    {
        // Test with database as root element - this should FAIL
        // because the check expects a 'database' property, but when database is root,
        // the xml object itself IS the database, so it doesn't have a 'database' property
        $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<database name="test_db">' . PHP_EOL .
            '  <Generals>' . PHP_EOL .
            '    <BwPostmanVersion>4.4.0</BwPostmanVersion>' . PHP_EOL .
            '  </Generals>' . PHP_EOL .
            '</database>');
        $file = '/path/to/file.xml';
        
        // This should throw an exception because the root element doesn't have a 'database' property
        $this->expectException(\Exception::class);
        $this->expectExceptionCode(1014);
        $this->checkForValidXML($xml, $file);
    }
}
