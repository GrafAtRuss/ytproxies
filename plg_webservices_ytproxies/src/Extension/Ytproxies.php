<?php

namespace GrafAtRuss\Plugin\WebServices\Ytproxies\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Event\Application\BeforeApiRouteEvent;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;
use Joomla\Router\Route;

final class Ytproxies extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            'onBeforeApiRoute' => 'onBeforeApiRoute',
        ];
    }

    public function onBeforeApiRoute(BeforeApiRouteEvent $event): void
    {
        $router = $event->getRouter();
        $get = ['component' => 'com_ytproxies', 'public' => false];

        $router->addRoutes([
            new Route(['GET'], 'v1/ytproxies/proxies', 'proxies.displayList', [], $get),
            new Route(['GET'], 'v1/ytproxies/proxies/:id', 'proxies.displayItem', ['id' => '(\d+)'], $get),
        ]);
    }
}
