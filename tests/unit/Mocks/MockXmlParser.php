<?php
/**
 * BwPostman Newsletter Component
 *
 * Mock XML parser for unit tests.
 *
 * @version %%version_number%%
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENSE.txt
 */

namespace BoldtWebservice\Component\BwPostman\Tests\Unit\Mocks;

use BoldtWebservice\Component\BwPostman\Administrator\Service\BwXmlParserInterface;
use SimpleXMLElement;

/**
 * Mock implementation of BwXmlParserInterface for unit testing.
 *
 * @package BwPostman-Tests
 * @since 4.4.0
 */
class MockXmlParser implements BwXmlParserInterface
{
    public $shouldThrow = false;
    public $mockTables = [];
    public $mockGeneralData = [];
    public $mockComponentAssets = [];
    public $mockUsergroups = [];

    public function parse(string $file): SimpleXMLElement
    {
        if ($this->shouldThrow) {
            throw new \Exception("Invalid XML");
        }
        return new SimpleXMLElement('<bwpostman></bwpostman>');
    }

    public function validate(SimpleXMLElement $xml, string $file): void
    {
        if ($this->shouldThrow) {
            throw new \Exception("Invalid XML in file: " . $file);
        }
    }

    public function getTables(SimpleXMLElement $xml): array
    {
        return $this->mockTables;
    }

    public function getGeneralData(SimpleXMLElement $xml): array
    {
        return $this->mockGeneralData;
    }

    public function getComponentAssets(SimpleXMLElement $xml): array
    {
        return $this->mockComponentAssets;
    }

    public function getUsergroups(SimpleXMLElement $xml): array
    {
        return $this->mockUsergroups;
    }

    public function extractTableNames(array $x_tables): array
    {
        $table_names = [];
        foreach ($x_tables as $table) {
            // Real backups carry the name in the table attribute of the <tables>
            // wrapper; the property form ->attributes->table does not work on
            // SimpleXMLElement, the method form ->attributes() does.
            if (isset($table->attributes()->table)) {
                $table_names[] = (string) $table->attributes()->table;
            }
            elseif (isset($table->table_structure->table_name->name)) {
                // Same nested form as the real BwXmlParserService::extractTableNames()
                $table_names[] = (string) $table->table_structure->table_name->name;
            }
        }
        return $table_names;
    }
}
