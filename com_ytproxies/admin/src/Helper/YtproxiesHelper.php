<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;

final class YtproxiesHelper
{
    public static function params(): Registry
    {
        return ComponentHelper::getParams('com_ytproxies');
    }

    public static function now(): string
    {
        return Factory::getDate()->toSql();
    }

    public static function root(): string
    {
        return rtrim(Uri::root(), '/') . '/';
    }

    public static function cronUrl(string $task = 'cron.run'): string
    {
        $key = (string) self::params()->get('cron_key', '');

        return self::root() . 'index.php?option=com_ytproxies&task=' . rawurlencode($task) . '&key=' . rawurlencode($key);
    }

    public static function feedUrl(): string
    {
        $key = (string) self::params()->get('api_key', '');

        return self::root() . 'index.php?option=com_ytproxies&task=feed.live&key=' . rawurlencode($key);
    }

    public static function joomlaApiUrl(): string
    {
        return self::root() . 'api/index.php/v1/ytproxies/proxies';
    }

    public static function endpointUrl(string $protocol, string $host, int $port): string
    {
        $scheme = match ($protocol) {
            'socks5' => 'socks5',
            'socks4' => 'socks4',
            'https' => 'https',
            default => 'http',
        };

        return $scheme . '://' . $host . ':' . $port;
    }

    public static function randomKey(): string
    {
        return bin2hex(random_bytes(16));
    }
}
