<?php

namespace GrafAtRuss\Component\Ytproxies\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Exception\RouteNotFoundException;

class DisplayController extends BaseController
{
    public function display($cachable = false, $urlparams = [])
    {
        throw new RouteNotFoundException(Text::_('COM_YTPROXIES_FRONTEND_DISABLED'), 404);
    }
}
