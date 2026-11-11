<?php
/**
 * BwPostman component
 *
 * BwLoggerTrait - Trait for logging functionality.
 * PSR-4 compliant, DI-ready with lazy fallback for legacy code.
 *
 * @version %%version_number%%
 * @package BwPostman-Administrator
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENCE.txt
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

namespace BoldtWebservice\Component\BwPostman\Administrator\Traits;

use BoldtWebservice\Component\BwPostman\Administrator\Service\BwLoggerService;
use Joomla\CMS\Log\Log;
use Psr\Log\LoggerInterface;

/**
 * Trait for logging functionality.
 * Supports both DI-injected logger and lazy fallback for legacy contexts.
 * Uses private property to avoid conflicts with existing $logger properties in consuming classes.
 * Maintains backward compatibility with existing method signatures.
 *
 * @since 4.4.0
 */
trait BwLoggerTrait
{
	/**
	 * The logger instance for this trait (private to avoid conflicts with class properties).
	 *
	 * @var    LoggerInterface|null
	 * @since   4.4.0
	 */
	private ?LoggerInterface $bwTraitLogger = null;

	/**
	 * Set the logger for this class.
	 * If the class has its own $logger property, this will set that instead.
	 *
	 * @param   LoggerInterface  $logger  The logger instance.
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	public function setLogger(LoggerInterface $logger): void
	{
		// If the class has its own $logger property, set that
		if (property_exists($this, 'logger')) {
			$this->logger = $logger;
		} else {
			$this->bwTraitLogger = $logger;
		}
	}

	/**
	 * Get the logger for this class.
	 * If the class has its own $logger property, returns that.
	 * Otherwise returns the trait's logger or creates a lazy fallback.
	 *
	 * @return  LoggerInterface  The logger instance.
	 *
	 * @since   4.4.0
	 */
	public function getLogger(): LoggerInterface
	{
		// If the class has its own $logger property, return that
		if (property_exists($this, 'logger') && $this->logger !== null) {
			return $this->logger;
		}

		// Otherwise use the trait's logger or create lazy fallback
		if ($this->bwTraitLogger === null) {
			$this->bwTraitLogger = new BwLoggerService('com_bwpostman');
		}

		return $this->bwTraitLogger;
	}

	/**
	 * Get the log category to use for log entries.
	 * Supports $this->log_cat (from plugins), $this->logCategory (from classes), or falls back to 'maintenance'.
	 *
	 * @return string The log category
	 *
	 * @since 4.4.0
	 */
	protected function getLogCategory(): string
	{
		// Check if the class has a $log_cat property (used in many existing classes)
		if (property_exists($this, 'log_cat')) {
			return $this->log_cat;
		}

		// Check if the class has a $logCategory property (used in most classes)
		if (property_exists($this, 'logCategory')) {
			return $this->logCategory;
		}

		// Fallback to default category
		return 'maintenance';
	}

	/**
	 * Method to write debug messages to the log
	 *
	 * @param   string  $message  The message to log
	 * @param   string|null  $category  Optional category, uses getLogCategory() if not provided
	 *
	 * @since   4.4.0
	 */
	protected function logDebug(string $message, ?string $category = null): void
	{
		$cat = $category ?? $this->getLogCategory();
		$this->getLogger()->debug($message, ['category' => $cat]);
	}

	/**
	 * Method to write error messages to the log
	 *
	 * @param   string  $message  The message to log
	 * @param   string|null  $category  Optional category, uses getLogCategory() if not provided
	 *
	 * @since   4.4.0
	 */
	protected function logError(string $message, ?string $category = null): void
	{
		$cat = $category ?? $this->getLogCategory();
		$this->getLogger()->error($message, ['category' => $cat]);
	}

	/**
	 * Method to write development messages to the log
	 *
	 * @param   string  $message  The message to log
	 * @param   string|null  $category  Optional category, uses getLogCategory() if not provided
	 *
	 * @since   4.4.0
	 */
	protected function logDevelopment(string $message, ?string $category = null): void
	{
		$cat = $category ?? $this->getLogCategory();
		$this->getLogger()->debug($message, ['category' => $cat]);
	}

	/**
	 * Method to write info messages to the log
	 *
	 * @param   string  $message  The message to log
	 * @param   string|null  $category  Optional category, uses getLogCategory() if not provided
	 *
	 * @since   4.4.0
	 */
	protected function logInfo(string $message, ?string $category = null): void
	{
		$cat = $category ?? $this->getLogCategory();
		$this->getLogger()->info($message, ['category' => $cat]);
	}

	/**
	 * Method to write warning messages to the log
	 *
	 * @param   string  $message  The message to log
	 * @param   string|null  $category  Optional category, uses getLogCategory() if not provided
	 *
	 * @since   4.4.0
	 */
	protected function logWarning(string $message, ?string $category = null): void
	{
		$cat = $category ?? $this->getLogCategory();
		$this->getLogger()->warning($message, ['category' => $cat]);
	}
}
