<?php

namespace GrafAtRuss\Component\Ytproxies\Site\Controller;

\defined('_JEXEC') or die;

use GrafAtRuss\Component\Ytproxies\Administrator\Helper\JsonResponse;
use GrafAtRuss\Component\Ytproxies\Administrator\Helper\YtproxiesHelper;
use GrafAtRuss\Component\Ytproxies\Administrator\Service\Repository;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;

class FeedController extends BaseController
{
    public function live(): void
    {
        $this->app->allowCache(false);
        $params = YtproxiesHelper::params();

        if (!(int) $params->get('api_enabled', 1)) {
            JsonResponse::send($this->app, ['ok' => false, 'error' => 'disabled'], 403);
        }

        if ((int) $params->get('api_require_key', 1)) {
            $expected = (string) $params->get('api_key', '');
            $given = JsonResponse::providedKey($this->input);

            if (!JsonResponse::keysMatch($expected, $given)) {
                JsonResponse::send($this->app, ['ok' => false, 'error' => 'forbidden'], 403);
            }
        }

        $protocol = strtolower($this->input->getCmd('protocol', ''));
        $country = strtoupper($this->input->getCmd('country', ''));
        $limit = $this->input->getInt('limit', (int) $params->get('api_default_limit', 100));
        $maxLatency = $this->input->getInt('max_latency', 0);
        $maxAge = $this->input->exists('max_age')
            ? $this->input->getInt('max_age', 0)
            : (int) $params->get('api_max_age', 180);
        $format = strtolower($this->input->getCmd('format', 'json'));

        $items = (new Repository())->live($protocol, $limit, $maxLatency, $country, max(0, $maxAge));

        if ($format === 'txt') {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            if (!headers_sent()) {
                header('Content-Type: text/plain; charset=utf-8');
                header('Cache-Control: no-store');
            }

            foreach ($items as $item) {
                echo $item['url'], "\n";
            }

            $this->app->close();
        }

        JsonResponse::send($this->app, [
            'ok' => true,
            'generated' => Factory::getDate()->toISO8601(true),
            'count' => \count($items),
            'items' => $items,
        ]);
    }
}
