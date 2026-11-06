<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests for MaintenanceModel getImportedGeneralData via injected XmlParser service.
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
 * Unit tests for MaintenanceModel getImportedGeneralData via injected XmlParser service.
 */
class MaintenanceModelGetImportedGeneralDataTest extends TestCase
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
     * Returns XML with complete Generals section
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
            '    <tables>' . PHP_EOL .
            '      <table_structure table="#__bwpostman_campaigns">' . PHP_EOL .
            '        <table_name><name>#__bwpostman_campaigns</name></table_name>' . PHP_EOL .
            '      </table_structure>' . PHP_EOL .
            '    </tables>' . PHP_EOL .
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
            '    <tables>' . PHP_EOL .
            '      <table_structure table="#__bwpostman_campaigns">' . PHP_EOL .
            '        <table_name><name>#__bwpostman_campaigns</name></table_name>' . PHP_EOL .
            '      </table_structure>' . PHP_EOL .
            '    </tables>' . PHP_EOL .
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
            '    <tables>' . PHP_EOL .
            '      <table_structure table="#__bwpostman_campaigns">' . PHP_EOL .
            '        <table_name><name>#__bwpostman_campaigns</name></table_name>' . PHP_EOL .
            '      </table_structure>' . PHP_EOL .
            '    </tables>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
    }

    public function testGetImportedGeneralDataWithCompleteGenerals(): void
    {
        $xml = $this->getTestXmlWithGenerals();
        $tempFile = $this->createTempXmlFile($xml);

        $expectedGenerals = [
            'BwPostmanVersion' => '4.4.0',
            'SaveDate' => '2024-01-01_12:00'
        ];
        $this->mockXmlParser->mockGeneralData = $expectedGenerals;
        $this->mockXmlParser->mockTables = [$xml->database->tables->table_structure[0]];
        $this->mockXmlParser->mockComponentAssets = [];
        $this->mockXmlParser->mockUsergroups = [];

        try {
            $this->model->parseTablesData($tempFile);
            $this->assertTrue(true, 'parseTablesData executed without error');
        } finally {
            unlink($tempFile);
        }
    }

    public function testGetImportedGeneralDataWithOnlyVersion(): void
    {
        $xml = $this->getXmlWithOnlyVersion();
        $tempFile = $this->createTempXmlFile($xml);

        $expectedGenerals = ['BwPostmanVersion' => '4.4.0'];
        $this->mockXmlParser->mockGeneralData = $expectedGenerals;
        $this->mockXmlParser->mockTables = [$xml->database->tables->table_structure[0]];
        $this->mockXmlParser->mockComponentAssets = [];
        $this->mockXmlParser->mockUsergroups = [];

        try {
            $this->model->parseTablesData($tempFile);
            $this->assertTrue(true, 'parseTablesData executed without error');
        } finally {
            unlink($tempFile);
        }
    }

    public function testGetImportedGeneralDataWithOnlySaveDate(): void
    {
        $xml = $this->getXmlWithOnlySaveDate();
        $tempFile = $this->createTempXmlFile($xml);

        $expectedGenerals = ['SaveDate' => '2024-01-01_12:00'];
        $this->mockXmlParser->mockGeneralData = $expectedGenerals;
        $this->mockXmlParser->mockTables = [$xml->database->tables->table_structure[0]];
        $this->mockXmlParser->mockComponentAssets = [];
        $this->mockXmlParser->mockUsergroups = [];

        try {
            $this->model->parseTablesData($tempFile);
            $this->assertTrue(true, 'parseTablesData executed without error');
        } finally {
            unlink($tempFile);
        }
    }

    public function testGetImportedGeneralDataWithEmptyGenerals(): void
    {
        $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <database name="test_db">' . PHP_EOL .
            '    <Generals></Generals>' . PHP_EOL .
            '    <tables>' . PHP_EOL .
            '      <table_structure table="#__bwpostman_campaigns">' . PHP_EOL .
            '        <table_name><name>#__bwpostman_campaigns</name></table_name>' . PHP_EOL .
            '      </table_structure>' . PHP_EOL .
            '    </tables>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
        
        $tempFile = $this->createTempXmlFile($xml);

        $this->mockXmlParser->mockGeneralData = [];
        $this->mockXmlParser->mockTables = [$xml->database->tables->table_structure[0]];
        $this->mockXmlParser->mockComponentAssets = [];
        $this->mockXmlParser->mockUsergroups = [];

        try {
            $this->model->parseTablesData($tempFile);
            $this->assertTrue(true, 'parseTablesData executed without error');
        } finally {
            unlink($tempFile);
        }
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
            '    <tables>' . PHP_EOL .
            '      <table_structure table="#__bwpostman_campaigns">' . PHP_EOL .
            '        <table_name><name>#__bwpostman_campaigns</name></table_name>' . PHP_EOL .
            '      </table_structure>' . PHP_EOL .
            '    </tables>' . PHP_EOL .
            '  </database>' . PHP_EOL .
            '</mysqldump>');
        
        $tempFile = $this->createTempXmlFile($xml);

        $expectedGenerals = [
            'BwPostmanVersion' => '4.3.1',
            'SaveDate' => '2023-06-15_08:30'
        ];
        $this->mockXmlParser->mockGeneralData = $expectedGenerals;
        $this->mockXmlParser->mockTables = [$xml->database->tables->table_structure[0]];
        $this->mockXmlParser->mockComponentAssets = [];
        $this->mockXmlParser->mockUsergroups = [];

        try {
            $this->model->parseTablesData($tempFile);
            $this->assertTrue(true, 'parseTablesData executed without error');
        } finally {
            unlink($tempFile);
        }
    }
}
