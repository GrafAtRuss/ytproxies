<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Model\AdminModel;

class SourceModel extends AdminModel
{
    protected $text_prefix = 'COM_YTPROXIES_SOURCE';

    public function getForm($data = [], $loadData = true)
    {
        Form::addFormPath(JPATH_ADMINISTRATOR . '/components/com_ytproxies/forms');

        return $this->loadForm('com_ytproxies.source', 'source', ['control' => 'jform', 'load_data' => $loadData]);
    }

    public function getTable($name = 'Source', $prefix = 'Administrator', $options = [])
    {
        return parent::getTable($name, $prefix, $options);
    }

    protected function loadFormData()
    {
        $data = Factory::getApplication()->getUserState('com_ytproxies.edit.source.data', []);

        if (empty($data)) {
            $data = $this->getItem();
        }

        return $data;
    }
}
