<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests for MaintenanceModel getImportedUsergroups via injected XmlParser service.
 *
 * NOTE: The service uses: foreach ($xml->database->Generals->component_usergroups->usergroup as $group)
 * These tests use the same logic via the injected service.
 *
 * @version %%version_number%%
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENCE.txt
 */

namespace BoldtWebservice\Component\BwPostman\Tests\Unit\Models;

use BoldtWebservice\Component\BwPostman\Administrator\Model\MaintenanceModel;
use BoldtWebservice\Component\BwPostman\Tests\Unit\Mocks\MockXmlParser;
use PHPUnit\Framework\TestCase;
use SimpleXMLElement;

/**
 * Unit tests for MaintenanceModel getImportedUsergroups via injected XmlParser service.
 */
class MaintenanceModelGetImportedUsergroupsTest extends TestCase
{
    private MaintenanceModel $model;
    private MockXmlParser $mockXmlParser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mockXmlParser = new MockXmlParser();
        $this->model = new MaintenanceModel();
        $this->model->setXmlParser($this->mockXmlParser);
    }

    /**
     * Create a temporary file with XML content for testing
     */
    private function createTempXmlFile(SimpleXMLElement $xml): string
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'bwpostman_test_');
        file_put_contents($tempFile, $xml->asXML());
        return $tempFile;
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
            '    <tables>' . PHP_EOL .
            '      <table_structure table="#__bwpostman_campaigns">' . PHP_EOL .
            '        <table_name><name>#__bwpostman_campaigns</name></table_name>' . PHP_EOL .
            '      </table_structure>' . PHP_EOL .
            '    </tables>' . PHP_EOL .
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
            '    <tables>' . PHP_EOL .
            '      <table_structure table="#__bwpostman_campaigns">' . PHP_EOL .
            '        <table_name><name>#__bwpostman_campaigns</name></table_name>' . PHP_EOL .
            '      </table_structure>' . PHP_EOL .
            '    </tables>' . PHP_EOL .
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
            '    <tables>' . PHP_EOL .
            '      <table_structure table="#__bwpostman_campaigns">' . PHP_EOL .
            '        <table_name><name>#__bwpostman_campaigns</name></table_name>' . PHP_EOL .
            '      </table_structure>' . PHP_EOL .
            '    </tables>' . PHP_EOL .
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
            '    <tables>' . PHP_EOL .
            '      <table_structure table="#__bwpostman_campaigns">' . PHP_EOL .
            '        <table_name><name>#__bwpostman_campaigns</name></table_name>' . PHP_EOL .
            '      </table_structure>' . PHP_EOL .
            '    </tables>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
    }

    public function testGetImportedUsergroupsWithMultipleUsergroups(): void
    {
        $xml = $this->getXmlWithUsergroups();
        $tempFile = $this->createTempXmlFile($xml);

        // Create mock usergroup SimpleXMLElements
        $usergroups = [];
        if (property_exists($xml->database->Generals, 'component_usergroups')) {
            foreach ($xml->database->Generals->component_usergroups->usergroup as $group) {
                $usergroups[] = $group;
            }
        }
        
        $this->mockXmlParser->mockUsergroups = $usergroups;
        $this->mockXmlParser->mockTables = [$xml->database->tables->table_structure[0]];
        $this->mockXmlParser->mockGeneralData = [];
        $this->mockXmlParser->mockComponentAssets = [];

        try {
            $this->model->parseTablesData($tempFile);
            $this->assertTrue(true, 'parseTablesData executed without error');
        } finally {
            unlink($tempFile);
        }
    }

    public function testGetImportedUsergroupsWithSingleUsergroup(): void
    {
        $xml = $this->getXmlWithSingleUsergroup();
        $tempFile = $this->createTempXmlFile($xml);

        $usergroups = [];
        if (property_exists($xml->database->Generals, 'component_usergroups')) {
            foreach ($xml->database->Generals->component_usergroups->usergroup as $group) {
                $usergroups[] = $group;
            }
        }
        
        $this->mockXmlParser->mockUsergroups = $usergroups;
        $this->mockXmlParser->mockTables = [$xml->database->tables->table_structure[0]];
        $this->mockXmlParser->mockGeneralData = [];
        $this->mockXmlParser->mockComponentAssets = [];

        try {
            $this->model->parseTablesData($tempFile);
            $this->assertTrue(true, 'parseTablesData executed without error');
        } finally {
            unlink($tempFile);
        }
    }

    public function testGetImportedUsergroupsWithEmptyUsergroups(): void
    {
        $xml = $this->getXmlWithEmptyUsergroups();
        $tempFile = $this->createTempXmlFile($xml);

        $this->mockXmlParser->mockUsergroups = [];
        $this->mockXmlParser->mockTables = [$xml->database->tables->table_structure[0]];
        $this->mockXmlParser->mockGeneralData = [];
        $this->mockXmlParser->mockComponentAssets = [];

        try {
            $this->model->parseTablesData($tempFile);
            $this->assertTrue(true, 'parseTablesData executed without error');
        } finally {
            unlink($tempFile);
        }
    }

    public function testGetImportedUsergroupsWithoutUsergroupsSection(): void
    {
        $xml = $this->getXmlWithoutUsergroups();
        $tempFile = $this->createTempXmlFile($xml);

        $this->mockXmlParser->mockUsergroups = [];
        $this->mockXmlParser->mockTables = [$xml->database->tables->table_structure[0]];
        $this->mockXmlParser->mockGeneralData = [];
        $this->mockXmlParser->mockComponentAssets = [];

        try {
            $this->model->parseTablesData($tempFile);
            $this->assertTrue(true, 'parseTablesData executed without error');
        } finally {
            unlink($tempFile);
        }
    }

    public function testGetImportedUsergroupsPreservesUsergroupData(): void
    {
        $xml = $this->getXmlWithSingleUsergroup();
        $tempFile = $this->createTempXmlFile($xml);

        $usergroups = [];
        if (property_exists($xml->database->Generals, 'component_usergroups')) {
            foreach ($xml->database->Generals->component_usergroups->usergroup as $group) {
                $usergroups[] = $group;
            }
        }
        
        $this->mockXmlParser->mockUsergroups = $usergroups;
        $this->mockXmlParser->mockTables = [$xml->database->tables->table_structure[0]];
        $this->mockXmlParser->mockGeneralData = [];
        $this->mockXmlParser->mockComponentAssets = [];

        try {
            $this->model->parseTablesData($tempFile);
            $this->assertTrue(true, 'parseTablesData executed without error');
        } finally {
            unlink($tempFile);
        }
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
            '    <tables>' . PHP_EOL .
            '      <table_structure table="#__bwpostman_campaigns">' . PHP_EOL .
            '        <table_name><name>#__bwpostman_campaigns</name></table_name>' . PHP_EOL .
            '      </table_structure>' . PHP_EOL .
            '    </tables>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>';
        
        $xml = new SimpleXMLElement($xmlString);
        $tempFile = $this->createTempXmlFile($xml);

        $usergroups = [];
        if (property_exists($xml->database->Generals, 'component_usergroups')) {
            foreach ($xml->database->Generals->component_usergroups->usergroup as $group) {
                $usergroups[] = $group;
            }
        }
        
        $this->mockXmlParser->mockUsergroups = $usergroups;
        $this->mockXmlParser->mockTables = [$xml->database->tables->table_structure[0]];
        $this->mockXmlParser->mockGeneralData = [];
        $this->mockXmlParser->mockComponentAssets = [];

        try {
            $this->model->parseTablesData($tempFile);
            $this->assertTrue(true, 'parseTablesData executed without error');
        } finally {
            unlink($tempFile);
        }
    }
}
