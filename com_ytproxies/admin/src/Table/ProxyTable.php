<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\Table;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;

class ProxyTable extends Table
{
    public function __construct(DatabaseInterface $db)
    {
        parent::__construct('#__ytproxies_proxies', 'id', $db);
    }

    public function check(): bool
    {
        $protocol = strtolower(trim((string) $this->protocol));

        if (!\in_array($protocol, ['http', 'https', 'socks4', 'socks5'], true)) {
            $this->setError(Text::_('COM_YTPROXIES_ERR_PROTOCOL'));

            return false;
        }

        $this->protocol = $protocol;
        $this->host = trim((string) $this->host);
        $this->port = (int) $this->port;
        $this->country = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string) $this->country) ?? '', 0, 8));

        if (!filter_var($this->host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $this->setError(Text::_('COM_YTPROXIES_ERR_HOST'));

            return false;
        }

        if ($this->port < 1 || $this->port > 65535) {
            $this->setError(Text::_('COM_YTPROXIES_ERR_PORT'));

            return false;
        }

        return true;
    }

    public function store($updateNulls = true): bool
    {
        $date = Factory::getDate()->toSql();
        $userId = (int) Factory::getApplication()->getIdentity()->id;

        if (!(int) $this->id) {
            $this->created = $date;
            $this->created_by = $userId;
            $this->first_seen = $this->first_seen ?: $date;
            $this->last_seen = $date;
            $this->status = $this->status ?: 'new';
        }

        $this->modified = $date;
        $this->modified_by = $userId;

        return parent::store($updateNulls);
    }
}
