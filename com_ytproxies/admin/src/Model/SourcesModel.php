<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\QueryInterface;

class SourcesModel extends ListModel
{
    public function __construct($config = [], $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = [
                'id', 'a.id',
                'title', 'a.title',
                'enabled', 'a.enabled',
                'ordering', 'a.ordering',
                'protocol', 'a.protocol',
                'last_fetch', 'a.last_fetch',
            ];
        }

        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'a.ordering', $direction = 'ASC')
    {
        parent::populateState($ordering, $direction);

        $allowed = ['a.id', 'a.title', 'a.enabled', 'a.ordering', 'a.protocol', 'a.last_fetch'];

        if (!\in_array((string) $this->state->get('list.ordering'), $allowed, true)) {
            $this->setState('list.ordering', 'a.ordering');
        }

        $dir = strtoupper((string) $this->state->get('list.direction'));

        if (!\in_array($dir, ['ASC', 'DESC'], true)) {
            $this->setState('list.direction', 'ASC');
        }
    }

    public function isValidFilterColumn($column): bool
    {
        return \in_array($column, ['a.id', 'a.title', 'a.enabled', 'a.ordering', 'a.protocol', 'a.last_fetch'], true);
    }

    protected function getListQuery(): QueryInterface
    {
        $db = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('a.*')
            ->from($db->quoteName('#__ytproxies_sources', 'a'));

        $search = trim((string) $this->getState('filter.search'));

        if ($search !== '') {
            $like = $db->quote('%' . $db->escape($search, true) . '%', false);
            $query->where(
                '(' . $db->quoteName('a.title') . ' LIKE ' . $like . ' ESCAPE ' . $db->quote('\\')
                . ' OR ' . $db->quoteName('a.url') . ' LIKE ' . $like . ' ESCAPE ' . $db->quote('\\') . ')'
            );
        }

        $enabled = $this->getState('filter.enabled');

        if ($enabled !== null && $enabled !== '') {
            $query->where($db->quoteName('a.enabled') . ' = ' . (int) $enabled);
        }

        $order = (string) $this->state->get('list.ordering', 'a.ordering');
        $dir = (string) $this->state->get('list.direction', 'ASC');
        $query->order($db->escape($order) . ' ' . $db->escape($dir));

        return $query;
    }
}
