<?php

namespace GrafAtRuss\Component\Ytproxies\Api\Model;

\defined('_JEXEC') or die;

use GrafAtRuss\Component\Ytproxies\Administrator\Model\ProxyModel as AdminProxyModel;

class ProxyModel extends AdminProxyModel
{
    public function getItem($pk = null)
    {
        $item = parent::getItem($pk);

        if (empty($item->id) || (string) $item->status !== 'alive' || !(int) $item->youtube_ok) {
            return false;
        }

        return $item;
    }
}
