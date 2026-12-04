<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests for BwLogText — the shared building block for text log contexts:
 * the single read of the component parameter "loglevel" and the preparation of
 * messages for text output (log file, CLI).
 *
 * @version %%version_number%%
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENSE.txt
 */

namespace BoldtWebservice\Component\BwPostman\Unit\Service;

use BoldtWebservice\Component\BwPostman\Administrator\Service\BwLogText;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\Registry\Registry;
use PHPUnit\Framework\TestCase;

/**
 * Tests the REAL BwLogText class (PSR-4 autoloaded from src/Service/).
 *
 * The component parameter "loglevel" is simulated via the ComponentHelper mock's
 * static $paramsOverride (tests/unit/Mocks/Joomla/CMS/Component/ComponentHelper.php).
 *
 * @since %%version_number%%
 */
class BwLogTextTest extends TestCase
{
	protected function tearDown(): void
	{
		ComponentHelper::$paramsOverride = null;

		parent::tearDown();
	}

	/**
	 * Without a configured parameter the effective level is the manifest default BW_ERROR.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testGetLogLevelDefaultsToBwError(): void
	{
		ComponentHelper::$paramsOverride = null;

		$this->assertSame('BW_ERROR', BwLogText::getLogLevel());
	}

	/**
	 * The component parameter "loglevel" is read from the params registry.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testGetLogLevelReadsComponentParam(): void
	{
		ComponentHelper::$paramsOverride = new Registry(['loglevel' => 'BW_INFO']);

		$this->assertSame('BW_INFO', BwLogText::getLogLevel());
	}

	/**
	 * An unknown level value falls back to BW_ERROR.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testGetLogLevelUnknownFallsBackToBwError(): void
	{
		ComponentHelper::$paramsOverride = new Registry(['loglevel' => 'NONSENSE']);

		$this->assertSame('BW_ERROR', BwLogText::getLogLevel());
	}

	/**
	 * Trace level: BW_ERROR, BW_WARNING and BW_INFO are below BW_DEBUG.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testIsTraceLevelFalseBelowBwDebug(): void
	{
		foreach (['BW_ERROR', 'BW_WARNING', 'BW_INFO'] as $level) {
			ComponentHelper::$paramsOverride = new Registry(['loglevel' => $level]);

			$this->assertFalse(BwLogText::isTraceLevel(), 'isTraceLevel() must be false for ' . $level);
		}
	}

	/**
	 * Trace level: BW_DEBUG and BW_DEVELOPMENT are at least BW_DEBUG.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testIsTraceLevelTrueAtBwDebugAndDevelopment(): void
	{
		foreach (['BW_DEBUG', 'BW_DEVELOPMENT'] as $level) {
			ComponentHelper::$paramsOverride = new Registry(['loglevel' => $level]);

			$this->assertTrue(BwLogText::isTraceLevel(), 'isTraceLevel() must be true for ' . $level);
		}
	}

	/**
	 * prepareTextMessage: a message with an inline HTML line break and other tags,
	 * carrying a double line break at the end — the inline break is replaced, the
	 * remaining tags are removed, the end is trimmed.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testPrepareTextMessageStripsInlineBreakAndTagsAndTrimsEnd(): void
	{
		$message = "Table `#__bwpostman_campaigns` restored<br /><b>successfully</b><span style=\"color: red\">!</span>\n\n";

		$this->assertSame(
			'Table `#__bwpostman_campaigns` restored successfully!',
			BwLogText::prepareTextMessage($message)
		);
	}

	/**
	 * prepareTextMessage with the real value of a language string that carries
	 * trailing <br /><br /> (en-GB.com_bwpostman.ini: COM_BWPOSTMAN_MAINTENANCE_RESTORE_PARSE_SUCCESS).
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testPrepareTextMessageWithRealLanguageValue(): void
	{
		$this->assertSame(
			'Backup data read successfully',
			BwLogText::prepareTextMessage('Backup data read successfully<br /><br />')
		);
	}

	/**
	 * prepareTextMessage: all common br variants are replaced by a space.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testPrepareTextMessageHandlesBrVariants(): void
	{
		$this->assertSame('a b c d', BwLogText::prepareTextMessage('a<br>b<br/>c<br />d'));
		$this->assertSame('a b', BwLogText::prepareTextMessage('a<br clear="all">b'));
	}

	/**
	 * prepareTextMessage: a plain message without HTML stays unchanged.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testPrepareTextMessageWithoutHtmlIsUnchanged(): void
	{
		$this->assertSame('plain message', BwLogText::prepareTextMessage('plain message'));
	}

	/**
	 * prepareTextMessage: only trailing whitespace is trimmed, inner whitespace and
	 * line breaks in the middle of the message are kept.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testPrepareTextMessageKeepsInnerLineBreaks(): void
	{
		$this->assertSame("line one\nline two", BwLogText::prepareTextMessage("line one\nline two\n\n  "));
	}
}
