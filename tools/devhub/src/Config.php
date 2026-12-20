<?php

namespace DevHub;

/** config.json (user settings) + storage/state.json (ports, links, jobs index). */
final class Config
{
    public const DEFAULTS = [
        'roots' => [],
        'php' => 'php',
        'composer' => 'composer',
        'flutter' => 'flutter',
        'android_sdk' => '',
        'web_ports' => [8001, 8002, 8003],
        'max_running' => 2,
        'base_port' => 9001,
        'avd' => '',
        'database' => 'sqlite',
        'mysql' => ['host' => '127.0.0.1', 'port' => 3306, 'username' => 'root', 'password' => ''],
        'api_path' => '/api/v1',
        'dart_define' => 'API_BASE_URL',
        'app_overrides' => [],
        'scan_depth' => 5,
    ];

    public static function dir(): string
    {
        return dirname(__DIR__);
    }

    public static function storage(string $sub = ''): string
    {
        $base = self::dir().DIRECTORY_SEPARATOR.'storage';
        if (! is_dir($base)) {
            @mkdir($base, 0777, true);
        }
        $p = $base.($sub !== '' ? DIRECTORY_SEPARATOR.$sub : '');
        if ($sub !== '' && ! str_contains(basename($sub), '.') && ! is_dir($p)) {
            @mkdir($p, 0777, true);
        }

        return $p;
    }

    public static function exists(): bool
    {
        return is_file(self::dir().DIRECTORY_SEPARATOR.'config.json');
    }

    /** @return array<string, mixed> */
    public static function load(): array
    {
        $file = self::dir().DIRECTORY_SEPARATOR.'config.json';
        $data = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];

        $merged = array_replace_recursive(self::DEFAULTS, $data);
        if (isset($data['web_ports']) && is_array($data['web_ports']) && $data['web_ports']) {
            $merged['web_ports'] = array_values(array_map('intval', $data['web_ports']));
        }
        $merged['max_running'] = max(1, min(count($merged['web_ports']), (int) $merged['max_running']));

        return $merged;
    }

    /** @param array<string, mixed> $data */
    public static function save(array $data): array
    {
        $data['app_overrides'] ??= self::load()['app_overrides'] ?? []; // not on the settings form: keep it
        $clean = array_intersect_key(array_replace_recursive(self::DEFAULTS, $data), self::DEFAULTS);
        unset($clean['web_ports']);
        $clean['roots'] = array_values(array_filter(array_map('trim', (array) $clean['roots'])));
        $clean['base_port'] = max(1024, min(65000, (int) $clean['base_port']));
        $ports = is_array($data['web_ports'] ?? null) ? $data['web_ports'] : preg_split('/[\s,،]+/u', (string) ($data['web_ports'] ?? ''));
        $ports = array_values(array_unique(array_filter(array_map('intval', $ports), fn ($p) => $p >= 1024 && $p <= 65000)));
        $clean['web_ports'] = array_slice($ports ?: self::DEFAULTS['web_ports'], 0, 10);
        $clean['max_running'] = max(1, min(count($clean['web_ports']), (int) $clean['max_running']));
        $clean['avd'] = preg_match('/^[\w.\-]*$/', (string) $clean['avd']) ? (string) $clean['avd'] : '';
        $clean['scan_depth'] = max(1, min(8, (int) $clean['scan_depth']));
        $clean['database'] = in_array($clean['database'], ['sqlite', 'mysql'], true) ? $clean['database'] : 'sqlite';
        file_put_contents(self::dir().DIRECTORY_SEPARATOR.'config.json', json_encode($clean, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $clean;
    }

    /** @return array<string, mixed> */
    public static function state(): array
    {
        $f = self::storage('state.json');

        return is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
    }

    /** @param array<string, mixed> $state */
    public static function saveState(array $state): void
    {
        file_put_contents(self::storage('state.json'), json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }

    /**
     * Stable "app port" per Laravel project: the port baked into its mobile app (http://localhost:PORT on the
     * emulator). The server itself runs on whichever web-pool port is free; adb reverse maps one to the other.
     */
    public static function portFor(string $id, array $config): int
    {
        $state = self::state();
        $ports = $state['ports'] ?? [];
        $pool = array_map('intval', (array) $config['web_ports']);
        if (isset($ports[$id]) && ! in_array((int) $ports[$id], $pool, true)) {
            return (int) $ports[$id];
        }
        unset($ports[$id]);
        $used = array_merge(array_map('intval', array_values($ports)), $pool);
        $p = (int) $config['base_port'];
        while (in_array($p, $used, true)) {
            $p++;
        }
        $state['ports'][$id] = $p;
        self::saveState($state);

        return $p;
    }

    public static function setPort(string $id, int $port): void
    {
        $state = self::state();
        $state['ports'][$id] = $port;
        self::saveState($state);
    }

    /** Which backend a mobile app talks to (auto-paired by folder, overridable in the UI). */
    public static function linkFor(string $mobileId): ?string
    {
        return self::state()['links'][$mobileId] ?? null;
    }

    public static function setLink(string $mobileId, ?string $backendId): void
    {
        $state = self::state();
        if ($backendId === null || $backendId === '') {
            unset($state['links'][$mobileId]);
        } else {
            $state['links'][$mobileId] = $backendId;
        }
        self::saveState($state);
    }

    // ------------------------------------------------------------------ running servers (web-pool slots)

    /** @return array<string, array{port: int, at: int}> id => live port + start time */
    public static function running(): array
    {
        return (array) (self::state()['running'] ?? []);
    }

    public static function setRunning(string $id, int $port): void
    {
        $state = self::state();
        $state['running'][$id] = ['port' => $port, 'at' => time()];
        self::saveState($state);
    }

    public static function markListening(string $id): void
    {
        $state = self::state();
        if (isset($state['running'][$id]) && empty($state['running'][$id]['ok'])) {
            $state['running'][$id]['ok'] = true;
            self::saveState($state);
        }
    }

    /** A start whose port never opened (crash, missing extension, wrong PHP…): shown on the card until the next start. */
    public static function markFailed(string $id): void
    {
        $state = self::state();
        $state['failed'][$id] = time();
        self::saveState($state);
    }

    public static function failedAt(string $id): ?int
    {
        $t = self::state()['failed'][$id] ?? null;

        return $t && $t > time() - 1800 ? (int) $t : null;
    }

    public static function clearFailed(string $id): void
    {
        $state = self::state();
        if (isset($state['failed'][$id])) {
            unset($state['failed'][$id]);
            self::saveState($state);
        }
    }

    public static function clearRunning(string $id): void
    {
        $state = self::state();
        unset($state['running'][$id]);
        self::saveState($state);
    }
}
