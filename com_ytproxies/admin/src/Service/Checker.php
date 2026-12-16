<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\Service;

\defined('_JEXEC') or die;

use GrafAtRuss\Component\Ytproxies\Administrator\Helper\YtproxiesHelper;

final class Checker
{
    public function __construct(private Repository $repository = new Repository())
    {
    }

    /**
     * @param  list<object>  $rows
     * @return array{checked:int,alive:int,dead:int,error:string}
     */
    public function checkRows(array $rows): array
    {
        if (!\function_exists('curl_multi_init')) {
            throw new \RuntimeException('PHP extension curl is required');
        }

        $params = YtproxiesHelper::params();
        $urls = $this->targets((string) $params->get('check_urls', ''));
        $timeout = max(3, (int) $params->get('check_timeout', 8));
        $connect = max(2, min($timeout, (int) $params->get('connect_timeout', 5)));
        $maxLatency = max(300, (int) $params->get('max_latency', 8000));
        $concurrency = max(1, min(25, (int) $params->get('concurrency', 8)));
        $ua = trim((string) $params->get('user_agent', ''));

        if ($ua === '') {
            $ua = 'Mozilla/5.0';
        }

        $summary = ['checked' => 0, 'alive' => 0, 'dead' => 0, 'error' => ''];

        foreach (array_chunk($rows, $concurrency) as $chunk) {
            $results = $this->probeAll($chunk, $urls, $timeout, $connect, $maxLatency, $ua);
            $deadIds = [];

            foreach ($chunk as $row) {
                $id = (int) $row->id;
                $result = $results[$id] ?? ['ok' => false, 'latency' => 0, 'code' => 0, 'error' => 'no result'];
                $summary['checked']++;

                if ($result['ok']) {
                    $this->repository->applyCheck($row, $result);
                    $summary['alive']++;
                    continue;
                }

                $deadIds[] = $id;
                $summary['dead']++;

                if ($summary['error'] === '') {
                    $summary['error'] = $result['error'];
                }
            }

            $this->repository->deleteIds($deadIds);
        }

        return $summary;
    }

    /**
     * Проверяет ещё не сохранённые адреса и возвращает только живые.
     *
     * @param  list<array{protocol:string,host:string,port:int,country:string,source_id?:int}>  $items
     * @return array{items:list<array{protocol:string,host:string,port:int,country:string,source_id?:int}>,error:string}
     */
    public function onlyAlive(array $items): array
    {
        $items = array_values($items);

        if ($items === []) {
            return ['items' => [], 'error' => ''];
        }

        $rows = [];

        foreach ($items as $i => $item) {
            $rows[] = (object) [
                'id' => $i,
                'protocol' => (string) $item['protocol'],
                'host' => (string) $item['host'],
                'port' => (int) $item['port'],
                'fail_streak' => 0,
            ];
        }

        $params = YtproxiesHelper::params();
        $urls = $this->targets((string) $params->get('check_urls', ''));
        $timeout = max(3, (int) $params->get('check_timeout', 8));
        $connect = max(2, min($timeout, (int) $params->get('connect_timeout', 5)));
        $maxLatency = max(300, (int) $params->get('max_latency', 8000));
        $concurrency = max(1, min(25, (int) $params->get('concurrency', 8)));
        $ua = trim((string) $params->get('user_agent', ''));

        if ($ua === '') {
            $ua = 'Mozilla/5.0';
        }

        $alive = [];
        $error = '';

        foreach (array_chunk($rows, $concurrency) as $chunk) {
            $results = $this->probeAll($chunk, $urls, $timeout, $connect, $maxLatency, $ua);

            foreach ($chunk as $row) {
                $id = (int) $row->id;
                $result = $results[$id] ?? ['ok' => false, 'error' => 'no result'];

                if (!empty($result['ok']) && isset($items[$id])) {
                    $alive[] = $items[$id];
                    continue;
                }

                if ($error === '') {
                    $error = (string) ($result['error'] ?? '');
                }
            }
        }

        return ['items' => $alive, 'error' => $error];
    }

    /**
     * @return list<string>
     */
    private function targets(string $raw): array
    {
        $urls = [];

        foreach (preg_split('/\R/', $raw) ?: [] as $line) {
            $line = trim($line);

            if ($line === '' || !preg_match('#^https://#i', $line)) {
                continue;
            }

            $host = (string) parse_url($line, PHP_URL_HOST);

            if ($host === '' || !$this->publicHost($host)) {
                continue;
            }

            $urls[] = $line;
        }

        if ($urls === []) {
            $urls[] = 'https://www.youtube.com/generate_204';
        }

        foreach ([
            'https://www.youtube.com/generate_204',
            'https://i.ytimg.com/generate_204',
        ] as $fallback) {
            if (!\in_array($fallback, $urls, true)) {
                $urls[] = $fallback;
            }
        }

        return \array_slice($urls, 0, 3);
    }

    private function publicHost(string $host): bool
    {
        $host = strtolower($host);

        if ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return (bool) filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        }

        return (bool) preg_match('/^(?:[a-z0-9-]+\.)+[a-z]{2,}$/', $host);
    }

    /**
     * @param  list<object>  $rows
     * @param  list<string>  $urls
     * @return array<int, array{ok:bool,latency:int,code:int,error:string}>
     */
    private function probeAll(array $rows, array $urls, int $timeout, int $connect, int $maxLatency, string $ua): array
    {
        $pending = [];

        foreach ($rows as $row) {
            $pending[(int) $row->id] = $row;
        }

        $final = [];
        $errors = [];

        foreach ($urls as $url) {
            if ($pending === []) {
                break;
            }

            $this->applyUrl($pending, $final, $errors, $url, false, $timeout, $connect, $maxLatency, $ua);

            $retry = [];

            foreach ($pending as $id => $row) {
                if ($this->shouldRetrySocks($row, $errors[$id] ?? '')) {
                    $retry[$id] = $row;
                }
            }

            if ($retry !== []) {
                $this->applyUrl($retry, $final, $errors, $url, true, $timeout, $connect, $maxLatency, $ua);

                foreach (array_keys($retry) as $id) {
                    if (isset($final[$id])) {
                        unset($pending[$id]);
                    }
                }
            }

            foreach ($pending as $id => $row) {
                if (!$this->worthAnotherUrl($errors[$id] ?? '')) {
                    $final[$id] = [
                        'ok' => false,
                        'latency' => 0,
                        'code' => 0,
                        'error' => $errors[$id] ?? 'no response',
                    ];
                    unset($pending[$id]);
                }
            }
        }

        foreach ($pending as $id => $row) {
            $final[$id] = [
                'ok' => false,
                'latency' => 0,
                'code' => 0,
                'error' => $errors[$id] ?? 'no response',
            ];
        }

        return $final;
    }

    /**
     * @param  array<int, object>  $pending
     * @param  array<int, array{ok:bool,latency:int,code:int,error:string}>  $final
     * @param  array<int, string>  $errors
     */
    private function applyUrl(array &$pending, array &$final, array &$errors, string $url, bool $alternate, int $timeout, int $connect, int $maxLatency, string $ua): void
    {
        if ($pending === []) {
            return;
        }

        $probes = $this->curlMulti(array_values($pending), $url, $timeout, $connect, $ua, $alternate);

        foreach (array_keys($pending) as $id) {
            $probe = $probes[$id] ?? null;

            if ($probe !== null && $this->passed($probe, $url, $maxLatency)) {
                $final[$id] = [
                    'ok' => true,
                    'latency' => (int) $probe['time'],
                    'code' => (int) $probe['code'],
                    'error' => '',
                ];
                unset($pending[$id]);
                continue;
            }

            if ($probe !== null || !isset($errors[$id])) {
                $errors[$id] = $this->errorText($probe, $url, $maxLatency);
            }
        }
    }

    private function shouldRetrySocks(object $row, string $error): bool
    {
        if (!\in_array((string) $row->protocol, ['socks4', 'socks5'], true)) {
            return false;
        }

        return (bool) preg_match('/SOCKS|resolve host|Unsupported protocol|Empty reply/i', $error);
    }

    private function worthAnotherUrl(string $error): bool
    {
        return (bool) preg_match('/^HTTP [1-9]/', $error) || str_starts_with($error, 'slow ');
    }

    /**
     * @param  array{errno:int,error:string,code:int,time:int,headers:string,body:string}|null  $probe
     */
    private function errorText(?array $probe, string $url, int $maxLatency): string
    {
        if ($probe === null) {
            return 'no response';
        }

        if ($probe['errno'] !== 0 || $probe['code'] === 0) {
            if ($probe['error'] !== '') {
                return $probe['error'];
            }

            return $probe['errno'] !== 0 ? ('curl ' . $probe['errno']) : 'empty reply';
        }

        if ($probe['time'] > $maxLatency) {
            return 'slow ' . $probe['time'] . 'ms';
        }

        $host = (string) parse_url($url, PHP_URL_HOST);

        return 'HTTP ' . $probe['code'] . ' ' . $host;
    }

    /**
     * @param  array{errno:int,error:string,code:int,time:int,headers:string,body:string}  $probe
     */
    private function passed(array $probe, string $url, int $maxLatency): bool
    {
        if ($probe['errno'] !== 0 || $probe['time'] > $maxLatency) {
            return false;
        }

        $code = $probe['code'];

        if ($code === 204) {
            return true;
        }

        if (\in_array($code, [301, 302, 303, 307, 308], true)) {
            return (bool) preg_match('/youtube\.com|ytimg\.com|googlevideo\.com|google\.com/i', $probe['headers']);
        }

        if ($code === 200) {
            if (stripos($url, 'generate_204') !== false && \strlen($probe['body']) < 256) {
                return true;
            }

            return stripos($probe['body'], 'youtube') !== false;
        }

        return false;
    }

    /**
     * @param  list<object>  $rows
     * @return array<int, array{errno:int,error:string,code:int,time:int,headers:string,body:string}>
     */
    private function curlMulti(array $rows, string $url, int $timeout, int $connect, string $ua, bool $alternate = false): array
    {
        $mh = curl_multi_init();
        $handles = [];

        foreach ($rows as $row) {
            $proxy = $this->proxyOptions($row, $alternate);

            if ($proxy === null) {
                continue;
            }

            $ch = curl_init($url);

            if ($ch === false) {
                continue;
            }

            $opts = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER => true,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => $connect,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_USERAGENT => $ua,
                CURLOPT_HTTPHEADER => ['Accept: */*', 'Connection: close'],
                CURLOPT_NOSIGNAL => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            ];

            if (\defined('CURLOPT_PROTOCOLS_STR')) {
                $opts[CURLOPT_PROTOCOLS_STR] = 'http,https';
            } elseif (\defined('CURLOPT_PROTOCOLS')) {
                $opts[CURLOPT_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
            }

            if (\defined('CURLOPT_SUPPRESS_CONNECT_HEADERS')) {
                $opts[CURLOPT_SUPPRESS_CONNECT_HEADERS] = true;
            }

            $opts += $proxy;

            if (curl_setopt_array($ch, $opts) === false) {
                foreach ($opts as $key => $value) {
                    @curl_setopt($ch, $key, $value);
                }
            }

            curl_multi_add_handle($mh, $ch);
            $handles[(int) $row->id] = $ch;
        }

        if ($handles === []) {
            curl_multi_close($mh);

            return [];
        }

        $running = 0;

        do {
            $status = curl_multi_exec($mh, $running);

            if ($running) {
                if (curl_multi_select($mh, 1.0) === -1) {
                    usleep(100000);
                }
            }
        } while ($running && $status === CURLM_OK);

        $errnoById = [];
        $handleIds = [];

        foreach ($handles as $id => $ch) {
            $handleIds[spl_object_id($ch)] = $id;
        }

        while (($info = curl_multi_info_read($mh)) !== false) {
            $hid = spl_object_id($info['handle']);

            if (isset($handleIds[$hid])) {
                $errnoById[$handleIds[$hid]] = (int) $info['result'];
            }
        }

        $out = [];

        foreach ($handles as $id => $ch) {
            $errno = $errnoById[$id] ?? curl_errno($ch);
            $error = (string) curl_error($ch);

            if ($errno !== 0 && $error === '' && \function_exists('curl_strerror')) {
                $error = curl_strerror($errno);
            }
            $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $time = (int) round(((float) curl_getinfo($ch, CURLINFO_TOTAL_TIME)) * 1000);
            $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $raw = (string) curl_multi_getcontent($ch);
            $out[$id] = [
                'errno' => $errno,
                'error' => $error,
                'code' => $code,
                'time' => $time,
                'headers' => substr($raw, 0, $headerSize),
                'body' => substr($raw, $headerSize, 4096),
            ];
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }

        curl_multi_close($mh);

        return $out;
    }

    /**
     * @return array<int, mixed>|null
     */
    private function proxyOptions(object $row, bool $alternate = false): ?array
    {
        $protocol = (string) $row->protocol;
        $endpoint = $row->host . ':' . (int) $row->port;

        if ($protocol === 'socks5') {
            return [
                CURLOPT_PROXY => ($alternate ? 'socks5://' : 'socks5h://') . $endpoint,
                CURLOPT_HTTPPROXYTUNNEL => false,
            ];
        }

        if ($protocol === 'socks4') {
            return [
                CURLOPT_PROXY => ($alternate ? 'socks4://' : 'socks4a://') . $endpoint,
                CURLOPT_HTTPPROXYTUNNEL => false,
            ];
        }

        if ($alternate) {
            return null;
        }

        $httpsMode = (string) YtproxiesHelper::params()->get('https_mode', 'connect');
        $scheme = ($protocol === 'https' && $httpsMode === 'tls') ? 'https://' : 'http://';

        return [
            CURLOPT_PROXY => $scheme . $endpoint,
            CURLOPT_HTTPPROXYTUNNEL => true,
        ];
    }
}

