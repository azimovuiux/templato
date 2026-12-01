<?php
/**
 * IP -> country for the built-in statistics.
 * Uses the free "IP to Country Lite" database by DB-IP (CC BY 4.0, https://db-ip.com), a MaxMind DB
 * (.mmdb) file kept in storage/geo/. A small reader below finds the country code; the IP itself is
 * never stored. The file is downloaded by the server itself and refreshed monthly.
 */
declare(strict_types=1);

const GEO_FILE = ROOT . '/storage/geo/dbip-country-lite.mmdb';

/** Two-letter country code for an IP, or '' */
function geo_country(string $ip): string
{
    static $reader = false;
    if ($reader === false) {
        try { $reader = is_file(GEO_FILE) ? new MmdbReader(GEO_FILE) : null; } catch (Throwable $e) { $reader = null; error_log('Templato geo: ' . $e->getMessage()); }
    }
    if (!$reader || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return '';
    try {
        $rec = $reader->get($ip);
        $code = strtoupper((string)($rec['country']['iso_code'] ?? ''));
        return preg_match('/^[A-Z]{2}$/', $code) ? $code : '';
    } catch (Throwable $e) {
        return '';
    }
}

function country_name(string $code): string
{
    static $names = null;
    $names ??= require __DIR__ . '/countries.php';
    return $names[$code] ?? $code;
}

/** [exists, date of the file or null] */
function geo_status(): array
{
    return [is_file(GEO_FILE), is_file(GEO_FILE) ? date('Y-m-d', (int)filemtime(GEO_FILE)) : null];
}

/** Downloads this (or last) month's database. Returns an error message or null. */
function geo_download(): ?string
{
    $dir = dirname(GEO_FILE);
    if (!is_dir($dir) && !@mkdir($dir, 0700, true)) return 'storage/geo papkasini yaratib bo\'lmadi.';
    $last = null;
    foreach ([date('Y-m'), date('Y-m', strtotime('first day of last month'))] as $month) {
        $url = 'https://download.db-ip.com/free/dbip-country-lite-' . $month . '.mmdb.gz';
        [$body, $err] = geo_fetch($url);
        if ($body === null) { $last = $err; continue; }
        $data = @gzdecode($body);
        if ($data === false || !str_contains(substr($data, -131072), "\xAB\xCD\xEFMaxMind.com")) { $last = 'Yuklangan fayl buzilgan.'; continue; }
        $tmp = GEO_FILE . '.tmp';
        if (file_put_contents($tmp, $data) === false) return 'Faylni saqlab bo\'lmadi.';
        try { (new MmdbReader($tmp))->get('8.8.8.8'); } catch (Throwable $e) { @unlink($tmp); return 'Baza o\'qilmadi: ' . $e->getMessage(); }
        rename($tmp, GEO_FILE);
        return null;
    }
    return 'Davlatlar bazasini yuklab bo\'lmadi' . ($last ? ': ' . $last : '.');
}

/** Refresh in the background of an admin page view when the file is missing or older than 35 days (tries at most once a day) */
function geo_auto_update(): void
{
    [$ok, $date] = geo_status();
    if ($ok && strtotime($date) > strtotime('-35 days')) return;
    if (cache_get('geo_try')) return;
    cache_set('geo_try', 1, 86400);
    $err = geo_download();
    if ($err) error_log('Templato geo: ' . $err);
}

function geo_fetch(string $url): array
{
    if (function_exists('curl_init')) {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 40, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_USERAGENT => 'Templato-stats']);
        $body = curl_exec($c);
        $code = (int)curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        $err = curl_error($c);
        curl_close($c);
        return ($body !== false && $code === 200) ? [$body, null] : [null, $err ?: 'HTTP ' . $code];
    }
    $body = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 40, 'user_agent' => 'Templato-stats']]));
    return $body !== false ? [$body, null] : [null, 'ulanib bo\'lmadi'];
}

/** Minimal MaxMind DB reader (format spec: https://maxmind.github.io/MaxMind-DB/) */
final class MmdbReader
{
    private $fh;
    private int $nodeCount;
    private int $recordSize;
    private int $treeSize;
    private int $dataStart;
    private int $ipv4Start = 0;
    private int $ipVersion;

    public function __construct(string $file)
    {
        $this->fh = fopen($file, 'rb');
        if (!$this->fh) throw new RuntimeException('cannot open');
        $size = filesize($file);
        $tailLen = min($size, 131072);
        fseek($this->fh, $size - $tailLen);
        $tail = fread($this->fh, $tailLen);
        $pos = strrpos($tail, "\xAB\xCD\xEFMaxMind.com");
        if ($pos === false) throw new RuntimeException('no metadata');
        $metaStart = $size - $tailLen + $pos + 14;
        [$meta] = $this->decode($metaStart, $metaStart);
        $this->nodeCount = (int)$meta['node_count'];
        $this->recordSize = (int)$meta['record_size'];
        $this->ipVersion = (int)$meta['ip_version'];
        if (!in_array($this->recordSize, [24, 28, 32], true)) throw new RuntimeException('record size');
        $this->treeSize = $this->recordSize * 2 / 8 * $this->nodeCount;
        $this->dataStart = $this->treeSize + 16;
        if ($this->ipVersion === 6) {
            $node = 0;
            for ($i = 0; $i < 96 && $node < $this->nodeCount; $i++) $node = $this->record($node, 0);
            $this->ipv4Start = $node;
        }
    }

    public function get(string $ip): ?array
    {
        $bin = inet_pton($ip);
        if ($bin === false) return null;
        $bits = strlen($bin) * 8;
        if ($bits === 128 && $this->ipVersion === 4) return null;
        $node = $bits === 32 ? $this->ipv4Start : 0;
        for ($i = 0; $i < $bits && $node < $this->nodeCount; $i++) {
            $bit = (ord($bin[$i >> 3]) >> (7 - ($i & 7))) & 1;
            $node = $this->record($node, $bit);
        }
        if ($node <= $this->nodeCount) return null; // equal = not found
        $offset = $this->treeSize + ($node - $this->nodeCount);
        [$value] = $this->decode($offset, $this->dataStart);
        return is_array($value) ? $value : null;
    }

    private function read(int $offset, int $len): string
    {
        if ($len === 0) return '';
        fseek($this->fh, $offset);
        $s = fread($this->fh, $len);
        if ($s === false || strlen($s) !== $len) throw new RuntimeException('read');
        return $s;
    }

    private function record(int $node, int $side): int
    {
        switch ($this->recordSize) {
            case 24:
                $b = $this->read($node * 6 + $side * 3, 3);
                return unpack('N', "\0" . $b)[1];
            case 28:
                $b = $this->read($node * 7, 7);
                return $side === 0
                    ? ((ord($b[3]) & 0xF0) << 20) | unpack('N', "\0" . substr($b, 0, 3))[1]
                    : ((ord($b[3]) & 0x0F) << 24) | unpack('N', "\0" . substr($b, 4, 3))[1];
            default:
                return unpack('N', $this->read($node * 8 + $side * 4, 4))[1];
        }
    }

    private function uint(string $b): int
    {
        $n = 0;
        for ($i = 0, $l = strlen($b); $i < $l; $i++) $n = ($n << 8) | ord($b[$i]);
        return $n;
    }

    /** Decodes the value at $offset; pointers are relative to $base. Returns [value, next offset]. */
    private function decode(int $offset, int $base): array
    {
        $ctrl = ord($this->read($offset++, 1));
        $type = $ctrl >> 5;
        if ($type === 1) { // pointer
            $ss = ($ctrl >> 3) & 3;
            $v = $ctrl & 7;
            $b = $this->read($offset, $ss + 1);
            $offset += $ss + 1;
            $p = match ($ss) {
                0 => ($v << 8) | ord($b[0]),
                1 => (($v << 16) | $this->uint($b)) + 2048,
                2 => (($v << 24) | $this->uint($b)) + 526336,
                default => $this->uint($b),
            };
            [$value] = $this->decode($base + $p, $base);
            return [$value, $offset];
        }
        if ($type === 0) $type = 7 + ord($this->read($offset++, 1));
        $size = $ctrl & 0x1f;
        if ($size >= 29) {
            $extra = $size - 28;
            $n = $this->uint($this->read($offset, $extra));
            $offset += $extra;
            $size = match ($extra) { 1 => 29 + $n, 2 => 285 + $n, default => 65821 + $n };
        }
        switch ($type) {
            case 2: return [$this->read($offset, $size), $offset + $size];
            case 3: return [unpack('E', $this->read($offset, 8))[1], $offset + 8];
            case 4: return [$this->read($offset, $size), $offset + $size];
            case 5: case 6: case 9: case 10:
                return [$size ? $this->uint($this->read($offset, $size)) : 0, $offset + $size];
            case 8:
                $n = $size ? $this->uint($this->read($offset, $size)) : 0;
                if ($size === 4 && $n >= 0x80000000) $n -= 0x100000000;
                return [$n, $offset + $size];
            case 7:
                $map = [];
                for ($i = 0; $i < $size; $i++) {
                    [$k, $offset] = $this->decode($offset, $base);
                    [$v, $offset] = $this->decode($offset, $base);
                    $map[(string)$k] = $v;
                }
                return [$map, $offset];
            case 11:
                $arr = [];
                for ($i = 0; $i < $size; $i++) { [$v, $offset] = $this->decode($offset, $base); $arr[] = $v; }
                return [$arr, $offset];
            case 14: return [(bool)$size, $offset];
            case 15: return [unpack('G', $this->read($offset, 4))[1], $offset + 4];
            default: return [null, $offset + $size];
        }
    }
}
