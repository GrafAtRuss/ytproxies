<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;

class ProxyModel extends AdminModel
{
    protected $text_prefix = 'COM_YTPROXIES_PROXY';

    public function getForm($data = [], $loadData = true)
    {
        Form::addFormPath(JPATH_ADMINISTRATOR . '/components/com_ytproxies/forms');

        return $this->loadForm('com_ytproxies.proxy', 'proxy', ['control' => 'jform', 'load_data' => $loadData]);
    }

    public function getTable($name = 'Proxy', $prefix = 'Administrator', $options = [])
    {
        return parent::getTable($name, $prefix, $options);
    }

    protected function loadFormData()
    {
        $data = Factory::getApplication()->getUserState('com_ytproxies.edit.proxy.data', []);

        if (empty($data)) {
            $data = $this->getItem();
        }

        return $data;
    }

    public function save($data)
    {
        $data['protocol'] = strtolower(trim((string) ($data['protocol'] ?? 'http')));
        $data['host'] = trim((string) ($data['host'] ?? ''));
        $data['port'] = (int) ($data['port'] ?? 0);

        $db = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__ytproxies_proxies'))
            ->where($db->quoteName('protocol') . ' = ' . $db->quote($data['protocol']))
            ->where($db->quoteName('host') . ' = ' . $db->quote($data['host']))
            ->where($db->quoteName('port') . ' = ' . (int) $data['port']);
        $existing = (int) $db->setQuery($query)->loadResult();
        $current = (int) ($data['id'] ?? 0);

        if ($existing && $existing !== $current) {
            $this->setError(Text::_('COM_YTPROXIES_ERR_DUPLICATE'));

            return false;
        }

        return parent::save($data);
    }
}
