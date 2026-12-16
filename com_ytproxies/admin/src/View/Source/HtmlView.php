<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\View\Source;

\defined('_JEXEC') or die;

use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    public $form;

    public $item;

    public function display($tpl = null): void
    {
        $this->form = $this->get('Form');
        $this->item = $this->get('Item');

        $canDo = ContentHelper::getActions('com_ytproxies');
        $isNew = empty($this->item->id);
        ToolbarHelper::title(Text::_($isNew ? 'COM_YTPROXIES_SOURCE_NEW' : 'COM_YTPROXIES_SOURCE_EDIT'), 'edit');

        if ($canDo->get('core.edit') || $canDo->get('core.create')) {
            ToolbarHelper::apply('source.apply');
            ToolbarHelper::save('source.save');
        }

        ToolbarHelper::cancel('source.cancel', $isNew ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');

        parent::display($tpl);
    }
}
