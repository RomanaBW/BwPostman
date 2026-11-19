<?php
/**
 * BwPostman Component
 *
 * Unit tests for BwXmlParserService XML structure validation.
 * Tests rejection of invalid "Sammelform" (single tables wrapper with multiple table_structure children).
 *
 * @package BwPostman-Unit
 * @subpackage Service
 *
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @license GNU/GPL, see LICENSE.txt
 * @since 4.4.0
 */

namespace BoldtWebservice\Component\BwPostman\Unit\Service;

use PHPUnit\Framework\TestCase;
use SimpleXMLElement;

/**
 * Test class for BwXmlParserService XML structure validation.
 * Validates that the parser correctly rejects invalid XML structures (Sammelform).
 *
 * @since 4.4.0
 */
class BwXmlParserServiceStructureTest extends TestCase
{
	/**
	 * Path to the test fixtures directory.
	 *
	 * @var string
	 */
	private string $fixturePath;

	/**
	 * Set up the test fixture path.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		$this->fixturePath = __DIR__ . '/../Fixtures/';
	}

	/**
	 * Test: validate() rejects Sammelform (single tables with multiple table_structure children).
	 * This is the primary validation: Only multiple <tables> wrappers (each with one table_structure)
	 * are valid. Single <tables> with multiple table_structure is INVALID and must be rejected.
	 *
	 * @return void
	 */
	public function testValidateRejectsSammelformSingleTablesMultipleStructures(): void
	{
		$fixtureFile = $this->fixturePath . 'bwpostman_test_structure_invalid.xml';

		if (!file_exists($fixtureFile))
		{
			$this->markTestSkipped("Invalid structure fixture file not found: $fixtureFile");
		}

		$xml = new SimpleXMLElement(file_get_contents($fixtureFile));
		$parser = new \BoldtWebservice\Component\BwPostman\Administrator\Service\BwXmlParserService;

		// The invalid fixture has a single <tables> element with multiple <table_structure> children
		// This must be rejected with error code 1015
		$this->expectException(\BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwException::class);
		$this->expectExceptionCode(1015);

		$parser->validate($xml, $fixtureFile);
	}

	/**
	 * Test: validate() accepts valid structure (multiple tables wrappers).
	 * Valid structure: Multiple <tables> elements, each with exactly one table_structure and one table_data.
	 *
	 * @return void
	 */
	public function testValidateAcceptsValidStructure(): void
	{
		$fixtureFile = $this->fixturePath . 'bwpostman_test_structure.xml';

		if (!file_exists($fixtureFile))
		{
			$this->markTestSkipped("Valid structure fixture file not found: $fixtureFile");
		}

		$xml = new SimpleXMLElement(file_get_contents($fixtureFile));
		$parser = new \BoldtWebservice\Component\BwPostman\Administrator\Service\BwXmlParserService;

		// Valid structure should not throw
		$this->assertNull(
			$parser->validate($xml, $fixtureFile),
			'validate() should return null for valid structure without throwing'
		);
	}

	/**
	 * Test: validate() rejects when tables wrapper has multiple table_structure elements.
	 * This specifically tests the structure validation for each individual <tables> wrapper.
	 * The invalid fixture has a single <tables> element containing two <table_structure> elements.
	 *
	 * @return void
	 */
	public function testValidateRejectsMultipleTableStructureInSingleTables(): void
	{
		$fixtureFile = $this->fixturePath . 'bwpostman_test_structure_invalid.xml';

		if (!file_exists($fixtureFile))
		{
			$this->markTestSkipped("Invalid structure fixture file not found: $fixtureFile");
		}

		$xml = new SimpleXMLElement(file_get_contents($fixtureFile));
		$parser = new \BoldtWebservice\Component\BwPostman\Administrator\Service\BwXmlParserService;

		$this->expectException(\BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwException::class);
		$this->expectExceptionCode(1015);

		$parser->validate($xml, $fixtureFile);
	}

	/**
	 * Test: validate() rejects XML without tables element.
	 * A valid BwPostman backup must have <database><tables> elements.
	 * XML without tables is invalid and must be rejected with code 1015.
	 *
	 * @return void
	 */
	public function testValidateRejectsMissingTablesElement(): void
	{
		// Inline XML without tables element
		$xmlString = '<?xml version="1.0" encoding="UTF-8"?>'
			. '<mysqldump xmlns:xsi="https://www.w3.org/TR/xmlschema-1">'
			. '<database name="test_db">'
			. '<Generals>'
			. '<BwPostmanVersion>4.4.0</BwPostmanVersion>'
			. '<SaveDate>2026-11-19_12:00</SaveDate>'
			. '<component_assets/>'
			. '<component_usergroups/>'
			. '</Generals>'
			. '</database>'
			. '</mysqldump>';

		$xml = new SimpleXMLElement($xmlString);
		$parser = new \BoldtWebservice\Component\BwPostman\Administrator\Service\BwXmlParserService;

		$this->expectException(\BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwException::class);
		$this->expectExceptionCode(1015);

		$parser->validate($xml, 'inline-test.xml');
	}
}
