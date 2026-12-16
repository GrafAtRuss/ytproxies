<?php

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

class Com_YtproxiesInstallerScript
{
    public function preflight($type, $parent): bool
    {
        if ($type === 'uninstall') {
            return true;
        }

        if (version_compare(PHP_VERSION, '8.2.0', '<')) {
            throw new \RuntimeException('com_ytproxies requires PHP 8.2 or newer.');
        }

        if (!\extension_loaded('curl')) {
            throw new \RuntimeException('com_ytproxies requires the PHP curl extension.');
        }

        if (version_compare(JVERSION, '5.1.0', '<')) {
            throw new \RuntimeException('com_ytproxies requires Joomla 5.1 or Joomla 6.');
        }

        return true;
    }

    public function postflight($type, $parent): void
    {
        if ($type === 'uninstall') {
            return;
        }

        $this->ensureKeys();
        $this->enablePlugin();

        if ($type === 'install') {
            $this->seedSources();
        }
    }

    private function ensureKeys(): void
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName('params'))
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_ytproxies'));
        $raw = (string) $db->setQuery($query)->loadResult();
        $params = new Registry($raw);
        $changed = false;

        if ((string) $params->get('cron_key', '') === '') {
            $params->set('cron_key', bin2hex(random_bytes(16)));
            $changed = true;
        }

        if ((string) $params->get('api_key', '') === '') {
            $params->set('api_key', bin2hex(random_bytes(16)));
            $changed = true;
        }

        if (!$changed) {
            return;
        }

        $query = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('params') . ' = ' . $db->quote($params->toString()))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_ytproxies'));
        $db->setQuery($query)->execute();
    }

    private function enablePlugin(): void
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('enabled') . ' = 1')
            ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
            ->where($db->quoteName('folder') . ' = ' . $db->quote('webservices'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('ytproxies'));
        $db->setQuery($query)->execute();
    }

    private function seedSources(): void
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $count = (int) $db->setQuery('SELECT COUNT(*) FROM ' . $db->quoteName('#__ytproxies_sources'))->loadResult();

        if ($count > 0) {
            return;
        }

        $now = Factory::getDate()->toSql();
        $sources = [
            ['Monosans HTTP', 'https://raw.githubusercontent.com/monosans/proxy-list/main/proxies/http.txt', 'http', 10],
            ['Monosans SOCKS4', 'https://raw.githubusercontent.com/monosans/proxy-list/main/proxies/socks4.txt', 'socks4', 20],
            ['Monosans SOCKS5', 'https://raw.githubusercontent.com/monosans/proxy-list/main/proxies/socks5.txt', 'socks5', 30],
            ['TheSpeedX HTTP', 'https://raw.githubusercontent.com/TheSpeedX/PROXY-List/master/http.txt', 'http', 40],
            ['TheSpeedX SOCKS4', 'https://raw.githubusercontent.com/TheSpeedX/PROXY-List/master/socks4.txt', 'socks4', 50],
            ['TheSpeedX SOCKS5', 'https://raw.githubusercontent.com/TheSpeedX/PROXY-List/master/socks5.txt', 'socks5', 60],
            ['RoosterKid HTTPS', 'https://raw.githubusercontent.com/roosterkid/openproxylist/main/HTTPS_RAW.txt', 'https', 70],
            ['hookzof SOCKS5', 'https://raw.githubusercontent.com/hookzof/socks5_list/master/proxy.txt', 'socks5', 80],
        ];

        foreach ($sources as $source) {
            $row = (object) [
                'title' => $source[0],
                'url' => $source[1],
                'protocol' => $source[2],
                'format' => 'auto',
                'enabled' => 1,
                'ordering' => $source[3],
                'last_status' => '',
                'last_added' => 0,
                'last_lines' => 0,
                'created' => $now,
                'created_by' => 0,
            ];
            $db->insertObject('#__ytproxies_sources', $row);
        }
    }
}
