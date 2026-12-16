<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\View\Dashboard;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    public array $counts = [];

    public array $runs = [];

    public array $sources = [];

    public function display($tpl = null): void
    {
        $this->counts = $this->get('Counts') ?: [];
        $this->runs = $this->get('Runs') ?: [];
        $this->sources = $this->get('SourceStats') ?: [];

        ToolbarHelper::title(Text::_('COM_YTPROXIES'), 'refresh');
        $user = $this->getCurrentUser();

        if ($user->authorise('core.admin', 'com_ytproxies') || $user->authorise('core.options', 'com_ytproxies')) {
            ToolbarHelper::preferences('com_ytproxies');
        }

        $wa = $this->getDocument()->getWebAssetManager();
        $wa->registerAndUseStyle('com_ytproxies.admin', 'media/com_ytproxies/css/admin.css');
        $wa->registerAndUseScript('com_ytproxies.admin', 'media/com_ytproxies/js/admin.js');

        parent::display($tpl);
    }
}
