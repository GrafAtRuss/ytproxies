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
     * @return array{checked:int,alive:int,dead:int}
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

        $summary = ['checked' => 0, 'alive' => 0, 'dead' => 0];

        foreach (array_chunk($rows, $concurrency) as $chunk) {
            $results = $this->probeAll($chunk, $urls, $timeout, $connect, $maxLatency, $ua);

            foreach ($chunk as $row) {
                $id = (int) $row->id;
                $result = $results[$id] ?? ['ok' => false, 'latency' => 0, 'code' => 0, 'error' => 'no result'];
                $this->repository->applyCheck($row, $result);
                $summary['checked']++;
                $summary[$result['ok'] ? 'alive' : 'dead']++;
            }
        }

        return $summary;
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

        return \array_slice($urls, 0, 4);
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
        $latency = [];

        foreach ($urls as $index => $url) {
            if ($pending === []) {
                break;
            }

            $probes = $this->curlMulti(array_values($pending), $url, $timeout, $connect, $ua);
            $last = $index === \count($urls) - 1;

            foreach ($pending as $id => $row) {
                $probe = $probes[$id] ?? null;

                if ($probe === null || !$this->passed($probe, $url, $maxLatency)) {
                    $final[$id] = [
                        'ok' => false,
                        'latency' => 0,
                        'code' => (int) ($probe['code'] ?? 0),
                        'error' => $this->errorText($probe, $url, $maxLatency),
                    ];
                    unset($pending[$id]);
                    continue;
                }

                $latency[$id] = max($latency[$id] ?? 0, (int) $probe['time']);

                if ($last) {
                    $final[$id] = [
                        'ok' => true,
                        'latency' => $latency[$id],
                        'code' => (int) $probe['code'],
                        'error' => '',
                    ];
                }
            }
        }

        return $final;
    }

    /**
     * @param  array{errno:int,error:string,code:int,time:int,headers:string,body:string}|null  $probe
     */
    private function errorText(?array $probe, string $url, int $maxLatency): string
    {
        if ($probe === null) {
            return 'no response';
        }

        if ($probe['errno'] !== 0) {
            return $probe['error'] !== '' ? $probe['error'] : ('curl ' . $probe['errno']);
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
    private function curlMulti(array $rows, string $url, int $timeout, int $connect, string $ua): array
    {
        $mh = curl_multi_init();
        $handles = [];

        foreach ($rows as $row) {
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
                CURLOPT_HTTPHEADER => ['Accept: */*'],
                CURLOPT_HTTPPROXYTUNNEL => true,
            ];

            if (\defined('CURLOPT_PROTOCOLS_STR')) {
                $opts[CURLOPT_PROTOCOLS_STR] = 'http,https';
            } elseif (\defined('CURLOPT_PROTOCOLS')) {
                $opts[CURLOPT_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
            }

            if (\defined('CURLOPT_MAXFILESIZE')) {
                $opts[CURLOPT_MAXFILESIZE] = 262144;
            }

            foreach ($this->proxyOptions($row) as $key => $value) {
                $opts[$key] = $value;
            }

            curl_setopt_array($ch, $opts);
            curl_multi_add_handle($mh, $ch);
            $handles[(int) $row->id] = $ch;
        }

        $running = 0;

        do {
            $status = curl_multi_exec($mh, $running);

            if ($running) {
                curl_multi_select($mh, 1.0);
            }
        } while ($running && $status === CURLM_OK);

        $out = [];

        foreach ($handles as $id => $ch) {
            $errno = curl_errno($ch);
            $error = (string) curl_error($ch);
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
     * @return array<int, mixed>
     */
    private function proxyOptions(object $row): array
    {
        $protocol = (string) $row->protocol;
        $endpoint = $row->host . ':' . (int) $row->port;
        $httpsMode = (string) YtproxiesHelper::params()->get('https_mode', 'connect');

        $type = match ($protocol) {
            'socks5' => \defined('CURLPROXY_SOCKS5_HOSTNAME') ? CURLPROXY_SOCKS5_HOSTNAME : CURLPROXY_SOCKS5,
            'socks4' => \defined('CURLPROXY_SOCKS4A') ? CURLPROXY_SOCKS4A : CURLPROXY_SOCKS4,
            'https' => ($httpsMode === 'tls' && \defined('CURLPROXY_HTTPS')) ? CURLPROXY_HTTPS : CURLPROXY_HTTP,
            default => CURLPROXY_HTTP,
        };

        return [
            CURLOPT_PROXY => $endpoint,
            CURLOPT_PROXYTYPE => $type,
        ];
    }
}
