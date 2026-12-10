<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit test: BackupTake::normalizeCompressedOption() maps the raw --compressed
 * CLI option value to a bool correctly.
 *
 * Tests the REAL BackupTake class (autoloaded via composer autoload-dev) with a
 * static call, so no Joomla application is needed. The Joomla console base
 * class and the MVCFactoryAwareTrait are provided as mocks (bootstrap STEP 3).
 *
 * @version %%version_number%%
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENSE.txt
 */

namespace BoldtWebservice\Component\BwPostman\Unit\CliCommands;

use BoldtWebservice\Component\BwPostman\Administrator\CliCommands\BackupTake;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for BackupTake::normalizeCompressedOption().
 */
class BackupTakeNormalizeCompressedOptionTest extends TestCase
{
	/**
	 * Provides raw --compressed option values and the expected bool.
	 *
	 * @return  array
	 *
	 * @since   %%version_number%%
	 */
	public function provideCompressedOptionValues(): array
	{
		return array(
			'bare flag (null)'        => array(null, true),
			'string true'             => array('true', true),
			'string 1'                => array('1', true),
			'string false'            => array('false', false),
			'string 0'                => array('0', false),
			'boolean true'            => array(true, true),
			'boolean false'           => array(false, false),
			'arbitrary other string'  => array('banana', false),
		);
	}

	/**
	 * @param   mixed  $optionValue  The raw --compressed option value
	 * @param   bool   $expected     The expected normalized result
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 *
	 * @dataProvider provideCompressedOptionValues
	 */
	public function testNormalizeCompressedOption($optionValue, bool $expected): void
	{
		$this->assertSame($expected, BackupTake::normalizeCompressedOption($optionValue));
	}
}
