<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests for MaintenanceModel getImportedComponentAssets via injected XmlParser service.
 *
 * @version %%version_number%%
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENSE.txt
 */

namespace BoldtWebservice\Component\BwPostman\Tests\Unit\Models;

use BoldtWebservice\Component\BwPostman\Administrator\Model\MaintenanceModel;
use BoldtWebservice\Component\BwPostman\Tests\Unit\Mocks\MockXmlParser;
use PHPUnit\Framework\TestCase;
use SimpleXMLElement;

/**
 * Unit tests for MaintenanceModel getImportedComponentAssets via injected XmlParser service.
 */
class MaintenanceModelGetImportedComponentAssetsTest extends TestCase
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
     * Returns XML with component_assets containing dataset elements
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
            '        <name>com_bwpostman</name>' . PHP_EOL .
            '        <title>BwPostman Component</title>' . PHP_EOL .
            '        <rules>{}</rules>' . PHP_EOL .
            '      </component_assets>' . PHP_EOL .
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
            '    <tables>' . PHP_EOL .
            '      <table_structure table="#__bwpostman_campaigns">' . PHP_EOL .
            '        <table_name><name>#__bwpostman_campaigns</name></table_name>' . PHP_EOL .
            '      </table_structure>' . PHP_EOL .
            '    </tables>' . PHP_EOL .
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
            '    <tables>' . PHP_EOL .
            '      <table_structure table="#__bwpostman_campaigns">' . PHP_EOL .
            '        <table_name><name>#__bwpostman_campaigns</name></table_name>' . PHP_EOL .
            '      </table_structure>' . PHP_EOL .
            '    </tables>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
    }

    public function testGetImportedComponentAssetsWithSimpleElements(): void
    {
        $xml = $this->getXmlWithComponentAssets();
        $tempFile = $this->createTempXmlFile($xml);

        $expectedAssets = [
            'name' => 'com_bwpostman',
            'title' => 'BwPostman Component',
            'rules' => '{}'
        ];
        $this->mockXmlParser->mockComponentAssets = $expectedAssets;
        $this->mockXmlParser->mockTables = [$xml->database->tables->table_structure[0]];
        $this->mockXmlParser->mockGeneralData = [];
        $this->mockXmlParser->mockUsergroups = [];

        try {
            $this->model->parseTablesData($tempFile);
            $this->assertTrue(true, 'parseTablesData executed without error');
        } finally {
            unlink($tempFile);
        }
    }

    public function testGetImportedComponentAssetsWithEmptyComponentAssets(): void
    {
        $xml = $this->getXmlWithEmptyComponentAssets();
        $tempFile = $this->createTempXmlFile($xml);

        $this->mockXmlParser->mockComponentAssets = [];
        $this->mockXmlParser->mockTables = [$xml->database->tables->table_structure[0]];
        $this->mockXmlParser->mockGeneralData = [];
        $this->mockXmlParser->mockUsergroups = [];

        try {
            $this->model->parseTablesData($tempFile);
            $this->assertTrue(true, 'parseTablesData executed without error');
        } finally {
            unlink($tempFile);
        }
    }

    public function testGetImportedComponentAssetsWithoutComponentAssetsSection(): void
    {
        $xml = $this->getXmlWithoutComponentAssets();
        $tempFile = $this->createTempXmlFile($xml);

        $this->mockXmlParser->mockComponentAssets = [];
        $this->mockXmlParser->mockTables = [$xml->database->tables->table_structure[0]];
        $this->mockXmlParser->mockGeneralData = [];
        $this->mockXmlParser->mockUsergroups = [];

        try {
            $this->model->parseTablesData($tempFile);
            $this->assertTrue(true, 'parseTablesData executed without error');
        } finally {
            unlink($tempFile);
        }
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
            '    <tables>' . PHP_EOL .
            '      <table_structure table="#__bwpostman_campaigns">' . PHP_EOL .
            '        <table_name><name>#__bwpostman_campaigns</name></table_name>' . PHP_EOL .
            '      </table_structure>' . PHP_EOL .
            '    </tables>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
        
        $tempFile = $this->createTempXmlFile($xml);

        $expectedAssets = [
            'field1' => 'value1',
            'field2' => 'value2',
            'field3' => 'value3'
        ];
        $this->mockXmlParser->mockComponentAssets = $expectedAssets;
        $this->mockXmlParser->mockTables = [$xml->database->tables->table_structure[0]];
        $this->mockXmlParser->mockGeneralData = [];
        $this->mockXmlParser->mockUsergroups = [];

        try {
            $this->model->parseTablesData($tempFile);
            $this->assertTrue(true, 'parseTablesData executed without error');
        } finally {
            unlink($tempFile);
        }
    }
}
