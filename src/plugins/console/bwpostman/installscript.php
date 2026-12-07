<?php
/**
 * BwPostman Console Plugin
 *
 * BwPostman Console Plugin installer.
 *
 * @version %%version_number%%
 * @package BwPostman Console Plugin
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL v3, see LICENSE.txt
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

// No direct access to this file
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;

return new class () implements InstallerScriptInterface {
	/**
	 * Minimum PHP version required to install the extension
	 *
	 * @var string
	 *
	 * @since %%version_number%%
	 */
	private string $minimumPhp = '8.1.0';

	/**
	 * Minimum Joomla version required to install the extension
	 *
	 * @var string
	 *
	 * @since %%version_number%%
	 */
	private string $minimumJoomla = '5.0.0';

	/**
	 * Minimum BwPostman component version providing the CLI commands
	 *
	 * @var string
	 *
	 * @since %%version_number%%
	 */
	private string $minimumBwPostman = '4.4.0';

	/**
	 * Function called after the extension is installed.
	 *
	 * @param   InstallerAdapter $adapter The adapter calling this method
	 *
	 * @return bool True on success
	 *
	 * @since %%version_number%%
	 */
	public function install(InstallerAdapter $adapter): bool
	{
		return true;
	}

	/**
	 * Function called after the extension is updated.
	 *
	 * @param   InstallerAdapter $adapter The adapter calling this method
	 *
	 * @return bool True on success
	 *
	 * @since %%version_number%%
	 */
	public function update(InstallerAdapter $adapter): bool
	{
		return true;
	}

	/**
	 * Function called after the extension is uninstalled.
	 *
	 * @param   InstallerAdapter $adapter The adapter calling this method
	 *
	 * @return bool True on success
	 *
	 * @since %%version_number%%
	 */
	public function uninstall(InstallerAdapter $adapter): bool
	{
		return true;
	}

	/**
	 * Function called before extension installation/update/removal procedure commences.
	 *
	 * @param   string           $type    The type of change (install or discover_install, update, uninstall)
	 * @param   InstallerAdapter $adapter The adapter calling this method
	 *
	 * @return bool True on success
	 *
	 * @throws Exception
	 *
	 * @since %%version_number%%
	 */
	public function preflight(string $type, InstallerAdapter $adapter): bool
	{
		// No checks on uninstall
		if ($type === 'uninstall')
		{
			return true;
		}

		$app = Factory::getApplication();

		// Check for the minimum PHP version before continuing
		if (version_compare(PHP_VERSION, $this->minimumPhp, '<'))
		{
			$app->enqueueMessage(Text::sprintf('JLIB_INSTALLER_MINIMUM_PHP', $this->minimumPhp), 'error');

			return false;
		}

		// Check for the minimum Joomla version before continuing
		if (version_compare(JVERSION, $this->minimumJoomla, '<'))
		{
			$app->enqueueMessage(Text::sprintf('JLIB_INSTALLER_MINIMUM_JOOMLA', $this->minimumJoomla), 'error');

			return false;
		}

		// The console plugin needs the BwPostman component with the version providing the CLI commands
		$componentVersion = $this->getInstalledExtensionVersion('com_bwpostman', '', 'component');

		if ($componentVersion === null)
		{
			$app->enqueueMessage(Text::_('PLG_BWPOSTMAN_CONSOLE_COMPONENT_NEEDED'), 'error');

			return false;
		}

		if (version_compare($componentVersion, $this->minimumBwPostman, '<'))
		{
			$app->enqueueMessage(Text::sprintf('PLG_BWPOSTMAN_CONSOLE_COMPONENT_VERSION_NEEDED', $this->minimumBwPostman), 'error');

			return false;
		}

		// Abort if the new version is older than the currently installed one
		if ($type === 'update')
		{
			$oldVersion = $this->getInstalledExtensionVersion('bwpostman', 'console', 'plugin');
			$newVersion = (string) $adapter->getManifest()->version;

			if ($oldVersion !== null && version_compare($newVersion, $oldVersion, '<'))
			{
				$app->enqueueMessage(Text::sprintf('JLIB_INSTALLER_ERROR_DOWNGRADE', $oldVersion, $newVersion), 'error');

				return false;
			}
		}

		return true;
	}

	/**
	 * Function called after extension installation/update/removal procedure finishes.
	 *
	 * @param   string           $type    The type of change (install or discover_install, update, uninstall)
	 * @param   InstallerAdapter $adapter The adapter calling this method
	 *
	 * @return bool True on success
	 *
	 * @throws Exception
	 *
	 * @since %%version_number%%
	 */
	public function postflight(string $type, InstallerAdapter $adapter): bool
	{
		// We only need to perform this if the extension is being installed, not update or uninstall
		if ($type === 'install' || $type === 'discover_install')
		{
			$db    = Factory::getContainer()->get(DatabaseInterface::class);
			$query = $db->getQuery(true);

			$fields = array(
				$db->quoteName('enabled') . ' = 1',
			);

			$conditions = array(
				$db->quoteName('element') . ' = ' . $db->quote('bwpostman'),
				$db->quoteName('folder') . ' = ' . $db->quote('console'),
				$db->quoteName('type') . ' = ' . $db->quote('plugin'),
			);

			$query->update($db->quoteName('#__extensions'))->set($fields)->where($conditions);

			try
			{
				$db->setQuery($query);
				$db->execute();
			}
			catch (RuntimeException)
			{
				Factory::getApplication()->enqueueMessage(Text::_('PLG_BWPOSTMAN_CONSOLE_ENABLE_FAILED'), 'error');

				return false;
			}
		}

		return true;
	}

	/**
	 * Get the installed version of an extension from its manifest cache
	 *
	 * @param   string $element The element of the extension
	 * @param   string $folder  The folder of the extension
	 * @param   string $type    The type of the extension
	 *
	 * @return string|null The installed version or null when the extension is not installed
	 *
	 * @since %%version_number%%
	 */
	private function getInstalledExtensionVersion(string $element, string $folder, string $type): ?string
	{
		$db    = Factory::getContainer()->get(DatabaseInterface::class);
		$query = $db->getQuery(true);

		$query->select($db->quoteName('manifest_cache'))
			->from($db->quoteName('#__extensions'))
			->where($db->quoteName('element') . ' = ' . $db->quote($element))
			->where($db->quoteName('folder') . ' = ' . $db->quote($folder))
			->where($db->quoteName('type') . ' = ' . $db->quote($type));

		try
		{
			$db->setQuery($query);
			$result = $db->loadResult();
		}
		catch (RuntimeException)
		{
			return null;
		}

		if (!$result)
		{
			return null;
		}

		$manifest = json_decode((string) $result, true);

		if (!is_array($manifest) || !isset($manifest['version']))
		{
			return null;
		}

		return (string) $manifest['version'];
	}
};
