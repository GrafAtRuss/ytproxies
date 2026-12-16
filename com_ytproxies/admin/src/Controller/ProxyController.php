<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\FormController;

class ProxyController extends FormController
{
    protected $view_list = 'proxies';
    protected $text_prefix = 'COM_YTPROXIES_PROXY';
}
