<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\Model;

\defined('_JEXEC') or die;

use GrafAtRuss\Component\Ytproxies\Administrator\Service\Repository;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseModel;
use Joomla\Database\DatabaseInterface;

class DashboardModel extends BaseModel
{
    /**
     * @return array<string,int>
     */
    public function getCounts(): array
    {
        return (new Repository())->counts();
    }

    /**
     * @return list<object>
     */
    public function getRuns(): array
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__ytproxies_runs'))
            ->order($db->quoteName('id') . ' DESC');
        $db->setQuery($query, 0, 8);

        return $db->loadObjectList() ?: [];
    }

    /**
     * @return array{enabled:int,total:int}
     */
    public function getSourceStats(): array
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $total = (int) $db->setQuery('SELECT COUNT(*) FROM ' . $db->quoteName('#__ytproxies_sources'))->loadResult();
        $enabled = (int) $db->setQuery(
            'SELECT COUNT(*) FROM ' . $db->quoteName('#__ytproxies_sources') . ' WHERE ' . $db->quoteName('enabled') . ' = 1'
        )->loadResult();

        return ['enabled' => $enabled, 'total' => $total];
    }
}
