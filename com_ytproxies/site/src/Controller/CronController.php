<?php

namespace GrafAtRuss\Component\Ytproxies\Site\Controller;

\defined('_JEXEC') or die;

use GrafAtRuss\Component\Ytproxies\Administrator\Helper\JsonResponse;
use GrafAtRuss\Component\Ytproxies\Administrator\Helper\YtproxiesHelper;
use GrafAtRuss\Component\Ytproxies\Administrator\Service\CronRunner;
use Joomla\CMS\MVC\Controller\BaseController;

class CronController extends BaseController
{
    public function run(): void
    {
        $this->executeMode('run');
    }

    public function collect(): void
    {
        $this->executeMode('collect');
    }

    public function check(): void
    {
        $this->executeMode('check');
    }

    private function executeMode(string $mode): void
    {
        $this->app->allowCache(false);
        $expected = (string) YtproxiesHelper::params()->get('cron_key', '');
        $given = JsonResponse::providedKey($this->input);

        if (!JsonResponse::keysMatch($expected, $given)) {
            JsonResponse::send($this->app, ['ok' => false, 'error' => 'forbidden'], 403);
        }

        $result = (new CronRunner())->run($mode);
        $status = !empty($result['ok']) ? 200 : (($result['error'] ?? '') === 'busy' ? 429 : 500);
        JsonResponse::send($this->app, $result, $status);
    }
}
