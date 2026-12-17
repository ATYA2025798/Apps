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
        'base_port' => 8001,
        'database' => 'sqlite',
        'mysql' => ['host' => '127.0.0.1', 'port' => 3306, 'username' => 'root', 'password' => ''],
        'api_path' => '/api/v1',
        'dart_define' => 'API_BASE_URL',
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

        return array_replace_recursive(self::DEFAULTS, $data);
    }

    /** @param array<string, mixed> $data */
    public static function save(array $data): array
    {
        $clean = array_intersect_key(array_replace_recursive(self::DEFAULTS, $data), self::DEFAULTS);
        $clean['roots'] = array_values(array_filter(array_map('trim', (array) $clean['roots'])));
        $clean['base_port'] = max(1024, min(65000, (int) $clean['base_port']));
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

    /** Stable port per Laravel project (remembered in state.json). */
    public static function portFor(string $id, array $config): int
    {
        $state = self::state();
        $ports = $state['ports'] ?? [];
        if (isset($ports[$id])) {
            return (int) $ports[$id];
        }
        $used = array_map('intval', array_values($ports));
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
}
