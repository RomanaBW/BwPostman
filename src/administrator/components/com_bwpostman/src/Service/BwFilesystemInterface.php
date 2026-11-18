<?php

/**
 * BwPostman component
 *
 * Filesystem service – interface.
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

/**
 * Filesystem service
 *
 * @since   4.4.0
 */
interface BwFilesystemInterface
{
    /**
     * Checks whether a file or directory exists.
     *
     * @param   string  $path  Path to the file or directory.
     *
     * @return  bool  True if the path exists.
     *
     * @since   4.4.0
     */
    public function exists(string $path): bool;

    /**
     * Writes content to a file.
     *
     * @param   string  $path     Path to the file.
     * @param   string  $content  Content to write.
     *
     * @return  bool  True on success.
     *
     * @since   4.4.0
     */
    public function write(string $path, string $content): bool;

    /**
     * Deletes a file.
     *
     * @param   string  $path  Path to the file.
     *
     * @return  bool  True on success.
     *
     * @since   4.4.0
     */
    public function delete(string $path): bool;
}
