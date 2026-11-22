<?php
/**
 * BwPostman Newsletter Component
 *
 * BwPostman single text (raw) subscribers view for backend.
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

namespace BoldtWebservice\Component\BwPostman\Administrator\View\Maintenance;

// Check to ensure this file is included in Joomla!
defined('_JEXEC') or die('Restricted access');

use BoldtWebservice\Component\BwPostman\Administrator\Controller\MaintenanceController;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwPostmanErrorCodes;
use Exception;
use Joomla\CMS\Factory;
use Joomla\CMS\Environment\Browser;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\Filesystem\File;
use Joomla\CMS\Language\Text;
use BoldtWebservice\Component\BwPostman\Administrator\Helper\BwPostmanHelper;
use BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwWebApp;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

/**
 * BwPostman Maintenance RAW View
 *
 * @package 	BwPostman-Admin
 *
 * @subpackage 	Subscribers
 *
 * @since       1.0.1
 */
class RawView extends BaseHtmlView
{
	/**
	 * Execute and display a template script.
	 *
	 * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
	 *
	 * @return  RawView  A string if successful, otherwise a JError object.
	 *
	 * @since       1.0.1
	 *
	 * @throws Exception
	 *
	 */
	public function display($tpl = null): RawView
	{
		$app 	= Factory::getApplication();
		$jinput	= $app->input;
		$date	= Factory::getDate();

		if (!BwPostmanHelper::canView('maintenance'))
		{
            $app->enqueueMessage(Text::sprintf('COM_BWPOSTMAN_VIEW_NOT_ALLOWED', Text::_('COM_BWPOSTMAN_MAINTENANCE')), 'error');
            $app->redirect('index.php?option=com_bwpostman');
		}

		$layout	= $jinput->get('layout');

		if ($layout == 'saveTables')
		{
			$compressed     = ComponentHelper::getParams('com_bwpostman')->get('compress_backup', true);
			$dottedVersion  = BwPostmanHelper::getInstalledBwPostmanVersion();
			$version	    = str_replace('.', '_', $dottedVersion);
			$filename	    = "BwPostman_" . $version . "_Tables_" . $date->format("Y-m-d_H_i") . '.xml';
			$xmlFileName    = File::makeSafe($filename);
			$mimeType	    = "application/xml";

			if ($compressed)
			{
				$mimeType	= "application/zip";
				$filename   .= '.zip';
				$xmlFileName = File::makeSafe(File::stripExt($filename));
			}

			// Clear output buffer to prevent any previous output from contaminating the backup
			@ob_end_clean();
			ob_start();

			// Get the export data - saveTables now does validation and returns final path or false
			$model	= $this->getModel('Maintenance');
			$backupFile = $model->saveTables($xmlFileName, false);

			// If saveTables returns false, validation failed or other error occurred
			if ($backupFile === false)
			{
				// Get error code and message from session
				$session = $app->getSession();
				$errorCode = $session->get('plg_bwpm_console_backup.errorCode', BwPostmanErrorCodes::ERROR_BACKUP_WRITE_FAILED);
				$errorMsg = $session->get('plg_bwpm_console_backup.errorMsg', 'Backup creation failed');

				// Localize error message using error code
				$languageKey = BwPostmanErrorCodes::getLanguageKey($errorCode);
				$localizedMsg = Text::_($languageKey);

				// Use localized message, fall back to raw message if not found
				$displayMsg = $localizedMsg !== 'COM_BWPOSTMAN_ERROR_UNKNOWN' ? $localizedMsg : $errorMsg;

				// Redirect to maintenance page with localized error message
				$app->enqueueMessage($displayMsg, 'error');
				$app->redirect('index.php?option=com_bwpostman&view=maintenance');

				return $this;
			}

			// If we don't have a valid file path, something went wrong
			if (!File::exists($backupFile))
			{
				$app->enqueueMessage(Text::_('COM_BWPOSTMAN_MAINTENANCE_SAVE_TABLES_ERROR_NO_OUTPUT_FILE'), 'error');
				$app->redirect('index.php?option=com_bwpostman&view=maintenance');

				return $this;
			}

			// Validation passed - send download headers and deliver file
			$browser		= Browser::getInstance();
			$user_browser	= $browser->getBrowser();
			$appWeb         = new BwWebApp();

			$appWeb->clearHeaders();

			$appWeb->setHeader('Content-Type', $mimeType, true);
			$appWeb->setHeader('Content-Disposition', "attachment; filename=\"$filename\"", true);
			$appWeb->setHeader('Expires', gmdate('D, d M Y H:i:s') . ' GMT', true);
			$appWeb->setHeader('Pragma', 'no-cache', true);

			if ($user_browser == "msie")
			{
				$appWeb->setHeader('Cache-Control', 'must-revalidate, post-check=0, pre-check=0', true);
				$appWeb->setHeader('Pragma', 'public', true);
			}

			// Joomla overwrites content-type, we can't use $appWeb->setHeader()
			$document = $app->getDocument();
			$document->setMimeEncoding($mimeType);

			$appWeb->sendHeaders();

			// Deliver the file
			readfile($backupFile);

			// Exit to prevent any further output
			jexit();
		}

		if ($layout == 'doRestore')
		{
			$controller	= new MaintenanceController();

			$controller->restoreTables();
		}

		if ($layout == 'checkTables')
		{
			$controller	= new MaintenanceController();

			echo '<div class="modal" rel="{size: {x: 700, y: 500}}">';
			$controller->checkTables();
			echo '</div>';

		}
		return $this;
	}
}
