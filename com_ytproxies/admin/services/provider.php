<?php

\defined('_JEXEC') or die;

use GrafAtRuss\Component\Ytproxies\Administrator\Extension\YtproxiesComponent;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\HTML\Registry;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\GrafAtRuss\\Component\\Ytproxies'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\GrafAtRuss\\Component\\Ytproxies'));

        $container->set(
            ComponentInterface::class,
            function (Container $container) {
                $component = new YtproxiesComponent($container->get(ComponentDispatcherFactoryInterface::class));
                $component->setRegistry($container->get(Registry::class));
                $component->setMVCFactory($container->get(MVCFactoryInterface::class));

                return $component;
            }
        );
    }
};
