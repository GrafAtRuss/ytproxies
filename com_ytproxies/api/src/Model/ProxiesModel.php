<?php

namespace GrafAtRuss\Component\Ytproxies\Api\Model;

\defined('_JEXEC') or die;

use GrafAtRuss\Component\Ytproxies\Administrator\Helper\YtproxiesHelper;
use GrafAtRuss\Component\Ytproxies\Administrator\Model\ProxiesModel as AdminProxiesModel;
use Joomla\Database\QueryInterface;

class ProxiesModel extends AdminProxiesModel
{
    protected function getListQuery(): QueryInterface
    {
        $query = parent::getListQuery();
        $db = $this->getDatabase();
        $query->where($db->quoteName('a.status') . ' = ' . $db->quote('alive'));
        $query->where($db->quoteName('a.youtube_ok') . ' = 1');

        $maxAge = (int) YtproxiesHelper::params()->get('api_max_age', 180);

        if ($maxAge > 0) {
            $query->where($db->quoteName('a.last_ok') . ' >= DATE_SUB(NOW(), INTERVAL ' . $maxAge . ' MINUTE)');
        }

        $query->clear('order');
        $query->order($db->quoteName('a.latency_ms') . ' ASC');

        return $query;
    }
}
