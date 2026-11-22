<?php

/**
 * BwPostman component
 *
 * Logger service – implementation.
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
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

namespace BoldtWebservice\Component\BwPostman\Administrator\Service;

use Joomla\CMS\Log\Log;
use BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwLogger;
use Psr\Log\LogLevel;

/**
 * Logger service implementation.
 *
 * Deliberately minimal (3 methods instead of the full Joomla log API):
 * a small, stable interface survives refactors in the core.
 *
 * @since   4.4.0
 */
class BwLoggerService implements BwLoggerInterface
{
    /**
     * The log context (category) for all log entries of this service.
     *
     * @var    string
     * @since  4.4.0
     */
    private readonly string $context;

    /**
     * Constructor.
     *
     * @param   string  $context  Log context (defaults to the component name).
     *
     * @since   4.4.0
     */
    public function __construct(string $context = 'com_bwpostman')
    {
        $this->context = $context;
    }

    /**
     * Logs a debug message.
     *
     * @param   \Stringable|string  $message  Message to log.
     * @param   array                $context  Additional context data.
     *
     * @return  void
     *
     * @since   4.4.0
     */
    public function debug(\Stringable|string $message, array $context = []): void
    {
        Log::add((string)$message, BwLogger::BW_DEBUG, $this->context);
    }

    /**
     * Logs an info message.
     *
     * @param   \Stringable|string  $message  Message to log.
     * @param   array                $context  Additional context data.
     *
     * @return  void
     *
     * @since   4.4.0
     */
    public function info(\Stringable|string $message, array $context = []): void
    {
        Log::add((string)$message, BwLogger::BW_INFO, $this->context);
    }

    /**
     * Logs an error message.
     *
     * @param   \Stringable|string  $message  Message to log.
     * @param   array                $context  Additional context data.
     *
     * @return  void
     *
     * @since   4.4.0
     */
    public function error(\Stringable|string $message, array $context = []): void
    {
        Log::add((string)$message, BwLogger::BW_ERROR, $this->context);
    }

    /**
     * Logs an emergency message.
     *
     * @param   \Stringable|string  $message  Message to log.
     * @param   array                $context  Additional context data.
     *
     * @return  void
     *
     * @since   4.4.0
     */
    public function emergency(\Stringable|string $message, array $context = []): void
    {
        Log::add((string)$message, BwLogger::BW_ERROR, $this->context);
    }

    /**
     * Logs an alert message.
     *
     * @param   \Stringable|string  $message  Message to log.
     * @param   array                $context  Additional context data.
     *
     * @return  void
     *
     * @since   4.4.0
     */
    public function alert(\Stringable|string $message, array $context = []): void
    {
        Log::add((string)$message, BwLogger::BW_ERROR, $this->context);
    }

    /**
     * Logs a critical message.
     *
     * @param   \Stringable|string  $message  Message to log.
     * @param   array                $context  Additional context data.
     *
     * @return  void
     *
     * @since   4.4.0
     */
    public function critical(\Stringable|string $message, array $context = []): void
    {
        Log::add((string)$message, BwLogger::BW_ERROR, $this->context);
    }

    /**
     * Logs a warning message.
     *
     * @param   \Stringable|string  $message  Message to log.
     * @param   array                $context  Additional context data.
     *
     * @return  void
     *
     * @since   4.4.0
     */
    public function warning(\Stringable|string $message, array $context = []): void
    {
        Log::add((string)$message, BwLogger::BW_WARNING, $this->context);
    }

    /**
     * Logs a notice message.
     *
     * @param   \Stringable|string  $message  Message to log.
     * @param   array                $context  Additional context data.
     *
     * @return  void
     *
     * @since   4.4.0
     */
    public function notice(\Stringable|string $message, array $context = []): void
    {
        Log::add((string)$message, BwLogger::BW_INFO, $this->context);
    }

    /**
     * Logs a message with the specified level.
     *
     * @param   mixed                $level    The log level (PSR-3 level constant).
     * @param   \Stringable|string  $message  Message to log.
     * @param   array                $context  Additional context data.
     *
     * @return  void
     *
     * @since   4.4.0
     */
    public function log($level, \Stringable|string $message, array $context = []): void
    {
        // Map PSR-3 levels to BwLogger levels
        $bwLevel = match ($level) {
            LogLevel::EMERGENCY,
            LogLevel::ALERT,
            LogLevel::CRITICAL,
            LogLevel::ERROR => BwLogger::BW_ERROR,
            LogLevel::WARNING => BwLogger::BW_WARNING,
            LogLevel::NOTICE,
            LogLevel::INFO => BwLogger::BW_INFO,
            LogLevel::DEBUG => BwLogger::BW_DEBUG,
            default => BwLogger::BW_INFO,
        };

        Log::add((string)$message, $bwLevel, $this->context);
    }
}
