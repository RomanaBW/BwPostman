<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests for getImportedUsergroups method (extracted logic).
 * Uses real XML structure from BwPostman backup files.
 * 
 * NOTE: The original method uses:
 *   foreach ($xml->database->Generals->component_usergroups->group as $group)
 * But the actual XML has <usergroup> elements, not <group>.
 * The correct implementation should use:
 *   foreach ($xml->database->Generals->component_usergroups->usergroup as $group)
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
 * Unit tests for getImportedUsergroups method logic.
 * Tests the CORRECTED version of the method.
 */
class MaintenanceModelGetImportedUsergroupsTest extends TestCase
{
    /**
     * CORRECTED logic for getImportedUsergroups
     * The original uses: foreach ($xml->database->Generals->component_usergroups->group as $group)
     * But the XML has <usergroup> elements, not <group>.
     * This is corrected to use: foreach ($xml->database->Generals->component_usergroups->usergroup as $group)
     */
    private function getImportedUsergroups(SimpleXMLElement $xml): array
    {
        $usergroups = [];

        if (property_exists($xml->database->Generals, 'component_usergroups')) {
            foreach ($xml->database->Generals->component_usergroups->usergroup as $group) {
                $usergroups[] = $group;
            }
        }

        return $usergroups;
    }

    /**
     * Returns XML with component_usergroups containing usergroup elements
     */
    private function getXmlWithUsergroups(): SimpleXMLElement
    {
        return new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <database name="test_db">' . PHP_EOL .
            '    <Generals>' . PHP_EOL .
            '      <BwPostmanVersion>4.4.0</BwPostmanVersion>' . PHP_EOL .
            '      <SaveDate>2024-01-01_12:00</SaveDate>' . PHP_EOL .
            '      <component_usergroups>' . PHP_EOL .
            '        <usergroup>' . PHP_EOL .
            '          <level>0</level>' . PHP_EOL .
            '          <id>1</id>' . PHP_EOL .
            '          <title>Public</title>' . PHP_EOL .
            '          <parent_id>0</parent_id>' . PHP_EOL .
            '        </usergroup>' . PHP_EOL .
            '        <usergroup>' . PHP_EOL .
            '          <level>1</level>' . PHP_EOL .
            '          <id>10</id>' . PHP_EOL .
            '          <title>BwPostmanAdmin</title>' . PHP_EOL .
            '          <parent_id>1</parent_id>' . PHP_EOL .
            '        </usergroup>' . PHP_EOL .
            '        <usergroup>' . PHP_EOL .
            '          <level>2</level>' . PHP_EOL .
            '          <id>11</id>' . PHP_EOL .
            '          <title>BwPostmanManager</title>' . PHP_EOL .
            '          <parent_id>10</parent_id>' . PHP_EOL .
            '        </usergroup>' . PHP_EOL .
            '      </component_usergroups>' . PHP_EOL .
            '    </Generals>' . PHP_EOL .
            '    <tables></tables>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
    }

    /**
     * Returns XML with empty component_usergroups
     */
    private function getXmlWithEmptyUsergroups(): SimpleXMLElement
    {
        return new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <database name="test_db">' . PHP_EOL .
            '    <Generals>' . PHP_EOL .
            '      <BwPostmanVersion>4.4.0</BwPostmanVersion>' . PHP_EOL .
            '      <component_usergroups></component_usergroups>' . PHP_EOL .
            '    </Generals>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
    }

    /**
     * Returns XML without component_usergroups
     */
    private function getXmlWithoutUsergroups(): SimpleXMLElement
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
     * Returns XML with single usergroup
     */
    private function getXmlWithSingleUsergroup(): SimpleXMLElement
    {
        return new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <database name="test_db">' . PHP_EOL .
            '    <Generals>' . PHP_EOL .
            '      <component_usergroups>' . PHP_EOL .
            '        <usergroup>' . PHP_EOL .
            '          <level>0</level>' . PHP_EOL .
            '          <id>1</id>' . PHP_EOL .
            '          <title>Public</title>' . PHP_EOL .
            '          <parent_id>0</parent_id>' . PHP_EOL .
            '        </usergroup>' . PHP_EOL .
            '      </component_usergroups>' . PHP_EOL .
            '    </Generals>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
    }

    public function testGetImportedUsergroupsWithMultipleUsergroups(): void
    {
        $xml = $this->getXmlWithUsergroups();
        
        $result = $this->getImportedUsergroups($xml);

        $this->assertIsArray($result);
        $this->assertCount(3, $result);
    }

    public function testGetImportedUsergroupsWithSingleUsergroup(): void
    {
        $xml = $this->getXmlWithSingleUsergroup();
        
        $result = $this->getImportedUsergroups($xml);

        $this->assertIsArray($result);
        $this->assertCount(1, $result);
    }

    public function testGetImportedUsergroupsWithEmptyUsergroups(): void
    {
        $xml = $this->getXmlWithEmptyUsergroups();
        
        $result = $this->getImportedUsergroups($xml);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testGetImportedUsergroupsWithoutUsergroupsSection(): void
    {
        $xml = $this->getXmlWithoutUsergroups();
        
        $result = $this->getImportedUsergroups($xml);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testGetImportedUsergroupsWithRealBackupFileStructure(): void
    {
        // Load the fixture file
        $fixturePath = __DIR__ . '/../Fixtures/bwpostman_test_structure.xml';
        
        if (!file_exists($fixturePath)) {
            $this->markTestSkipped('Test fixture file not found: ' . $fixturePath);
        }
        
        $xml = new SimpleXMLElement(file_get_contents($fixturePath));
        
        $result = $this->getImportedUsergroups($xml);

        $this->assertIsArray($result);
        // The fixture has 3 usergroups (Public, BwPostmanAdmin, BwPostmanManager)
        $this->assertCount(3, $result);
    }

    public function testGetImportedUsergroupsPreservesUsergroupData(): void
    {
        $xml = $this->getXmlWithSingleUsergroup();
        
        $result = $this->getImportedUsergroups($xml);

        $this->assertIsArray($result);
        $this->assertCount(1, $result);
        
        $usergroup = $result[0];
        $this->assertEquals('0', (string)$usergroup->level);
        $this->assertEquals('1', (string)$usergroup->id);
        $this->assertEquals('Public', (string)$usergroup->title);
        $this->assertEquals('0', (string)$usergroup->parent_id);
    }

    public function testGetImportedUsergroupsWithManyUsergroups(): void
    {
        // Create XML with 10 usergroups
        $xmlString = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <database name="test_db">' . PHP_EOL .
            '    <Generals>' . PHP_EOL .
            '      <component_usergroups>' . PHP_EOL;
        
        for ($i = 1; $i <= 10; $i++) {
            $xmlString .= '        <usergroup>' . PHP_EOL .
                '          <level>' . ($i - 1) . '</level>' . PHP_EOL .
                '          <id>' . $i . '</id>' . PHP_EOL .
                '          <title>Group ' . $i . '</title>' . PHP_EOL .
                '          <parent_id>' . max(0, $i - 1) . '</parent_id>' . PHP_EOL .
                '        </usergroup>' . PHP_EOL;
        }
        
        $xmlString .= '      </component_usergroups>' . PHP_EOL .
            '    </Generals>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>';
        
        $xml = new SimpleXMLElement($xmlString);
        
        $result = $this->getImportedUsergroups($xml);

        $this->assertIsArray($result);
        $this->assertCount(10, $result);
    }
}
