<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSApplicationInterface;

final class JsonResponse
{
    public static function send(CMSApplicationInterface $app, array $payload, int $status = 200): void
    {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($body === false) {
            $body = '{"ok":false,"error":"encode"}';
            $status = 500;
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            header('X-Content-Type-Options: nosniff');
        }

        echo $body;
        $app->close();
    }

    public static function providedKey(\Joomla\Input\Input $input): string
    {
        $key = trim($input->getString('key', ''));

        if ($key === '') {
            $key = trim($input->server->getString('HTTP_X_YTPROXIES_KEY', ''));
        }

        if ($key === '') {
            $auth = $input->server->getString('HTTP_AUTHORIZATION', '');

            if (preg_match('/Bearer\s+(\S+)/i', $auth, $match)) {
                $key = $match[1];
            }
        }

        return $key;
    }

    public static function keysMatch(string $expected, string $given): bool
    {
        if ($expected === '' || $given === '') {
            return false;
        }

        return hash_equals($expected, $given);
    }
}
