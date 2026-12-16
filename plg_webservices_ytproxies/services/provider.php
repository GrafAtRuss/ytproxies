<?php

\defined('_JEXEC') or die;

use GrafAtRuss\Plugin\WebServices\Ytproxies\Extension\Ytproxies;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            function (Container $container) {
                $plugin = new Ytproxies(
                    (array) PluginHelper::getPlugin('webservices', 'ytproxies')
                );
                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            }
        );
    }
};
