<?php
use Joomla\CMS\Log\Log;

/**
 * BwPostman component
 *
 * DI service provider of the component (Site AND Admin).
 *
 * @version %%version_number%%
 * @package BwPostman-Admin
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENSE.txt
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License or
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

defined('_JEXEC') or die;

// Register Administrator namespace for cross-context trait loading (Site models need Admin traits)
JLoader::registerNamespace(
	'BoldtWebservice\\Component\\BwPostman\\Administrator',
	JPATH_ADMINISTRATOR . '/components/com_bwpostman/src'
);

// BwPostman Administration Component
const BWPM_ADMINISTRATOR = JPATH_ADMINISTRATOR . '/components/com_bwpostman';

// BwPostman Site Component
const BWPM_SITE = JPATH_SITE . '/components/com_bwpostman';

// BwPostman default path for Backups
if (!defined('BWPM_BACKUP')) define('BWPM_BACKUP', JPATH_SITE . '/images/com_bwpostman/backup_tables');

// Load all custom classes before service registration.
// Required because the service provider runs before Joomla's component autoloader is set up.
// Paths are relative to services/ directory: services/../src/... = src/...

// MVC Factory
require_once __DIR__ . '/../src/MVC/BwPostmanMVCFactory.php';

// Component
require_once __DIR__ . '/../src/Extension/BwPostmanComponent.php';

// Service layer - Interfaces
require_once __DIR__ . '/../src/Service/BwFilesystemInterface.php';
require_once __DIR__ . '/../src/Service/BwLoggerInterface.php';
require_once __DIR__ . '/../src/Service/BwUserStateInterface.php';
require_once __DIR__ . '/../src/Service/BwXmlParserInterface.php';
require_once __DIR__ . '/../src/Service/BwBackupValidatorInterface.php';
require_once __DIR__ . '/../src/Service/Core/BwMaintenanceRestoreCoreServiceInterface.php';

// Service layer - Implementations
require_once __DIR__ . '/../src/Service/BwFilesystemService.php';
require_once __DIR__ . '/../src/Service/BwLoggerService.php';
require_once __DIR__ . '/../src/Service/BwUserStateService.php';
require_once __DIR__ . '/../src/Service/BwXmlParserService.php';
require_once __DIR__ . '/../src/Service/BwBackupValidatorService.php';
require_once __DIR__ . '/../src/Service/Core/BwMaintenanceRestoreCoreService.php';
require_once __DIR__ . '/../src/Service/Core/BwRestoreState.php';
require_once __DIR__ . '/../src/Exception/BwPostmanRestoreException.php';

// Load BwLogger class (Libraries/ not covered by JLoader namespace registration in provider.php:32-34)
// Idempotency guard: class_exists with false does NOT trigger autoload
if (!class_exists(
    \BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwLogger::class,
    false
)) {
    require_once __DIR__ . '/../Libraries/BwLogger.php';
}

// Register BwLogger with the LoggerRegistry via anonymous subclass
(new class extends Log {
    public function __construct()
    {
        parent::__construct();
    }
})->registerLogger(
    'bwpostman',
    \BoldtWebservice\Component\BwPostman\Administrator\Libraries\BwLogger::class
);

// Service layer - Aware interfaces and traits
require_once __DIR__ . '/../src/Service/BwFilesystemServiceAwareInterface.php';
require_once __DIR__ . '/../src/Service/BwFilesystemServiceAwareTrait.php';
require_once __DIR__ . '/../src/Service/BwLoggerServiceAwareInterface.php';
require_once __DIR__ . '/../src/Service/BwLoggerServiceAwareTrait.php';
require_once __DIR__ . '/../src/Service/BwUserStateServiceAwareInterface.php';
require_once __DIR__ . '/../src/Service/BwUserStateServiceAwareTrait.php';
require_once __DIR__ . '/../src/Service/BwXmlParserServiceAwareInterface.php';
require_once __DIR__ . '/../src/Service/BwXmlParserServiceAwareTrait.php';
require_once __DIR__ . '/../src/Service/BwBackupValidatorServiceAwareInterface.php';
require_once __DIR__ . '/../src/Service/BwBackupValidatorServiceAwareTrait.php';
require_once __DIR__ . '/../src/Service/Core/BwMaintenanceRestoreCoreServiceAwareInterface.php';
require_once __DIR__ . '/../src/Service/Core/BwMaintenanceRestoreCoreServiceAwareTrait.php';

// Load traits

// HTML Service
require_once __DIR__ . '/../src/Service/Html/BwPostman.php';

use BoldtWebservice\Component\BwPostman\MVC\BwPostmanMVCFactory;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwFilesystemService;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwFilesystemInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwLoggerInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwLoggerService;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwUserStateInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwUserStateService;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwXmlParserInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwXmlParserService;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwBackupValidatorInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwBackupValidatorService;
use Psr\Log\LoggerInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwMaintenanceRestoreCoreService;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwMaintenanceRestoreCoreServiceInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwRestoreState;
use Joomla\CMS\Component\Router\RouterFactoryInterface;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\Extension\Service\Provider\RouterFactory;
use Joomla\CMS\HTML\Registry;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Extension\BwPostmanComponent;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

/**
 * The service provider of the component.
 *
 * It defines HOW each service is created – not WHO consumes it.
 * On boot Joomla creates a child container and runs this register() once.
 * The provider applies to Site AND Administrator (com_content does the same).
 *
 * @since  4.0.0
 */
return new class implements ServiceProviderInterface
{
	/**
	 * Registers the services of the component in the DI container.
	 *
	 * Services are always keyed by the interface, so the implementation
	 * can be swapped later without touching any consumer.
	 *
	 * @param   Container  $container  The DI container.
	 *
	 * @return  void
	 *
	 * @since   4.0.0
	 */
	public function register(Container $container): void
    {
		$container->registerServiceProvider(new MVCFactory('\\BoldtWebservice\\Component\\BwPostman'));
		$container->registerServiceProvider(new ComponentDispatcherFactory('\\BoldtWebservice\\Component\\BwPostman'));
		$container->registerServiceProvider(new RouterFactory('\\BoldtWebservice\\Component\\BwPostman'));

		$container->set(
			BwFilesystemInterface::class,
			static fn (Container $c) => new BwFilesystemService()
		);

		$container->set(
			BwUserStateInterface::class,
			static fn (Container $c) => new BwUserStateService()
		);

		$container->set(
			BwLoggerInterface::class,
			static fn (Container $c) => new BwLoggerService()
		);

		$container->set(
			BwXmlParserInterface::class,
			static fn (Container $c) => new BwXmlParserService()
		);

		$container->set(
			BwBackupValidatorInterface::class,
			static fn (Container $c) => new BwBackupValidatorService(
				$c->get(BwXmlParserInterface::class),
				$c->get(BwLoggerInterface::class)
			)
		);

		// Register restore core service
		$container->set(
			BwMaintenanceRestoreCoreServiceInterface::class,
			static fn (Container $c) => new BwMaintenanceRestoreCoreService(
				$c->get(DatabaseInterface::class)
			)
		);

		// Register our custom MVC factory instead of the core one,
		// so that models (Site and Admin!) get their services injected.
		$container->set(
			MVCFactoryInterface::class,
			static fn (Container $c) => new BwPostmanMVCFactory('\\BoldtWebservice\\Component\\BwPostman', $c)
		);

		$container->set(
			ComponentInterface::class,
			function (Container $container)
			{
				$component = new BwPostmanComponent($container->get(ComponentDispatcherFactoryInterface::class));

				$component->setRegistry($container->get(Registry::class));
				$component->setMVCFactory($container->get(MVCFactoryInterface::class));
				$component->setRouterFactory($container->get(RouterFactoryInterface::class));

				return $component;
			}
		);

		// Route Log::add() entries of category com_bwpostman to bwpostman/BwPostman.log
		Log::addLogger(
		    ['logger' => 'bwpostman', 'text_file' => 'bwpostman/BwPostman.log'],
		    Log::ALL,
		    ['com_bwpostman']
		);
	}
};
