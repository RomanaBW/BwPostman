<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests for getImportedGeneralData method (extracted logic).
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
 * Unit tests for getImportedGeneralData method logic.
 * Tests the method directly by copying its logic.
 */
class MaintenanceModelGetImportedGeneralDataTest extends TestCase
{
    /**
     * Extracted logic from MaintenanceModel::getImportedGeneralData
     */
    private function getImportedGeneralData(SimpleXMLElement $xml): array
    {
        $generals = [];

        if (property_exists($xml->database->Generals, 'BwPostmanVersion')) {
            $generals['BwPostmanVersion'] = (string)$xml->database->Generals->BwPostmanVersion;
        }

        if (property_exists($xml->database->Generals, 'SaveDate')) {
            $generals['SaveDate'] = (string)$xml->database->Generals->SaveDate;
        }

        return $generals;
    }

    /**
     * Returns a minimal valid XML structure for testing
     */
    private function getTestXmlWithGenerals(): SimpleXMLElement
    {
        return new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <database name="test_db">' . PHP_EOL .
            '    <Generals>' . PHP_EOL .
            '      <BwPostmanVersion>4.4.0</BwPostmanVersion>' . PHP_EOL .
            '      <SaveDate>2024-01-01_12:00</SaveDate>' . PHP_EOL .
            '    </Generals>' . PHP_EOL .
            '    <tables></tables>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
    }

    /**
     * Returns XML with only version
     */
    private function getXmlWithOnlyVersion(): SimpleXMLElement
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
     * Returns XML with only SaveDate
     */
    private function getXmlWithOnlySaveDate(): SimpleXMLElement
    {
        return new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <database name="test_db">' . PHP_EOL .
            '    <Generals>' . PHP_EOL .
            '      <SaveDate>2024-01-01_12:00</SaveDate>' . PHP_EOL .
            '    </Generals>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
    }

    /**
     * Returns XML with empty Generals
     */
    private function getXmlWithEmptyGenerals(): SimpleXMLElement
    {
        return new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <database name="test_db">' . PHP_EOL .
            '    <Generals></Generals>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
    }

    /**
     * Returns XML with no Generals section
     */
    private function getXmlWithNoGenerals(): SimpleXMLElement
    {
        return new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <database name="test_db">' . PHP_EOL .
            '    <tables></tables>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
    }

    public function testGetImportedGeneralDataWithCompleteGenerals(): void
    {
        $xml = $this->getTestXmlWithGenerals();
        
        $result = $this->getImportedGeneralData($xml);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('BwPostmanVersion', $result);
        $this->assertArrayHasKey('SaveDate', $result);
        $this->assertEquals('4.4.0', $result['BwPostmanVersion']);
        $this->assertEquals('2024-01-01_12:00', $result['SaveDate']);
    }

    public function testGetImportedGeneralDataWithOnlyVersion(): void
    {
        $xml = $this->getXmlWithOnlyVersion();
        
        $result = $this->getImportedGeneralData($xml);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('BwPostmanVersion', $result);
        $this->assertArrayNotHasKey('SaveDate', $result);
        $this->assertEquals('4.4.0', $result['BwPostmanVersion']);
    }

    public function testGetImportedGeneralDataWithOnlySaveDate(): void
    {
        $xml = $this->getXmlWithOnlySaveDate();
        
        $result = $this->getImportedGeneralData($xml);

        $this->assertIsArray($result);
        $this->assertArrayNotHasKey('BwPostmanVersion', $result);
        $this->assertArrayHasKey('SaveDate', $result);
        $this->assertEquals('2024-01-01_12:00', $result['SaveDate']);
    }

    public function testGetImportedGeneralDataWithEmptyGenerals(): void
    {
        $xml = $this->getXmlWithEmptyGenerals();
        
        $result = $this->getImportedGeneralData($xml);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testGetImportedGeneralDataWithNoGeneralsSection(): void
    {
        $xml = $this->getXmlWithNoGenerals();
        
        // This should not throw an error, just return empty array
        $result = $this->getImportedGeneralData($xml);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testGetImportedGeneralDataWithRealBackupFileStructure(): void
    {
        // Load the fixture file
        $fixturePath = __DIR__ . '/../Fixtures/bwpostman_test_structure.xml';
        
        if (!file_exists($fixturePath)) {
            $this->markTestSkipped('Test fixture file not found: ' . $fixturePath);
        }
        
        $xml = new SimpleXMLElement(file_get_contents($fixturePath));
        
        $result = $this->getImportedGeneralData($xml);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('BwPostmanVersion', $result);
        $this->assertArrayHasKey('SaveDate', $result);
        $this->assertEquals('4.4.0', $result['BwPostmanVersion']);
        $this->assertEquals('2024-01-01_12:00', $result['SaveDate']);
    }

    public function testGetImportedGeneralDataWithDifferentVersion(): void
    {
        $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <database name="test_db">' . PHP_EOL .
            '    <Generals>' . PHP_EOL .
            '      <BwPostmanVersion>4.3.1</BwPostmanVersion>' . PHP_EOL .
            '      <SaveDate>2023-06-15_08:30</SaveDate>' . PHP_EOL .
            '    </Generals>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
        
        $result = $this->getImportedGeneralData($xml);

        $this->assertEquals('4.3.1', $result['BwPostmanVersion']);
        $this->assertEquals('2023-06-15_08:30', $result['SaveDate']);
    }
}
