<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\Controller;

\defined('_JEXEC') or die;

use GrafAtRuss\Component\Ytproxies\Administrator\Service\CronRunner;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

class DisplayController extends BaseController
{
    protected $default_view = 'dashboard';

    public function display($cachable = false, $urlparams = []): static
    {
        $view = $this->input->getCmd('view', $this->default_view);

        if (!\in_array($view, ['dashboard', 'proxies', 'proxy', 'sources', 'source'], true)) {
            $view = 'dashboard';
            $this->input->set('view', $view);
        }

        return parent::display($cachable, $urlparams);
    }

    public function collect(): void
    {
        $this->runMode('collect');
    }

    public function check(): void
    {
        $this->runMode('check');
    }

    public function run(): void
    {
        $this->runMode('run');
    }

    private function runMode(string $mode): void
    {
        $this->checkToken();
        $user = $this->app->getIdentity();

        if (!$user->authorise('core.edit.state', 'com_ytproxies') && !$user->authorise('core.admin', 'com_ytproxies')) {
            throw new \Exception(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $result = (new CronRunner())->run($mode);

        if (empty($result['ok'])) {
            $this->setMessage(Text::sprintf('COM_YTPROXIES_RUN_FAIL', (string) ($result['error'] ?? '')), 'error');
        } else {
            $this->setMessage(Text::sprintf(
                'COM_YTPROXIES_RUN_OK',
                (int) ($result['parsed'] ?? 0),
                (int) ($result['checked'] ?? 0),
                (int) ($result['alive'] ?? 0),
                (int) ($result['dead'] ?? 0)
            ) . $this->sample($result));
        }

        $this->setRedirect(Route::_('index.php?option=com_ytproxies&view=dashboard', false));
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function sample(array $result): string
    {
        if ((int) ($result['alive'] ?? 0) !== 0 || (int) ($result['checked'] ?? 0) === 0) {
            return '';
        }

        $error = (string) ($result['sample'] ?? '');

        return $error === '' ? '' : ' ' . Text::sprintf('COM_YTPROXIES_CHECK_SAMPLE', $error);
    }
}
