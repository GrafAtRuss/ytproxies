<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\Controller;

\defined('_JEXEC') or die;

use GrafAtRuss\Component\Ytproxies\Administrator\Service\Checker;
use GrafAtRuss\Component\Ytproxies\Administrator\Service\Repository;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\Router\Route;

class ProxiesController extends AdminController
{
    protected $text_prefix = 'COM_YTPROXIES_PROXY';

    public function getModel($name = 'Proxy', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }

    public function check(): void
    {
        $this->checkToken();
        $this->assertCanCheck();
        $ids = array_map('intval', (array) $this->input->get('cid', [], 'array'));
        $this->checkIds($ids);
    }

    public function checkbatch(): void
    {
        $this->checkToken();
        $this->assertCanCheck();
        $repository = new Repository();
        $batch = max(1, (int) \GrafAtRuss\Component\Ytproxies\Administrator\Helper\YtproxiesHelper::params()->get('batch_size', 30));
        $rows = $repository->nextBatch($batch);
        $this->finishCheck($rows);
    }

    public function purge(): void
    {
        $this->checkToken();
        $this->assertCanCheck();
        $removed = (new Repository())->purge(true);
        $this->setMessage(Text::sprintf('COM_YTPROXIES_PURGED', $removed));
        $this->setRedirect(Route::_('index.php?option=com_ytproxies&view=proxies', false));
    }

    /**
     * @param  list<int>  $ids
     */
    private function checkIds(array $ids): void
    {
        $rows = (new Repository())->byIds($ids);
        $this->finishCheck($rows);
    }

    /**
     * @param  list<object>  $rows
     */
    private function finishCheck(array $rows): void
    {
        if (\function_exists('ignore_user_abort')) {
            ignore_user_abort(true);
        }

        if (\function_exists('set_time_limit')) {
            @set_time_limit(180);
        }

        try {
            $result = (new Checker())->checkRows($rows);
            $message = Text::sprintf('COM_YTPROXIES_CHECK_DONE', (int) $result['checked'], (int) $result['alive'], (int) $result['dead']);

            if ((int) $result['alive'] === 0 && (string) $result['error'] !== '') {
                $message .= ' ' . Text::sprintf('COM_YTPROXIES_CHECK_SAMPLE', $result['error']);
            }

            $this->setMessage($message, (int) $result['checked'] > 0 && (int) $result['alive'] === 0 ? 'warning' : 'message');
        } catch (\Throwable $e) {
            $this->setMessage(Text::sprintf('COM_YTPROXIES_RUN_FAIL', $e->getMessage()), 'error');
        }

        $this->setRedirect(Route::_('index.php?option=com_ytproxies&view=proxies', false));
    }

    private function assertCanCheck(): void
    {
        $user = $this->app->getIdentity();

        if (!$user->authorise('core.edit.state', 'com_ytproxies') && !$user->authorise('core.admin', 'com_ytproxies')) {
            throw new \Exception(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }
}
