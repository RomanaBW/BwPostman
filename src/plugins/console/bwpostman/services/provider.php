<?php

/**
 * BwPostman Console Plugin Provider
 *
 * BwPostman console plugin provider for cli.
 *
 * @version %%version_number%%
 * @package BwPostman-CLI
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
defined('_JEXEC') || die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;
use BoldtWebservice\Plugin\Console\BwPostman\Command\CommandFactoryInterface;
use BoldtWebservice\Plugin\Console\BwPostman\Command\CommandFactoryProvider;
use BoldtWebservice\Plugin\Console\BwPostman\Extension\BwPostman;
use Joomla\CMS\Factory;

return new class () implements ServiceProviderInterface {
    /**
     * Registers the service provider with a DI container.
     *
     * @param Container $container The DI container.
     *
     * @return  void
     *
     * @since   4.4.0
     */
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new CommandFactoryProvider());

        $container->set(
            PluginInterface::class,
            function (Container $container)
            {
                $config  = (array)PluginHelper::getPlugin('console', 'bwpostman');
                $subject = $container->get(DispatcherInterface::class);

                $plugin = new BwPostman($subject, $config);

                $plugin->setApplication(Factory::getApplication());

                // Boot component to get MVCFactory - plugin doesn't need separate MVCFactory registration
                $app = Factory::getApplication();
                if (method_exists($app, 'bootComponent'))
                {
                    $component = $app->bootComponent('com_bwpostman');
                    if ($component instanceof \BoldtWebservice\Component\BwPostman\Administrator\Extension\BwPostmanComponent)
                    {
                        $plugin->setMVCFactory($component->getMVCFactory());
                    }
                }

                $plugin->setCLICommandFactory($container->get(CommandFactoryInterface::class));

                return $plugin;
            }
        );
    }
};
