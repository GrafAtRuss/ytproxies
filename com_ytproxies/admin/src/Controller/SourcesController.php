<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\Controller;

\defined('_JEXEC') or die;

use GrafAtRuss\Component\Ytproxies\Administrator\Service\Collector;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\Router\Route;

class SourcesController extends AdminController
{
    protected $text_prefix = 'COM_YTPROXIES_SOURCE';

    public function getModel($name = 'Source', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }

    public function fetch(): void
    {
        $this->checkToken();
        $user = $this->app->getIdentity();

        if (!$user->authorise('core.edit.state', 'com_ytproxies') && !$user->authorise('core.admin', 'com_ytproxies')) {
            throw new \Exception(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $ids = array_map('intval', (array) $this->input->get('cid', [], 'array'));
        $ids = array_values(array_filter($ids));
        $db = (new \GrafAtRuss\Component\Ytproxies\Administrator\Service\Repository())->db();
        $messages = [];

        if ($ids !== []) {
            $query = $db->getQuery(true)
                ->select('*')
                ->from($db->quoteName('#__ytproxies_sources'))
                ->where($db->quoteName('id') . ' IN (' . implode(',', $ids) . ')');
            $sources = $db->setQuery($query)->loadObjectList() ?: [];
            $collector = new Collector();

            foreach ($sources as $source) {
                $stat = $collector->fetchSource($source);
                $messages[] = $source->title . ': ' . $stat['message'];
            }
        }

        $this->setMessage($messages === [] ? Text::_('COM_YTPROXIES_FETCH_EMPTY') : implode(' · ', $messages));
        $this->setRedirect(Route::_('index.php?option=com_ytproxies&view=sources', false));
    }
}
