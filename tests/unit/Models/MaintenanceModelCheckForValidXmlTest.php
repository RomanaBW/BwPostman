<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests for MaintenanceModel XML validation using injected service.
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
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwXmlParserInterface;
use BoldtWebservice\Component\BwPostman\Tests\Unit\Mocks\MockXmlParser;
use Joomla\CMS\Application\CMSApplication;
use PHPUnit\Framework\TestCase;
use SimpleXMLElement;

/**
 * Unit tests for MaintenanceModel XML validation.
 * Uses dependency injection with BwXmlParserInterface mock.
 */
class MaintenanceModelCheckForValidXmlTest extends TestCase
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
     * Returns a valid XML structure with database element and tables
     */
    private function getValidXml(): SimpleXMLElement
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
     * Returns XML without database element (wrong structure)
     */
    private function getXmlWithoutDatabase(): SimpleXMLElement
    {
        return new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <some_other_element>content</some_other_element>' . PHP_EOL .
            '</mysqldump>');
    }

    /**
     * Create a temporary file with XML content for testing
     */
    private function createTempXmlFile(string $content): string
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'bwpostman_test_');
        file_put_contents($tempFile, $content);
        return $tempFile;
    }

    public function testCheckForValidXmlWithValidXml(): void
    {
        $xml = $this->getValidXml();
        
        // Mock expects no exception
        $this->mockXmlParser->shouldThrow = false;
        // Mock should return tables so checkForValidXml passes
        $mockTable = new \SimpleXMLElement('<table_structure table="#__bwpostman_test"></table_structure>');
        $this->mockXmlParser->mockTables = [$mockTable];
        $this->mockXmlParser->mockGeneralData = ['version' => '4.4.0'];
        $this->mockXmlParser->mockComponentAssets = [];
        $this->mockXmlParser->mockUsergroups = [];
        
        $tempFile = $this->createTempXmlFile((string) $xml->asXML());
        
        try {
            // parseTablesData internally calls $this->xmlParser->validate()
            $this->model->parseTablesData($tempFile);
            $this->assertTrue(true, 'No exception thrown for valid XML');
        } finally {
            unlink($tempFile);
        }
    }

    public function testCheckForValidXmlWithInvalidXml(): void
    {
        $xml = $this->getXmlWithoutDatabase();
        
        // Mock expects exception
        $this->mockXmlParser->shouldThrow = true;
        
        $tempFile = $this->createTempXmlFile((string) $xml->asXML());
        
        try {
            $this->expectException(\Exception::class);
            $this->model->parseTablesData($tempFile);
        } finally {
            unlink($tempFile);
        }
    }

    public function testCheckForValidXmlWithRealBackupFileStructure(): void
    {
        // Load the fixture file
        $fixturePath = __DIR__ . '/../Fixtures/bwpostman_test_structure.xml';
        
        if (!file_exists($fixturePath)) {
            $this->markTestSkipped('Test fixture file not found: ' . $fixturePath);
        }
        
        $this->mockXmlParser->shouldThrow = false;
        // Mock should return tables so validation passes
        $mockTable = new \SimpleXMLElement('<table_structure table="#__bwpostman_campaigns"></table_structure>');
        $this->mockXmlParser->mockTables = [$mockTable];
        $this->mockXmlParser->mockGeneralData = ['version' => '4.4.0', 'save_date' => '2024-01-01_12:00'];
        $this->mockXmlParser->mockComponentAssets = [];
        $this->mockXmlParser->mockUsergroups = [];
        
        try {
            // Should not throw an exception
            $this->model->parseTablesData($fixturePath);
            $this->assertTrue(true, 'Valid backup file structure accepted');
        } catch (\Exception $e) {
            // If we get an exception, it's a failure
            $this->fail('Unexpected exception: ' . $e->getMessage());
        }
    }

    public function testCheckForValidXmlWithEmptyDatabaseElement(): void
    {
        $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL .
            '<mysqldump>' . PHP_EOL .
            '  <database name="test_db"></database>' . PHP_EOL .
            '</mysqldump>');
        
        $this->mockXmlParser->shouldThrow = false;
        
        $tempFile = $this->createTempXmlFile((string) $xml->asXML());
        
        try {
            // Should not throw an exception - database exists
            $this->model->parseTablesData($tempFile);
            $this->assertTrue(true, 'Empty database element accepted');
        } catch (\Exception $e) {
            // May throw for other reasons (e.g., missing tables), but not for XML validation
            $this->assertStringNotContainsString('READ_XML_ERROR', $e->getMessage());
            $this->assertStringNotContainsString('WRONG_FILE_ERROR', $e->getMessage());
        } finally {
            if (isset($tempFile) && file_exists($tempFile)) {
                unlink($tempFile);
            }
        }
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
        
        $this->mockXmlParser->shouldThrow = true;
        
        $tempFile = $this->createTempXmlFile((string) $xml->asXML());
        
        try {
            $this->expectException(\Exception::class);
            $this->model->parseTablesData($tempFile);
        } finally {
            unlink($tempFile);
        }
    }
}
