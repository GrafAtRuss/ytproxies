<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\Service;

\defined('_JEXEC') or die;

use GrafAtRuss\Component\Ytproxies\Administrator\Helper\YtproxiesHelper;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

final class CronRunner
{
    private const LOCK = 'com_ytproxies_cron';

    /**
     * @return array<string, mixed>
     */
    public function run(string $mode): array
    {
        $mode = \in_array($mode, ['run', 'collect', 'check'], true) ? $mode : 'run';
        $startedAt = microtime(true);
        $startedSql = YtproxiesHelper::now();

        if (!$this->lock()) {
            return [
                'ok' => false,
                'error' => 'busy',
                'mode' => $mode,
            ];
        }

        $result = [
            'ok' => true,
            'mode' => $mode,
            'parsed' => 0,
            'affected' => 0,
            'checked' => 0,
            'alive' => 0,
            'dead' => 0,
            'purged' => 0,
            'sources' => 0,
            'error' => '',
            'sample' => '',
        ];

        try {
            if (\function_exists('set_time_limit')) {
                @set_time_limit(180);
            }

            $repository = new Repository();

            if ($mode === 'run' || $mode === 'check') {
                $result['purged'] += $repository->purge(true);
            }

            if ($mode === 'run' || $mode === 'collect') {
                $collected = (new Collector($repository))->harvest();
                $result['parsed'] = $collected['parsed'];
                $result['affected'] = $collected['affected'];
                $result['sources'] = $collected['sources'];
                $result['checked'] += (int) ($collected['checked'] ?? 0);
                $result['alive'] += (int) ($collected['alive'] ?? 0);
                $result['dead'] += max(0, (int) ($collected['checked'] ?? 0) - (int) ($collected['alive'] ?? 0));

                if ($result['sample'] === '' && (int) ($collected['alive'] ?? 0) === 0) {
                    $result['sample'] = (string) ($collected['error'] ?? '');
                }
            }

            if ($mode === 'run' || $mode === 'check') {
                $batch = max(1, (int) YtproxiesHelper::params()->get('batch_size', 30));
                $rows = $repository->nextBatch($batch);
                $checked = (new Checker($repository))->checkRows($rows);
                $result['checked'] += $checked['checked'];
                $result['alive'] += $checked['alive'];
                $result['dead'] += $checked['dead'];
                $result['purged'] += $checked['dead'];

                if ($result['sample'] === '') {
                    $result['sample'] = (string) ($checked['error'] ?? '');
                }
            }
        } catch (\Throwable $e) {
            $result['ok'] = false;
            $result['error'] = substr($e->getMessage(), 0, 500);
        } finally {
            $this->unlock();
            $this->log($startedSql, $result);
        }

        $result['duration_ms'] = (int) round((microtime(true) - $startedAt) * 1000);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function log(string $startedSql, array $result): void
    {
        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $row = (object) [
                'started' => $startedSql,
                'finished' => YtproxiesHelper::now(),
                'mode' => (string) $result['mode'],
                'parsed' => (int) $result['parsed'],
                'affected' => (int) $result['affected'],
                'checked' => (int) $result['checked'],
                'alive' => (int) $result['alive'],
                'dead' => (int) $result['dead'],
                'purged' => (int) $result['purged'],
                'sources' => (int) $result['sources'],
                'ok' => !empty($result['ok']) ? 1 : 0,
                'message' => substr((string) $result['error'], 0, 500),
            ];
            $db->insertObject('#__ytproxies_runs', $row);

            $sql = 'DELETE FROM ' . $db->quoteName('#__ytproxies_runs')
                . ' WHERE ' . $db->quoteName('id') . ' NOT IN ('
                . 'SELECT ' . $db->quoteName('id') . ' FROM ('
                . 'SELECT ' . $db->quoteName('id') . ' FROM ' . $db->quoteName('#__ytproxies_runs')
                . ' ORDER BY ' . $db->quoteName('id') . ' DESC LIMIT 100'
                . ') AS ytp_runs)';
            $db->setQuery($sql)->execute();
        } catch (\Throwable) {
            // The run itself already finished; a log failure must not hide the result.
        }
    }

    private function lock(): bool
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);

        if (!$this->isMysql($db)) {
            return true;
        }

        try {
            $got = (int) $db->setQuery('SELECT GET_LOCK(' . $db->quote(self::LOCK) . ', 0)')->loadResult();

            return $got === 1;
        } catch (\Throwable) {
            return true;
        }
    }

    private function unlock(): void
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);

        if (!$this->isMysql($db)) {
            return;
        }

        try {
            $db->setQuery('SELECT RELEASE_LOCK(' . $db->quote(self::LOCK) . ')')->execute();
        } catch (\Throwable) {
        }
    }

    private function isMysql(DatabaseInterface $db): bool
    {
        return \in_array(strtolower($db->getName()), ['mysql', 'mysqli', 'pdomysql'], true);
    }
}
