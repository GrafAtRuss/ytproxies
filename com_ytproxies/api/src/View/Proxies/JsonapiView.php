<?php

namespace GrafAtRuss\Component\Ytproxies\Api\View\Proxies;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\JsonApiView as BaseJsonApiView;

class JsonapiView extends BaseJsonApiView
{
    protected $fieldsToRenderItem = [
        'id',
        'protocol',
        'host',
        'port',
        'country',
        'latency_ms',
        'status',
        'youtube_ok',
        'http_code',
        'last_ok',
        'last_check',
    ];

    protected $fieldsToRenderList = [
        'id',
        'protocol',
        'host',
        'port',
        'country',
        'latency_ms',
        'status',
        'youtube_ok',
        'http_code',
        'last_ok',
        'last_check',
    ];
}
