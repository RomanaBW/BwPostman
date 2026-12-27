<?php
/**
 * BwPostman Newsletter Component
 *
 * Minimal fake of the booted component for the installer script table check
 * tests: hands out a fake MVC factory whose createModel() returns the spy
 * model (same call pattern as the console plugin:
 * bootComponent('com_bwpostman')->getMVCFactory()->createModel(...)).
 *
 * @version %%version_number%%
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENSE.txt
 */

namespace BoldtWebservice\Component\BwPostman\Tests\Unit\Mocks;

/**
 * Fake booted component with a fake MVC factory returning a fixed model.
 *
 * @since %%version_number%%
 */
class TableCheckFakeComponent
{
	/**
	 * Constructor.
	 *
	 * @param   object  $model  The model returned by the fake MVC factory
	 *
	 * @since %%version_number%%
	 */
	public function __construct(private object $model)
	{
	}

	/**
	 * @return  object  Fake MVC factory whose createModel() returns the model
	 *
	 * @since %%version_number%%
	 */
	public function getMVCFactory(): object
	{
		$model = $this->model;

		return new class($model) {
			public function __construct(private object $model)
			{
			}

			public function createModel($name, $prefix = '', $config = [])
			{
				return $this->model;
			}
		};
	}
}
