<?php
/**
 * BwPostman component
 *
 * Shared building block for text log contexts: the single read location of the
 * component parameter "loglevel" (the same truth source the gating in
 * BwLogger::addEntry() uses) and the preparation of messages for text output
 * (log file, CLI output).
 *
 * @version %%version_number%%
 * @package BwPostman-Admin
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENSE.txt
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

namespace BoldtWebservice\Component\BwPostman\Administrator\Service;

use Joomla\CMS\Component\ComponentHelper;

defined('_JEXEC') or die;

/**
 * Shared log text support.
 *
 * Lives in the PSR-4 tree (src/) so it is autoloadable from every application part
 * (Administrator, Site, API, CLI) via the existing namespace registration
 * (services/provider.php) and testable against the real code in the unit suite
 * (the real BwLogger in Libraries/ is replaced by a mock there).
 *
 * @since 4.4.0
 */
class BwLogText
{
	/**
	 * Known log level names in increasing verbosity (names of the BwLogger constants
	 * BW_ERROR=1, BW_WARNING=2, BW_INFO=4, BW_DEBUG=8, BW_DEVELOPMENT=16).
	 *
	 * The comparison is done by NAME on purpose: the unit test environment loads a
	 * BwLogger mock whose constant values differ from the real class, while the
	 * level names are stable in both.
	 *
	 * @var   array<int, string>
	 * @since 4.4.0
	 */
	private const LEVELS = ['BW_ERROR', 'BW_WARNING', 'BW_INFO', 'BW_DEBUG', 'BW_DEVELOPMENT'];

	/**
	 * Read the effective log level from the component parameter "loglevel".
	 *
	 * This is the ONE shared read location for the log level decision: the gating in
	 * BwLogger::addEntry() and the trace decision in BwPostmanHelper::logException()
	 * both call this method, so both read the same truth source.
	 *
	 * The default mirrors the manifest default (config.xml, field "loglevel",
	 * default="BW_ERROR").
	 *
	 * @return  string  One of BW_ERROR, BW_WARNING, BW_INFO, BW_DEBUG, BW_DEVELOPMENT
	 *
	 * @since   4.4.0
	 */
	public static function getLogLevel(): string
	{
		$params = ComponentHelper::getParams('com_bwpostman');
		$level  = (string) $params->get('loglevel', 'BW_ERROR');

		return \in_array($level, self::LEVELS, true) ? $level : 'BW_ERROR';
	}

	/**
	 * Whether the effective log level is at least BW_DEBUG (BW_DEBUG or BW_DEVELOPMENT).
	 *
	 * Used to decide whether a stack trace is appended to a log entry.
	 *
	 * @return  bool
	 *
	 * @since   4.4.0
	 */
	public static function isTraceLevel(): bool
	{
		$level = self::getLogLevel();

		return $level === 'BW_DEBUG' || $level === 'BW_DEVELOPMENT';
	}

	/**
	 * Prepare a message for a text context (log file line, CLI output).
	 *
	 * Existing language strings contain HTML for backwards compatibility reasons
	 * (the same keys are also rendered as HTML in the GUI), so the preparation
	 * deliberately happens here at the consumer (log path and CLI output), not in
	 * the language string itself.
	 *
	 * @param   string  $message  The raw message, may contain HTML
	 *
	 * @return  string  The message prepared for plain text output
	 *
	 * @since   4.4.0
	 */
	public static function prepareTextMessage(string $message): string
	{
		// 1) HTML line break tags inside the text are replaced by a normal space ...
		$message = (string) preg_replace('/<\s*br\b[^>]*>/i', ' ', $message);

		// 2) ... afterwards all remaining HTML tags are removed ...
		$message = strip_tags($message);

		// 3) ... and trailing line breaks/whitespace are not replaced but simply removed,
		//    because the log entry itself provides the line break.
		return rtrim($message);
	}
}
