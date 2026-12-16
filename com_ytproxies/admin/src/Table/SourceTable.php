<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\Table;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;

class SourceTable extends Table
{
    public function __construct(DatabaseInterface $db)
    {
        $this->setColumnAlias('published', 'enabled');
        parent::__construct('#__ytproxies_sources', 'id', $db);
    }

    public function check(): bool
    {
        $this->title = trim((string) $this->title);
        $this->url = trim((string) $this->url);
        $this->protocol = strtolower(trim((string) $this->protocol));
        $this->format = strtolower(trim((string) $this->format ?: 'auto'));

        if ($this->title === '' || $this->url === '') {
            $this->setError(Text::_('COM_YTPROXIES_ERR_SOURCE'));

            return false;
        }

        if (!preg_match('#^https://#i', $this->url)) {
            $this->setError(Text::_('COM_YTPROXIES_ERR_SOURCE_URL'));

            return false;
        }

        if (!\in_array($this->protocol, ['http', 'https', 'socks4', 'socks5'], true)) {
            $this->protocol = 'http';
        }

        if (!\in_array($this->format, ['auto', 'text', 'json'], true)) {
            $this->format = 'auto';
        }

        return true;
    }

    public function store($updateNulls = false): bool
    {
        $date = Factory::getDate()->toSql();
        $userId = (int) Factory::getApplication()->getIdentity()->id;

        if (!(int) $this->id) {
            $this->created = $date;
            $this->created_by = $userId;
        }

        $this->modified = $date;
        $this->modified_by = $userId;

        return parent::store($updateNulls);
    }
}
