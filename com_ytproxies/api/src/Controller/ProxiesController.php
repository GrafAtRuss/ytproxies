<?php

namespace GrafAtRuss\Component\Ytproxies\Api\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\ApiController;

class ProxiesController extends ApiController
{
    protected $contentType = 'proxies';

    protected $default_view = 'proxies';

    protected function allowAdd($data = [])
    {
        return false;
    }

    protected function allowEdit($data = [], $key = 'id')
    {
        return false;
    }
}
