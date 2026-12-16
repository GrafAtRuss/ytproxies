<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\Service;

\defined('_JEXEC') or die;

use GrafAtRuss\Component\Ytproxies\Administrator\Helper\YtproxiesHelper;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

final class Repository
{
    public function db(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }

    /**
     * @param  list<array{protocol:string,host:string,port:int,country:string}>  $rows
     * @return array{parsed:int,affected:int}
     */
    public function upsert(array $rows, int $sourceId): array
    {
        $rows = $this->dedupe($rows);

        if ($rows === []) {
            return ['parsed' => 0, 'affected' => 0];
        }

        $db = $this->db();
        $now = $db->quote(YtproxiesHelper::now());
        $affected = 0;
        $columns = ['protocol', 'host', 'port', 'country', 'source_id', 'status', 'youtube_ok', 'fail_streak', 'ok_count', 'fail_count', 'last_error', 'first_seen', 'last_seen', 'created'];

        foreach (array_chunk($rows, 200) as $chunk) {
            $tuples = [];

            foreach ($chunk as $row) {
                $tuples[] = '('
                    . $db->quote($row['protocol']) . ','
                    . $db->quote($row['host']) . ','
                    . (int) $row['port'] . ','
                    . $db->quote($row['country']) . ','
                    . $sourceId . ','
                    . $db->quote('new') . ',0,0,0,0,'
                    . $db->quote('') . ','
                    . $now . ',' . $now . ',' . $now
                    . ')';
            }

            $sql = 'INSERT INTO ' . $db->quoteName('#__ytproxies_proxies')
                . ' (' . implode(',', array_map([$db, 'quoteName'], $columns)) . ')'
                . ' VALUES ' . implode(',', $tuples)
                . ' ON DUPLICATE KEY UPDATE '
                . $db->quoteName('last_seen') . ' = ' . $now . ', '
                . $db->quoteName('source_id') . ' = VALUES(' . $db->quoteName('source_id') . '), '
                . $db->quoteName('country') . ' = IF(VALUES(' . $db->quoteName('country') . ') = ' . $db->quote('') . ', '
                . $db->quoteName('country') . ', VALUES(' . $db->quoteName('country') . '))';

            $db->setQuery($sql)->execute();
            $affected += (int) $db->getAffectedRows();
        }

        return ['parsed' => count($rows), 'affected' => $affected];
    }

    /**
     * @param  list<array{protocol:string,host:string,port:int,country:string}>  $rows
     * @return list<array{protocol:string,host:string,port:int,country:string}>
     */
    public function unknown(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $hosts = [];

        foreach ($rows as $row) {
            $hosts[(string) $row['host']] = true;
        }

        $db = $this->db();
        $known = [];

        foreach (array_chunk(array_keys($hosts), 400) as $part) {
            $quoted = [];

            foreach ($part as $host) {
                $quoted[] = $db->quote($host);
            }

            $sql = 'SELECT ' . $db->quoteName('protocol') . ', ' . $db->quoteName('host') . ', ' . $db->quoteName('port')
                . ' FROM ' . $db->quoteName('#__ytproxies_proxies')
                . ' WHERE ' . $db->quoteName('host') . ' IN (' . implode(',', $quoted) . ')';

            foreach ($db->setQuery($sql)->loadObjectList() ?: [] as $have) {
                $known[$have->protocol . '|' . $have->host . '|' . (int) $have->port] = true;
            }
        }

        $out = [];

        foreach ($rows as $row) {
            $key = $row['protocol'] . '|' . $row['host'] . '|' . (int) $row['port'];

            if (!isset($known[$key])) {
                $out[$key] = $row;
            }
        }

        return array_values($out);
    }

    /**
     * @param  list<int>  $ids
     */
    public function deleteIds(array $ids): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if ($ids === []) {
            return 0;
        }

        $db = $this->db();
        $removed = 0;

        foreach (array_chunk($ids, 400) as $part) {
            $query = $db->getQuery(true)
                ->delete($db->quoteName('#__ytproxies_proxies'))
                ->where($db->quoteName('id') . ' IN (' . implode(',', $part) . ')');
            $db->setQuery($query)->execute();
            $removed += (int) $db->getAffectedRows();
        }

        return $removed;
    }

    /**
     * @param  list<array{protocol:string,host:string,port:int,country:string}>  $rows
     * @return list<array{protocol:string,host:string,port:int,country:string}>
     */
    private function dedupe(array $rows): array
    {
        $out = [];

        foreach ($rows as $row) {
            $key = $row['protocol'] . '|' . $row['host'] . '|' . $row['port'];
            $out[$key] = $row;
        }

        return array_values($out);
    }

    public function cap(): int
    {
        $max = max(100, (int) YtproxiesHelper::params()->get('max_proxies', 8000));
        $db = $this->db();
        $count = (int) $db->setQuery('SELECT COUNT(*) FROM ' . $db->quoteName('#__ytproxies_proxies'))->loadResult();

        if ($count <= $max) {
            return 0;
        }

        $overflow = $count - $max;
        $sql = 'DELETE FROM ' . $db->quoteName('#__ytproxies_proxies')
            . ' WHERE ' . $db->quoteName('id') . ' IN ('
            . 'SELECT ' . $db->quoteName('id') . ' FROM ('
            . 'SELECT ' . $db->quoteName('id') . ' FROM ' . $db->quoteName('#__ytproxies_proxies')
            . ' WHERE ' . $db->quoteName('status') . ' <> ' . $db->quote('alive')
            . ' ORDER BY ' . $db->quoteName('last_seen') . ' ASC'
            . ' LIMIT ' . (int) $overflow
            . ') AS ytp_cap)';
        $db->setQuery($sql)->execute();

        return (int) $db->getAffectedRows();
    }

    public function purge(bool $immediate = false): int
    {
        $db = $this->db();
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__ytproxies_proxies'));

        if ($immediate) {
            $query->where(
                '('
                . $db->quoteName('status') . ' = ' . $db->quote('dead')
                . ' OR (' . $db->quoteName('status') . ' <> ' . $db->quote('alive')
                . ' AND ' . $db->quoteName('fail_streak') . ' > 0)'
                . ')'
            );
        } else {
            $days = (int) YtproxiesHelper::params()->get('purge_dead_days', 2);

            if ($days <= 0) {
                return 0;
            }

            $query->where($db->quoteName('status') . ' = ' . $db->quote('dead'))
                ->where($db->quoteName('last_check') . ' < DATE_SUB(NOW(), INTERVAL ' . $days . ' DAY)');
        }

        $db->setQuery($query)->execute();

        return (int) $db->getAffectedRows();
    }

    /**
     * @return list<object>
     */
    public function nextBatch(int $limit): array
    {
        $limit = max(1, min(200, $limit));
        $params = YtproxiesHelper::params();
        $aliveMin = max(1, (int) $params->get('alive_recheck', 20));
        $retryMin = max(1, (int) $params->get('retry_minutes', 15));
        $maxFail = max(1, (int) $params->get('max_fail_streak', 3));
        $db = $this->db();

        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__ytproxies_proxies', 'a'))
            ->where(
                '('
                . $db->quoteName('a.last_check') . ' IS NULL'
                . ' OR (' . $db->quoteName('a.status') . ' = ' . $db->quote('alive')
                . ' AND ' . $db->quoteName('a.last_check') . ' < DATE_SUB(NOW(), INTERVAL ' . $aliveMin . ' MINUTE))'
                . ' OR (' . $db->quoteName('a.status') . ' <> ' . $db->quote('alive')
                . ' AND ' . $db->quoteName('a.fail_streak') . ' < ' . $maxFail
                . ' AND ' . $db->quoteName('a.last_check') . ' < DATE_SUB(NOW(), INTERVAL ' . $retryMin . ' MINUTE))'
                . ')'
            )
            ->order('CASE ' . $db->quoteName('a.status') . ' WHEN ' . $db->quote('new') . ' THEN 0 WHEN ' . $db->quote('alive') . ' THEN 1 ELSE 2 END ASC')
            ->order($db->quoteName('a.id') . ' DESC');

        $db->setQuery($query, 0, $limit);

        return $db->loadObjectList() ?: [];
    }

    /**
     * @param  list<int>  $ids
     * @return list<object>
     */
    public function byIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if ($ids === []) {
            return [];
        }

        $db = $this->db();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__ytproxies_proxies'))
            ->where($db->quoteName('id') . ' IN (' . implode(',', $ids) . ')');
        $db->setQuery($query);

        return $db->loadObjectList() ?: [];
    }

    /**
     * @param  array{ok:bool,latency:int,code:int,error:string}  $result
     */
    public function applyCheck(object $row, array $result): void
    {
        $db = $this->db();
        $now = YtproxiesHelper::now();
        $maxFail = max(1, (int) YtproxiesHelper::params()->get('max_fail_streak', 3));
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__ytproxies_proxies'))
            ->where($db->quoteName('id') . ' = ' . (int) $row->id);

        if ($result['ok']) {
            $query
                ->set($db->quoteName('status') . ' = ' . $db->quote('alive'))
                ->set($db->quoteName('youtube_ok') . ' = 1')
                ->set($db->quoteName('fail_streak') . ' = 0')
                ->set($db->quoteName('ok_count') . ' = ' . $db->quoteName('ok_count') . ' + 1')
                ->set($db->quoteName('latency_ms') . ' = ' . (int) $result['latency'])
                ->set($db->quoteName('http_code') . ' = ' . (int) $result['code'])
                ->set($db->quoteName('last_error') . ' = ' . $db->quote(''))
                ->set($db->quoteName('last_check') . ' = ' . $db->quote($now))
                ->set($db->quoteName('last_ok') . ' = ' . $db->quote($now));
        } else {
            $streak = (int) $row->fail_streak + 1;
            $status = $streak >= $maxFail ? 'dead' : 'new';
            $query
                ->set($db->quoteName('status') . ' = ' . $db->quote($status))
                ->set($db->quoteName('youtube_ok') . ' = 0')
                ->set($db->quoteName('fail_streak') . ' = ' . $streak)
                ->set($db->quoteName('fail_count') . ' = ' . $db->quoteName('fail_count') . ' + 1')
                ->set($db->quoteName('latency_ms') . ' = NULL')
                ->set($db->quoteName('http_code') . ' = ' . ((int) $result['code'] > 0 ? (int) $result['code'] : 'NULL'))
                ->set($db->quoteName('last_error') . ' = ' . $db->quote(substr($result['error'], 0, 250)))
                ->set($db->quoteName('last_check') . ' = ' . $db->quote($now));
        }

        $db->setQuery($query)->execute();
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function live(string $protocol, int $limit, int $maxLatency, string $country, int $maxAge): array
    {
        $db = $this->db();
        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('protocol'),
                $db->quoteName('host'),
                $db->quoteName('port'),
                $db->quoteName('country'),
                $db->quoteName('latency_ms'),
                $db->quoteName('last_ok'),
            ])
            ->from($db->quoteName('#__ytproxies_proxies'))
            ->where($db->quoteName('status') . ' = ' . $db->quote('alive'))
            ->where($db->quoteName('youtube_ok') . ' = 1')
            ->order($db->quoteName('latency_ms') . ' ASC');

        if ($protocol !== '' && \in_array($protocol, ['http', 'https', 'socks4', 'socks5'], true)) {
            $query->where($db->quoteName('protocol') . ' = ' . $db->quote($protocol));
        }

        if ($maxLatency > 0) {
            $query->where($db->quoteName('latency_ms') . ' <= ' . $maxLatency);
        }

        if ($country !== '' && preg_match('/^[A-Z]{2}$/', $country)) {
            $query->where($db->quoteName('country') . ' = ' . $db->quote($country));
        }

        if ($maxAge > 0) {
            $query->where($db->quoteName('last_ok') . ' >= DATE_SUB(NOW(), INTERVAL ' . $maxAge . ' MINUTE)');
        }

        $db->setQuery($query, 0, max(1, min(500, $limit)));
        $rows = $db->loadObjectList() ?: [];
        $items = [];

        foreach ($rows as $row) {
            $items[] = [
                'protocol' => (string) $row->protocol,
                'host' => (string) $row->host,
                'port' => (int) $row->port,
                'country' => (string) $row->country,
                'latency_ms' => $row->latency_ms === null ? null : (int) $row->latency_ms,
                'last_ok' => $row->last_ok ? Factory::getDate($row->last_ok)->toISO8601(true) : null,
                'url' => YtproxiesHelper::endpointUrl((string) $row->protocol, (string) $row->host, (int) $row->port),
            ];
        }

        return $items;
    }

    /**
     * @return array<string,int>
     */
    public function counts(): array
    {
        $db = $this->db();
        $sql = 'SELECT ' . $db->quoteName('status') . ', COUNT(*) AS n FROM '
            . $db->quoteName('#__ytproxies_proxies') . ' GROUP BY ' . $db->quoteName('status');
        $rows = $db->setQuery($sql)->loadAssocList('status') ?: [];
        $alive = (int) ($rows['alive']['n'] ?? 0);
        $dead = (int) ($rows['dead']['n'] ?? 0);
        $new = (int) ($rows['new']['n'] ?? 0);

        return [
            'alive' => $alive,
            'dead' => $dead,
            'new' => $new,
            'total' => $alive + $dead + $new,
        ];
    }
}
