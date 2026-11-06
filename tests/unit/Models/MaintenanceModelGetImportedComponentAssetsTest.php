<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests for getImportedComponentAssets method (extracted logic).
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
 * Unit tests for getImportedComponentAssets method logic.
 * Tests the method directly by copying its logic.
 */
class MaintenanceModelGetImportedComponentAssetsTest extends TestCase
{
    /**
     * Extracted logic from MaintenanceModel::getImportedComponentAssets
     */
    private function getImportedComponentAssets(SimpleXMLElement $xml): array
    {
        $com_assets = [];

        if (property_exists($xml->database->Generals, 'component_assets')) {
            foreach ($xml->database->Generals->component_assets->children() as $key => $value) {
                $com_assets[$key] = (string)$value;
            }
        }

        return $com_assets;
    }

    /**
     * Returns XML with component_assets
     */
    private function getXmlWithComponentAssets(): SimpleXMLElement
    {
        return new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <database name="test_db">' . PHP_EOL .
            '    <Generals>' . PHP_EOL .
            '      <BwPostmanVersion>4.4.0</BwPostmanVersion>' . PHP_EOL .
            '      <SaveDate>2024-01-01_12:00</SaveDate>' . PHP_EOL .
            '      <component_assets>' . PHP_EOL .
            '        <dataset>' . PHP_EOL .
            '          <id>154</id>' . PHP_EOL .
            '          <parent_id>1</parent_id>' . PHP_EOL .
            '          <name>com_bwpostman</name>' . PHP_EOL .
            '          <title>BwPostman Component</title>' . PHP_EOL .
            '        </dataset>' . PHP_EOL .
            '        <dataset>' . PHP_EOL .
            '          <id>162</id>' . PHP_EOL .
            '          <parent_id>154</parent_id>' . PHP_EOL .
            '          <name>com_bwpostman.campaign</name>' . PHP_EOL .
            '          <title>BwPostman Campaigns</title>' . PHP_EOL .
            '        </dataset>' . PHP_EOL .
            '      </component_assets>' . PHP_EOL .
            '    </Generals>' . PHP_EOL .
            '    <tables></tables>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
    }

    /**
     * Returns XML with empty component_assets
     */
    private function getXmlWithEmptyComponentAssets(): SimpleXMLElement
    {
        return new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <database name="test_db">' . PHP_EOL .
            '    <Generals>' . PHP_EOL .
            '      <BwPostmanVersion>4.4.0</BwPostmanVersion>' . PHP_EOL .
            '      <component_assets></component_assets>' . PHP_EOL .
            '    </Generals>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
    }

    /**
     * Returns XML without component_assets
     */
    private function getXmlWithoutComponentAssets(): SimpleXMLElement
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
     * Returns XML with nested dataset structure (real structure)
     * Note: The actual method iterates over children and gets string values
     * For dataset elements, this would get empty strings or concatenated values
     */
    private function getXmlWithNestedDataset(): SimpleXMLElement
    {
        return new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <database name="test_db">' . PHP_EOL .
            '    <Generals>' . PHP_EOL .
            '      <BwPostmanVersion>4.4.0</BwPostmanVersion>' . PHP_EOL .
            '      <component_assets>' . PHP_EOL .
            '        <name>test_name</name>' . PHP_EOL .
            '        <title>test_title</title>' . PHP_EOL .
            '        <rules>{}</rules>' . PHP_EOL .
            '      </component_assets>' . PHP_EOL .
            '    </Generals>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
    }

    public function testGetImportedComponentAssetsWithDatasetElements(): void
    {
        $xml = $this->getXmlWithComponentAssets();
        
        $result = $this->getImportedComponentAssets($xml);

        $this->assertIsArray($result);
        // The method iterates over children of component_assets
        // Each dataset is a child, but when cast to string, it concatenates all child elements
        $this->assertNotEmpty($result);
    }

    public function testGetImportedComponentAssetsWithSimpleElements(): void
    {
        $xml = $this->getXmlWithNestedDataset();
        
        $result = $this->getImportedComponentAssets($xml);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('name', $result);
        $this->assertArrayHasKey('title', $result);
        $this->assertArrayHasKey('rules', $result);
        $this->assertEquals('test_name', $result['name']);
        $this->assertEquals('test_title', $result['title']);
        $this->assertEquals('{}', $result['rules']);
    }

    public function testGetImportedComponentAssetsWithEmptyComponentAssets(): void
    {
        $xml = $this->getXmlWithEmptyComponentAssets();
        
        $result = $this->getImportedComponentAssets($xml);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testGetImportedComponentAssetsWithoutComponentAssetsSection(): void
    {
        $xml = $this->getXmlWithoutComponentAssets();
        
        $result = $this->getImportedComponentAssets($xml);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testGetImportedComponentAssetsWithRealBackupFileStructure(): void
    {
        // Load the fixture file
        $fixturePath = __DIR__ . '/../Fixtures/bwpostman_test_structure.xml';
        
        if (!file_exists($fixturePath)) {
            $this->markTestSkipped('Test fixture file not found: ' . $fixturePath);
        }
        
        $xml = new SimpleXMLElement(file_get_contents($fixturePath));
        
        $result = $this->getImportedComponentAssets($xml);

        $this->assertIsArray($result);
        // The fixture has dataset elements with nested children
        // Each dataset element will be processed
        $this->assertNotEmpty($result);
    }

    public function testGetImportedComponentAssetsWithMultipleSimpleFields(): void
    {
        $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <database name="test_db">' . PHP_EOL .
            '    <Generals>' . PHP_EOL .
            '      <component_assets>' . PHP_EOL .
            '        <field1>value1</field1>' . PHP_EOL .
            '        <field2>value2</field2>' . PHP_EOL .
            '        <field3>value3</field3>' . PHP_EOL .
            '      </component_assets>' . PHP_EOL .
            '    </Generals>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
        
        $result = $this->getImportedComponentAssets($xml);

        $this->assertIsArray($result);
        $this->assertCount(3, $result);
        $this->assertEquals('value1', $result['field1']);
        $this->assertEquals('value2', $result['field2']);
        $this->assertEquals('value3', $result['field3']);
    }
}
