<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\View\Sources;

\defined('_JEXEC') or die;

use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    public array $items = [];

    public $pagination;

    public $state;

    public $filterForm;

    public array $activeFilters = [];

    public function display($tpl = null): void
    {
        $this->items = $this->get('Items') ?: [];
        $this->pagination = $this->get('Pagination');
        $this->state = $this->get('State');
        $this->filterForm = $this->get('FilterForm');
        $this->activeFilters = $this->get('ActiveFilters') ?: [];

        if (\count($errors = $this->get('Errors'))) {
            throw new GenericDataException(implode("\n", $errors), 500);
        }

        $canDo = ContentHelper::getActions('com_ytproxies');
        ToolbarHelper::title(Text::_('COM_YTPROXIES_SOURCES'), 'link');

        if ($canDo->get('core.create')) {
            ToolbarHelper::addNew('source.add');
        }

        if ($canDo->get('core.edit.state')) {
            ToolbarHelper::publish('sources.publish', 'JTOOLBAR_ENABLE', true);
            ToolbarHelper::unpublish('sources.unpublish', 'JTOOLBAR_DISABLE', true);
            ToolbarHelper::custom('sources.fetch', 'download', '', 'COM_YTPROXIES_FETCH_SELECTED', true);
        }

        if ($canDo->get('core.delete')) {
            ToolbarHelper::deleteList('JGLOBAL_CONFIRM_DELETE', 'sources.delete');
        }

        if ($canDo->get('core.admin') || $canDo->get('core.options')) {
            ToolbarHelper::preferences('com_ytproxies');
        }

        $wa = $this->getDocument()->getWebAssetManager();
        $wa->registerAndUseStyle('com_ytproxies.admin', 'media/com_ytproxies/css/admin.css');

        parent::display($tpl);
    }
}
