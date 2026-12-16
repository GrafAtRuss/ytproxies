<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\Service;

\defined('_JEXEC') or die;

use GrafAtRuss\Component\Ytproxies\Administrator\Helper\YtproxiesHelper;
use Joomla\CMS\Http\HttpFactory;
use Joomla\Registry\Registry;

final class Collector
{
    public function __construct(private Repository $repository = new Repository())
    {
    }

    /**
     * @return array{parsed:int,affected:int,sources:int}
     */
    public function harvest(): array
    {
        $db = $this->repository->db();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__ytproxies_sources'))
            ->where($db->quoteName('enabled') . ' = 1')
            ->order($db->quoteName('ordering') . ' ASC');
        $sources = $db->setQuery($query)->loadObjectList() ?: [];

        $parsed = 0;
        $candidates = [];

        foreach ($sources as $source) {
            $stat = $this->fetchSource($source);
            $parsed += $stat['parsed'];

            foreach ($stat['items'] as $item) {
                $item['source_id'] = (int) $source->id;
                $candidates[] = $item;
            }
        }

        $candidates = $this->repository->unknown($candidates);
        shuffle($candidates);
        $batch = max(1, (int) YtproxiesHelper::params()->get('batch_size', 30));

        if (\count($candidates) > $batch) {
            $candidates = \array_slice($candidates, 0, $batch);
        }

        $screened = (new Checker($this->repository))->onlyAlive($candidates);
        $affected = 0;
        $added = [];

        foreach ($screened['items'] as $item) {
            $added[(int) $item['source_id']][] = $item;
        }

        foreach ($added as $sourceId => $rows) {
            $saved = $this->repository->upsert($rows, $sourceId);
            $affected += $saved['affected'];
            $this->setAdded($sourceId, \count($rows));
        }

        $this->repository->cap();

        return [
            'parsed' => $parsed,
            'affected' => $affected,
            'sources' => \count($sources),
            'checked' => \count($candidates),
            'alive' => \count($screened['items']),
            'error' => $screened['error'],
        ];
    }

    /**
     * @return array{parsed:int,affected:int,message:string,items:list<array{protocol:string,host:string,port:int,country:string}>}
     */
    public function fetchSource(object $source): array
    {
        $db = $this->repository->db();
        $message = 'OK';
        $parsed = 0;
        $items = [];

        try {
            $body = $this->download((string) $source->url);
            $items = $this->parse($body, (string) $source->protocol, (string) $source->format);
            $limit = max(1, (int) YtproxiesHelper::params()->get('max_per_source', 2000));

            if (\count($items) > $limit) {
                $items = \array_slice($items, 0, $limit);
            }

            $parsed = \count($items);
            $message = 'OK, lines ' . $parsed;
        } catch (\Throwable $e) {
            $message = substr(str_replace(["\n", "\r"], ' ', $e->getMessage()), 0, 240);
            $items = [];
        }

        $query = $db->getQuery(true)
            ->update($db->quoteName('#__ytproxies_sources'))
            ->set($db->quoteName('last_fetch') . ' = ' . $db->quote(YtproxiesHelper::now()))
            ->set($db->quoteName('last_status') . ' = ' . $db->quote($message))
            ->set($db->quoteName('last_added') . ' = 0')
            ->set($db->quoteName('last_lines') . ' = ' . (int) $parsed)
            ->where($db->quoteName('id') . ' = ' . (int) $source->id);
        $db->setQuery($query)->execute();

        return ['parsed' => $parsed, 'affected' => 0, 'message' => $message, 'items' => $items];
    }

    private function setAdded(int $sourceId, int $added): void
    {
        $db = $this->repository->db();
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__ytproxies_sources'))
            ->set($db->quoteName('last_added') . ' = ' . $added)
            ->where($db->quoteName('id') . ' = ' . $sourceId);
        $db->setQuery($query)->execute();
    }

    private function download(string $url): string
    {
        if (!preg_match('#^https://#i', $url)) {
            throw new \RuntimeException('Source URL must be https');
        }

        $options = new Registry([
            'userAgent' => (string) YtproxiesHelper::params()->get('user_agent', 'com_ytproxies'),
            'timeout' => 25,
        ]);
        $http = HttpFactory::getHttp($options);
        $response = $http->get($url, ['Accept' => 'text/plain, application/json;q=0.9, */*;q=0.8']);
        $code = (int) $response->code;

        if ($code < 200 || $code >= 300) {
            throw new \RuntimeException('HTTP ' . $code);
        }

        $body = (string) $response->body;

        if ($body === '') {
            throw new \RuntimeException('Empty body');
        }

        if (\strlen($body) > 8_000_000) {
            $body = substr($body, 0, 8_000_000);
        }

        return $body;
    }

    /**
     * @return list<array{protocol:string,host:string,port:int,country:string}>
     */
    public function parse(string $body, string $defaultProtocol, string $format): array
    {
        $trim = ltrim($body);

        if ($format === 'json' || ($format === 'auto' && ($trim !== '' && ($trim[0] === '{' || $trim[0] === '[')))) {
            return $this->parseJson($body, $defaultProtocol);
        }

        return $this->parseLines($body, $defaultProtocol);
    }

    /**
     * @return list<array{protocol:string,host:string,port:int,country:string}>
     */
    private function parseLines(string $body, string $defaultProtocol): array
    {
        $items = [];

        foreach (preg_split('/\R/', $body) ?: [] as $line) {
            $line = trim($line);

            if ($line === '' || $line[0] === '#' || str_starts_with($line, '//')) {
                continue;
            }

            if (!preg_match('#^(?:(?<proto>https?|socks[45])://)?(?:[^@/\s]+@)?(?<host>\d{1,3}(?:\.\d{1,3}){3}):(?<port>\d{2,5})\b#i', $line, $m)) {
                continue;
            }

            $protocol = strtolower($m['proto'] !== '' ? $m['proto'] : $defaultProtocol);
            $item = $this->make($protocol, $m['host'], (int) $m['port'], '');

            if ($item !== null) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * @return list<array{protocol:string,host:string,port:int,country:string}>
     */
    private function parseJson(string $body, string $defaultProtocol): array
    {
        try {
            $data = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        if (!\is_array($data)) {
            return [];
        }

        if (isset($data['data']) && \is_array($data['data'])) {
            $data = $data['data'];
        } elseif (isset($data['proxies']) && \is_array($data['proxies'])) {
            $data = $data['proxies'];
        }

        $items = [];

        foreach ($data as $row) {
            if (!\is_array($row)) {
                continue;
            }

            $host = (string) ($row['ip'] ?? $row['host'] ?? '');
            $port = (int) ($row['port'] ?? 0);
            $country = strtoupper(substr((string) ($row['country'] ?? $row['country_code'] ?? ''), 0, 8));
            $protocols = $row['protocols'] ?? ($row['protocol'] ?? $defaultProtocol);

            if (\is_string($protocols)) {
                $protocols = preg_split('/[,\s|]+/', strtolower($protocols)) ?: [];
            }

            foreach ((array) $protocols as $protocol) {
                $item = $this->make((string) $protocol, $host, $port, $country);

                if ($item !== null) {
                    $items[] = $item;
                }
            }
        }

        return $items;
    }

    /**
     * @return array{protocol:string,host:string,port:int,country:string}|null
     */
    private function make(string $protocol, string $host, int $port, string $country): ?array
    {
        $protocol = strtolower(trim($protocol));

        if ($protocol === 'socks') {
            $protocol = 'socks5';
        }

        if (!\in_array($protocol, ['http', 'https', 'socks4', 'socks5'], true)) {
            return null;
        }

        if ($port < 1 || $port > 65535) {
            return null;
        }

        if (!filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }

        $country = strtoupper(preg_replace('/[^A-Z]/', '', $country) ?? '');

        return [
            'protocol' => $protocol,
            'host' => $host,
            'port' => $port,
            'country' => substr($country, 0, 8),
        ];
    }
}
