<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\QueryInterface;

class ProxiesModel extends ListModel
{
    public function __construct($config = [], $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = [
                'id', 'a.id',
                'protocol', 'a.protocol',
                'host', 'a.host',
                'port', 'a.port',
                'country', 'a.country',
                'status', 'a.status',
                'latency_ms', 'a.latency_ms',
                'last_check', 'a.last_check',
                'last_ok', 'a.last_ok',
                'fail_streak', 'a.fail_streak',
                'http_code', 'a.http_code',
            ];
        }

        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'a.id', $direction = 'DESC')
    {
        parent::populateState($ordering, $direction);

        $allowed = [
            'a.id', 'a.protocol', 'a.host', 'a.port', 'a.country', 'a.status',
            'a.latency_ms', 'a.last_check', 'a.last_ok', 'a.fail_streak', 'a.http_code',
        ];
        $order = (string) $this->state->get('list.ordering');

        if (!\in_array($order, $allowed, true)) {
            $this->setState('list.ordering', 'a.id');
        }

        $dir = strtoupper((string) $this->state->get('list.direction'));

        if (!\in_array($dir, ['ASC', 'DESC'], true)) {
            $this->setState('list.direction', 'DESC');
        }
    }

    public function isValidFilterColumn($column): bool
    {
        return \in_array($column, [
            'a.id', 'a.protocol', 'a.host', 'a.port', 'a.country', 'a.status',
            'a.latency_ms', 'a.last_check', 'a.last_ok', 'a.fail_streak', 'a.http_code',
        ], true);
    }

    protected function getListQuery(): QueryInterface
    {
        $db = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('a.*')
            ->from($db->quoteName('#__ytproxies_proxies', 'a'));

        $search = trim((string) $this->getState('filter.search'));

        if ($search !== '') {
            $like = $db->quote('%' . $db->escape($search, true) . '%', false);
            $query->where($db->quoteName('a.host') . ' LIKE ' . $like . ' ESCAPE ' . $db->quote('\\'));
        }

        $status = (string) $this->getState('filter.status');

        if (\in_array($status, ['alive', 'new', 'dead'], true)) {
            $query->where($db->quoteName('a.status') . ' = ' . $db->quote($status));
        }

        $protocol = (string) $this->getState('filter.protocol');

        if (\in_array($protocol, ['http', 'https', 'socks4', 'socks5'], true)) {
            $query->where($db->quoteName('a.protocol') . ' = ' . $db->quote($protocol));
        }

        $order = (string) $this->state->get('list.ordering', 'a.id');
        $dir = (string) $this->state->get('list.direction', 'DESC');
        $query->order($db->escape($order) . ' ' . $db->escape($dir));

        return $query;
    }
}
