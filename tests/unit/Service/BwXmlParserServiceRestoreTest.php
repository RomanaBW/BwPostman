<?php
/**
 * BwPostman Component
 *
 * Unit tests for BwXmlParserService restore functionality
 * Calibrated to the actual structure of BwPostman_4_3_5_Tables_reduced.xml fixture.
 *
 * @package BwPostman-Unit
 * @subpackage Service
 *
 * @since 4.4.0
 */

namespace BoldtWebservice\Component\BwPostman\Unit\Service;

use PHPUnit\Framework\TestCase;
use SimpleXMLElement;

/**
 * Test class for BwXmlParserService restore functionality.
 * All expectations are derived from the actual fixture file structure.
 */
class BwXmlParserServiceRestoreTest extends TestCase
{
    private string $fixturePath;
    private SimpleXMLElement $fixtureXml;

    protected function setUp(): void
    {
        $this->fixturePath = __DIR__ . '/../Fixtures/';
        $fixtureFile = $this->fixturePath . 'BwPostman_4_3_5_Tables_reduced.xml';
        
        if (!file_exists($fixtureFile)) {
            $this->markTestSkipped("Fixture file not found: $fixtureFile");
        }
        
        $this->fixtureXml = new SimpleXMLElement(file_get_contents($fixtureFile));
    }

    /**
     * Test: getTables() returns all <tables> wrapper elements from the fixture.
     * Derived from fixture: There are 13 <tables> blocks in the XML.
     */
    public function testGetTablesReturnsAllTablesWrappers()
    {
        $parser = new \BoldtWebservice\Component\BwPostman\Administrator\Service\BwXmlParserService();
        
        $tables = $parser->getTables($this->fixtureXml);
        
        // Derived from fixture: 13 <tables> blocks exist
        $expectedCount = count($this->fixtureXml->database->tables);
        $this->assertEquals(
            $expectedCount,
            count($tables),
            "getTables() should return all $expectedCount <tables> wrapper elements from the fixture"
        );
    }

    /**
     * Test: Each returned element is a <tables> wrapper.
     * Derived from fixture: All <tables> blocks have tag name 'tables'.
     */
    public function testEachTablesElementIsWrapper()
    {
        $parser = new \BoldtWebservice\Component\BwPostman\Administrator\Service\BwXmlParserService();
        
        $tables = $parser->getTables($this->fixtureXml);
        
        foreach ($tables as $i => $table) {
            $this->assertEquals(
                'tables',
                $table->getName(),
                "Element $i should be a <tables> wrapper, got: " . $table->getName()
            );
        }
    }

    /**
     * Test: Each <tables> wrapper contains exactly one table_structure child.
     * Derived from fixture: Each <tables> block has one <table_structure> element.
     */
    public function testEachWrapperContainsTableStructureWithTableAttribute()
    {
        $parser = new \BoldtWebservice\Component\BwPostman\Administrator\Service\BwXmlParserService();
        
        $tables = $parser->getTables($this->fixtureXml);
        
        foreach ($tables as $i => $wrapper) {
            // Each wrapper has a table_structure child
            $this->assertTrue(
                isset($wrapper->table_structure),
                "Wrapper $i should contain <table_structure> child"
            );
            
            // table_structure has a 'table' attribute
            $this->assertTrue(
                isset($wrapper->table_structure['table']),
                "Wrapper $i: <table_structure> should have 'table' attribute"
            );
            
            // table_structure has non-empty install_query->query
            $this->assertTrue(
                isset($wrapper->table_structure->install_query),
                "Wrapper $i: <table_structure> should have <install_query> child"
            );
            
            $this->assertTrue(
                isset($wrapper->table_structure->install_query->query),
                "Wrapper $i: <install_query> should have <query> child"
            );
            
            $query = (string)$wrapper->table_structure->install_query->query;
            $this->assertNotEmpty(
                $query,
                "Wrapper $i: <query> should not be empty"
            );
        }
    }

    /**
     * Test: <tables> wrappers contain table_data and some contain table_assets.
     * Derived from fixture: All wrappers have table_data, only 5 have table_assets.
     */
    public function testWrappersContainTableDataAndSomeHaveTableAssets()
    {
        $parser = new \BoldtWebservice\Component\BwPostman\Administrator\Service\BwXmlParserService();
        
        $tables = $parser->getTables($this->fixtureXml);
        
        // All wrappers should have table_data
        foreach ($tables as $i => $wrapper) {
            $this->assertTrue(
                isset($wrapper->table_data),
                "Wrapper $i should contain <table_data> child"
            );
        }
        
        // Count wrappers with table_assets
        $wrappersWithAssets = 0;
        foreach ($tables as $wrapper) {
            if (isset($wrapper->table_assets)) {
                $wrappersWithAssets++;
            }
        }
        
        // Derived from fixture: 5 out of 13 wrappers have table_assets
        $this->assertEquals(
            5,
            $wrappersWithAssets,
            "Should have 5 wrappers with <table_assets> as per fixture"
        );
    }

    /**
     * Test: All 13 table names are extracted correctly.
     * Derived from fixture: extractTableNames should return all table names from table_structure elements.
     */
    public function testExtractTableNamesReturnsAllTableNames()
    {
        $parser = new \BoldtWebservice\Component\BwPostman\Administrator\Service\BwXmlParserService();
        
        $tables = $parser->getTables($this->fixtureXml);
        $tableNames = $parser->extractTableNames($tables);
        
        // Should have one name per <tables> wrapper
        $this->assertEquals(
            count($tables),
            count($tableNames),
            "Should extract one table name per <tables> wrapper"
        );
        
        // All names should be non-empty
        foreach ($tableNames as $i => $name) {
            $this->assertNotEmpty(
                $name,
                "Table name $i should not be empty"
            );
            
            $this->assertStringStartsWith(
                '#__bwpostman_',
                $name,
                "Table name $i should start with '#__bwpostman_', got: $name"
            );
        }
    }

    /**
     * Test: The first table name is '#__bwpostman_campaigns'.
     * Derived from fixture: First <tables> block has table="#__bwpostman_campaigns".
     */
    public function testFirstTableNameIsCampaigns()
    {
        $parser = new \BoldtWebservice\Component\BwPostman\Administrator\Service\BwXmlParserService();
        
        $tables = $parser->getTables($this->fixtureXml);
        $tableNames = $parser->extractTableNames($tables);
        
        $this->assertNotEmpty($tableNames, 'Should have at least one table name');
        
        $this->assertEquals(
            '#__bwpostman_campaigns',
            $tableNames[0],
            "First table name should be '#__bwpostman_campaigns' as per fixture"
        );
    }

    /**
     * Test: getGeneralData extracts version and save date from fixture.
     * Derived from fixture: Generals section contains BwPostmanVersion and SaveDate.
     */
    public function testGetGeneralDataFromFixture()
    {
        $parser = new \BoldtWebservice\Component\BwPostman\Administrator\Service\BwXmlParserService();
        
        $generals = $parser->getGeneralData($this->fixtureXml);
        
        $this->assertArrayHasKey('BwPostmanVersion', $generals, 'Should extract BwPostmanVersion');
        $this->assertArrayHasKey('SaveDate', $generals, 'Should extract SaveDate');
        
        $this->assertEquals(
            '4.3.5',
            $generals['BwPostmanVersion'],
            "BwPostmanVersion should be '4.3.5' as per fixture"
        );
        
        $this->assertStringContainsString(
            '2026-02-01',
            $generals['SaveDate'],
            "SaveDate should contain '2026-02-01' as per fixture"
        );
    }
}
