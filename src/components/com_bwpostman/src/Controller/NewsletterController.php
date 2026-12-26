<?php
/**
 * BwPostman Newsletter Component
 *
 * BwPostman newsletter controller for frontend.
 *
 * @version %%version_number%%
 * @package BwPostman-Site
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

namespace BoldtWebservice\Component\BwPostman\Site\Controller;

// Check to ensure this file is included in Joomla!
defined('_JEXEC') or die('Restricted access');

use Exception;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

/**
 * Class BwPostmanControllerNewsletter
 *
 * @since       2.0.0
 */
class NewsletterController extends FormController
{
	/**
	 * Constructor
	 *
	 * @param	array	$config		An optional associative array of configuration settings.
	 *
	 * @throws Exception
	 *
	 * @since       2.0.0
	 */
	public function __construct($config = array())
	{
		$this->factory = Factory::getApplication()->bootComponent('com_bwpostman')->getMVCFactory();

		parent::__construct($config, $this->factory);
	}

	/**
	 * Proxy for getModel.
	 *
	 * @param string $name   The name of the model.
	 * @param string $prefix The prefix for the PHP class name.
	 * @param array  $config An optional associative array of configuration settings.
	 *
	 * @return BaseDatabaseModel
	 *
	 * @throws Exception
	 *
	 * @since    4.0.0
	 */
	public function getModel($name = 'newsletter', $prefix = 'Site', $config = array('ignore_request' => true)): BaseDatabaseModel
	{
		return $this->factory->createModel($name, $prefix, $config);
	}


	/**
	 * Display
	 *
	 * @param	boolean		$cachable	If true, the view output will be cached
	 * @param	boolean		$urlparams	An array of safe url parameters and their variable types, for valid values see {@link JFilterInput::clean()}.
	 *
	 * @return void
	 *
	 * @throws Exception
	 *
	 * @since       2.0.0
	 */
	public function display($cachable = false, $urlparams = false)
	{
		$app = Factory::getApplication();
		$app->input->set('view', 'newsletter');

		// Single visibility gate for the HtmlView and the RawView alike: a
		// newsletter may only be displayed when the record exists, is
		// published, has been sent (mailing_date set) and its access level is
		// one of the authorised view levels of the requesting user (guests get
		// the guest levels automatically via User::getAuthorisedViewLevels(),
		// the same API the site NewslettersModel uses). There is deliberately
		// no archive criterion: published, sent and accessible archive items
		// stay viewable. The record is loaded through the controller's own
		// getModel() proxy (site NewsletterModel::getItem()).
		$id         = $app->input->getInt('id', 0);
		$newsletter = $this->getModel()->getItem($id);
		$user       = $app->getIdentity();

		$visible = is_object($newsletter)
			&& (int) $newsletter->published === 1
			&& !empty($newsletter->mailing_date)
			&& in_array((int) $newsletter->access, $user->getAuthorisedViewLevels(), true);

		if (!$visible)
		{
			// Joomla error path with the same language key the HtmlView uses
			// for the not-available case. Nothing is rendered, so no
			// newsletter body reaches the output (the raw format returns an
			// exactly empty body) and the view never runs, so the hit counter
			// of the newsletter is not raised. No explicit 403 status is set:
			// the message-queue error path keeps the raw response empty.
			$app->enqueueMessage(Text::_('COM_BWPOSTMAN_ERROR_NL_NOT_AVAILABLE'), 'error');

			return;
		}

		parent::display();
	}
}
