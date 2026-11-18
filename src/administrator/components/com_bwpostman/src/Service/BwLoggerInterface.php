<?php

/**
 * BwPostman component
 *
 * Logger service – interface.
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

use Psr\Log\LoggerInterface as PsrLoggerInterface;

/**
 * Logger service
 *
 * @since   4.4.0
 */
interface BwLoggerInterface extends PsrLoggerInterface
{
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
    public function debug(\Stringable|string $message, array $context = []): void;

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
    public function info(\Stringable|string $message, array $context = []): void;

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
    public function error(\Stringable|string $message, array $context = []): void;
}
