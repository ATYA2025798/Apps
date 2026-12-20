<?php

namespace DevHub;

/**
 * Background jobs (composer install, migrations, flutter build + adb install…): a generated .bat (Windows) or .sh
 * runs the steps in order, appends everything to log.txt and writes OK/FAIL to "status". The UI polls the log.
 */
final class Jobs
{
    /**
     * @param  list<array{0: string, 1: string, 2: string, 3?: bool}>  $steps  [title, cwd, command, soft?]
     *                                                                     soft = on failure note it and continue (bulk jobs)
     * @return array<string, mixed> job meta
     */
    public static function start(string $title, array $steps, array $tags = []): array
    {
        $id = date('ymd-His').'-'.substr(bin2hex(random_bytes(4)), 0, 6);
        $dir = Config::storage('jobs'.DIRECTORY_SEPARATOR.$id);
        @mkdir($dir, 0777, true);
        $log = $dir.DIRECTORY_SEPARATOR.'log.txt';
        $status = $dir.DIRECTORY_SEPARATOR.'status';
        $meta = ['id' => $id, 'title' => $title, 'tags' => $tags, 'steps' => array_map(fn ($s) => $s[0], $steps), 'started_at' => date('c')];
        file_put_contents($dir.DIRECTORY_SEPARATOR.'meta.json', json_encode($meta, JSON_UNESCAPED_UNICODE));
        file_put_contents($log, '');

        if (Platform::isWindows()) {
            $b = "@echo off\r\nchcp 65001 > nul\r\ntitle DevHub job {$id}\r\n";
            // an Arabic Windows makes Java print port numbers in Arabic digits: the Kotlin daemon is then unreachable and builds crawl
            $b .= "set \"JAVA_TOOL_OPTIONS=-Duser.language=en -Duser.country=US\"\r\n";
            $b .= "set DH_FAILED=\r\n";
            foreach ($steps as $i => $step) {
                [$t, $cwd, $cmd] = $step;
                $soft = $step[3] ?? false;
                $n = $i + 1;
                $b .= 'echo ==== ['.$n.'/'.count($steps).'] '.self::batEcho($t).' >> '.Platform::q($log)."\r\n";
                $b .= 'cd /d '.Platform::q($cwd)."\r\n";
                $b .= 'call '.$cmd.' >> '.Platform::q($log)." 2>&1\r\n";
                $b .= $soft
                    ? 'if errorlevel 1 (set DH_FAILED=1& echo !!!! '.self::batEcho($t).' failed - continuing >> '.Platform::q($log).")\r\n"
                    : "if errorlevel 1 goto fail\r\n";
            }
            $b .= "if defined DH_FAILED goto fail\r\n";
            $b .= 'echo OK> '.Platform::q($status)."\r\nexit /b 0\r\n:fail\r\n";
            $b .= 'echo FAIL> '.Platform::q($status)."\r\nexit /b 1\r\n";
            $file = $dir.DIRECTORY_SEPARATOR.'job.bat';
            file_put_contents($file, $b);
            pclose(popen('start "DevHub job '.$id.'" /MIN cmd /c '.Platform::q($file), 'r'));
        } else {
            $s = "#!/bin/sh\nDH_FAILED=\n";
            foreach ($steps as $i => $step) {
                [$t, $cwd, $cmd] = $step;
                $soft = $step[3] ?? false;
                $n = $i + 1;
                $s .= 'echo '.escapeshellarg('==== ['.$n.'/'.count($steps).'] '.$t).' >> '.escapeshellarg($log)."\n";
                $fail = $soft
                    ? '{ DH_FAILED=1; echo '.escapeshellarg('!!!! '.$t.' failed - continuing').' >> '.escapeshellarg($log).'; }'
                    : '{ echo FAIL > '.escapeshellarg($status).'; exit 1; }';
                $s .= '( cd '.escapeshellarg($cwd).' && '.$cmd.' ) >> '.escapeshellarg($log).' 2>&1 || '.$fail."\n";
            }
            $s .= '[ -n "$DH_FAILED" ] && { echo FAIL > '.escapeshellarg($status).'; exit 1; }'."\n";
            $s .= 'echo OK > '.escapeshellarg($status)."\n";
            $file = $dir.'/job.sh';
            file_put_contents($file, $s);
            // own process group (setsid) so "cancel" can stop the whole tree (composer, gradle…)
            $setsid = trim((string) shell_exec('command -v setsid')) !== '' ? 'setsid ' : '';
            $pid = (int) trim((string) shell_exec($setsid.'nohup sh '.escapeshellarg($file).' > /dev/null 2>&1 & echo $!'));
            file_put_contents($dir.'/pid', (string) $pid);
        }

        return self::get($id);
    }

    /** @return array<string, mixed>|null */
    public static function get(string $id, int $tail = 200): ?array
    {
        if (! preg_match('/^[\w-]+$/', $id)) {
            return null;
        }
        $dir = Config::storage('jobs'.DIRECTORY_SEPARATOR.$id);
        $meta = json_decode((string) @file_get_contents($dir.DIRECTORY_SEPARATOR.'meta.json'), true);
        if (! $meta) {
            return null;
        }
        $status = trim((string) @file_get_contents($dir.DIRECTORY_SEPARATOR.'status'));
        $lines = @file($dir.DIRECTORY_SEPARATOR.'log.txt', FILE_IGNORE_NEW_LINES) ?: [];
        $meta['status'] = $status === 'OK' ? 'ok' : ($status === 'FAIL' ? 'failed' : 'running');
        if ($meta['status'] === 'running' && ! self::alive($id, $dir)) {
            $meta['status'] = 'failed'; // the job window was closed or the laptop restarted
            file_put_contents($dir.DIRECTORY_SEPARATOR.'status', 'FAIL');
        }
        $meta['log'] = implode("\n", array_slice($lines, -$tail));
        preg_match_all('/^==== \[(\d+)\/(\d+)\] (.*)$/m', implode("\n", $lines), $m);
        $meta['step'] = $m[3] ? end($m[3]) : null;
        $meta['progress'] = $m[1] ? ((int) end($m[1])).'/'.((int) end($m[2])) : null;

        return $meta;
    }

    /** @return list<array<string, mixed>> newest first */
    public static function recent(int $limit = 15): array
    {
        $dirs = glob(Config::storage('jobs').DIRECTORY_SEPARATOR.'*', GLOB_ONLYDIR) ?: [];
        rsort($dirs);
        $out = [];
        foreach (array_slice($dirs, 0, $limit) as $d) {
            if ($j = self::get(basename($d), 3)) {
                $out[] = $j;
            }
        }

        return $out;
    }

    private static function alive(string $id, string $dir): bool
    {
        if (filemtime($dir.DIRECTORY_SEPARATOR.'meta.json') > time() - 5) {
            return true; // just started
        }
        if (Platform::isWindows()) {
            return Platform::isTitledRunning('DevHub job '.$id);
        }
        $pid = (int) @file_get_contents($dir.'/pid');

        return $pid > 0 && is_dir('/proc/'.$pid) || ($pid > 0 && PHP_OS_FAMILY === 'Darwin' && trim((string) shell_exec('ps -p '.$pid.' -o pid=')) !== '');
    }

    /** Stop a running job (and everything it started: composer, flutter, gradle…). */
    public static function cancel(string $id): void
    {
        if (! preg_match('/^[\w-]+$/', $id)) {
            return;
        }
        $dir = Config::storage('jobs'.DIRECTORY_SEPARATOR.$id);
        if (Platform::isWindows()) {
            shell_exec('taskkill /FI '.Platform::q('WINDOWTITLE eq DevHub job '.$id.'*').' /T /F 2>nul');
        } elseif ($pid = (int) @file_get_contents($dir.'/pid')) {
            // the whole process group started by the job (see setsid in start())
            if (function_exists('posix_kill')) {
                posix_kill(-$pid, 15);
                usleep(800000);
                posix_kill(-$pid, 9);
            } else {
                shell_exec('/bin/kill -s TERM -- -'.$pid.' 2>/dev/null; sleep 1; /bin/kill -s KILL -- -'.$pid.' 2>/dev/null');
            }
        }
        if (! is_file($dir.DIRECTORY_SEPARATOR.'status')) {
            file_put_contents($dir.DIRECTORY_SEPARATOR.'status', 'FAIL');
            file_put_contents($dir.DIRECTORY_SEPARATOR.'log.txt', "\n==== أُلغيت المهمة يدوياً\n", FILE_APPEND);
        }
    }

    public static function runningTagged(string $tag): ?array
    {
        foreach (self::recent(40) as $j) {
            if ($j['status'] === 'running' && in_array($tag, $j['tags'] ?? [], true)) {
                return $j;
            }
        }

        return null;
    }

    private static function batEcho(string $s): string
    {
        return strtr($s, ['&' => '^&', '|' => '^|', '<' => '^<', '>' => '^>', '%' => '%%', '(' => '^(', ')' => '^)']);
    }
}
