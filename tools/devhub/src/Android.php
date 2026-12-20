<?php

namespace DevHub;

/** adb + emulator from the Android SDK (auto-detected; can be set in the settings). */
final class Android
{
    public static function sdk(array $config): ?string
    {
        $candidates = array_filter([
            $config['android_sdk'] ?? '',
            getenv('ANDROID_HOME') ?: '',
            getenv('ANDROID_SDK_ROOT') ?: '',
            (getenv('LOCALAPPDATA') ?: '') !== '' ? getenv('LOCALAPPDATA').'\\Android\\Sdk' : '',
            (getenv('HOME') ?: '') !== '' ? getenv('HOME').'/Android/Sdk' : '',
            (getenv('HOME') ?: '') !== '' ? getenv('HOME').'/Library/Android/sdk' : '',
        ]);
        foreach ($candidates as $c) {
            if (is_dir($c.DIRECTORY_SEPARATOR.'platform-tools')) {
                return rtrim($c, '/\\');
            }
        }

        return null;
    }

    public static function adb(array $config): string
    {
        $sdk = self::sdk($config);
        $exe = Platform::isWindows() ? 'adb.exe' : 'adb';
        if ($sdk && is_file($p = $sdk.DIRECTORY_SEPARATOR.'platform-tools'.DIRECTORY_SEPARATOR.$exe)) {
            return Platform::q($p);
        }

        return 'adb';
    }

    public static function emulator(array $config): string
    {
        $sdk = self::sdk($config);
        $exe = Platform::isWindows() ? 'emulator.exe' : 'emulator';
        if ($sdk && is_file($p = $sdk.DIRECTORY_SEPARATOR.'emulator'.DIRECTORY_SEPARATOR.$exe)) {
            return Platform::q($p);
        }

        return 'emulator';
    }

    /** @return list<array{serial: string, state: string}> */
    public static function devices(array $config): array
    {
        $r = Platform::run(self::adb($config).' devices', 8);
        $out = [];
        foreach (preg_split('/\R/', $r['out']) as $line) {
            if (preg_match('/^(\S+)\s+(device|offline|unauthorized)\b/', trim($line), $m)) {
                $out[] = ['serial' => $m[1], 'state' => $m[2]];
            }
        }

        return $out;
    }

    /** @return list<string> (cached 2 minutes: the emulator binary is slow to start) */
    public static function avds(array $config, bool $refresh = false): array
    {
        $cache = Config::storage('avds.json');
        $c = json_decode((string) @file_get_contents($cache), true);
        if (! $refresh && is_array($c) && ($c['at'] ?? 0) > time() - 120) {
            return $c['list'];
        }
        $r = Platform::run(self::emulator($config).' -list-avds', 10);
        $list = array_values(array_filter(array_map('trim', preg_split('/\R/', $r['out'])), fn ($l) => $l !== '' && ! str_contains($l, ' ') && ! str_starts_with($l, 'INFO')));
        file_put_contents($cache, json_encode(['at' => time(), 'list' => $list]));

        return $list;
    }

    /** @return list<string> installed package names (empty when no device) */
    public static function packages(array $config): array
    {
        $r = Platform::run(self::adb($config).' shell pm list packages -3', 10);
        preg_match_all('/^package:([\w.]+)/m', $r['out'], $m);

        return $m[1];
    }

    /**
     * "adb reverse": http://localhost:$devicePort on the phone/emulator reaches the laptop's $hostPort
     * (lasts until the emulator restarts; DevHub re-applies it before every open).
     */
    public static function reverseCommand(array $config, int $devicePort, ?int $hostPort = null): string
    {
        return self::adb($config).' reverse tcp:'.$devicePort.' tcp:'.($hostPort ?? $devicePort);
    }

    public static function launchCommand(array $config, string $applicationId): string
    {
        return self::adb($config).' shell monkey -p '.$applicationId.' -c android.intent.category.LAUNCHER 1';
    }
}
