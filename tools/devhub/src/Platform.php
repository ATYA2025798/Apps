<?php

namespace DevHub;

/**
 * Everything that differs between Windows (the owner's laptop) and Linux/macOS (where DevHub was developed
 * and tested): launching detached processes in their own window, finding who listens on a port, killing it.
 */
final class Platform
{
    public static function isWindows(): bool
    {
        return PHP_OS_FAMILY === 'Windows';
    }

    /** Quote one argument for the current shell. */
    public static function q(string $arg): string
    {
        if (self::isWindows()) {
            return '"'.str_replace('"', '""', $arg).'"';
        }

        return escapeshellarg($arg);
    }

    /**
     * Start a long-running command (a server, a worker, flutter run) in its own process that survives DevHub.
     * Windows: a minimised console window titled $title (visible in the task bar, closable by the user).
     */
    public static function launch(string $title, string $cwd, string $command, string $log): void
    {
        if (self::isWindows()) {
            $bat = Config::storage('run').DIRECTORY_SEPARATOR.preg_replace('/\W+/', '_', $title).'.bat';
            file_put_contents($bat, "@echo off\r\nchcp 65001 > nul\r\ntitle {$title}\r\ncd /d ".self::q($cwd)."\r\ncall {$command} > ".self::q($log)." 2>&1\r\n");
            pclose(popen('start "'.$title.'" /MIN cmd /c '.self::q($bat), 'r'));

            return;
        }
        $sh = 'cd '.self::q($cwd).' && exec '.$command.' > '.self::q($log).' 2>&1';
        exec('nohup sh -c '.escapeshellarg($sh).' > /dev/null 2>&1 &');
    }

    /** Fire-and-forget a GUI command (Explorer, VS Code) without waiting for it. */
    public static function detach(string $command): void
    {
        if (self::isWindows()) {
            pclose(popen('start "" /B cmd /c '.$command, 'r'));

            return;
        }
        exec('nohup '.$command.' > /dev/null 2>&1 &');
    }

    /** Start a visible, interactive window (flutter run with hot reload). */
    public static function openTerminal(string $title, string $cwd, string $command): bool
    {
        if (self::isWindows()) {
            pclose(popen('start "'.$title.'" /D '.self::q($cwd).' cmd /k '.$command, 'r'));

            return true;
        }

        return false; // no generic terminal on Linux/macOS — the UI shows the command to copy instead
    }

    public static function isListening(int $port, string $host = '127.0.0.1'): bool
    {
        $fp = @fsockopen($host, $port, $errno, $errstr, 0.25);
        if ($fp) {
            fclose($fp);

            return true;
        }

        return false;
    }

    /** PIDs listening on a TCP port. */
    public static function pidsOnPort(int $port): array
    {
        $pids = [];
        if (self::isWindows()) {
            $out = (string) shell_exec('netstat -ano -p tcp');
            foreach (preg_split('/\R/', $out) as $line) {
                if (preg_match('/^\s*TCP\s+\S+:(\d+)\s+\S+\s+LISTENING\s+(\d+)/i', $line, $m) && (int) $m[1] === $port) {
                    $pids[] = (int) $m[2];
                }
            }
        } else {
            $out = (string) shell_exec('ss -ltnpH 2>/dev/null');
            foreach (preg_split('/\R/', $out) as $line) {
                if (preg_match('/:(\d+)\s.*pid=(\d+)/', $line, $m) && (int) $m[1] === $port) {
                    preg_match_all('/pid=(\d+)/', $line, $all);
                    array_push($pids, ...array_map('intval', $all[1]));
                }
            }
            if (! $pids) {
                // no ss/lsof (minimal containers): php's built-in server shows the port in its command line
                foreach (preg_split('/\R/', (string) shell_exec('ps -eo pid=,args=')) as $line) {
                    if (preg_match('/^\s*(\d+)\s+(.*)$/', $line, $m) && preg_match('/(-S\s+\S+:|--port[= ])'.$port.'\b/', $m[2])) {
                        $pids[] = (int) $m[1];
                    }
                }
            }
        }

        return array_values(array_unique(array_filter($pids)));
    }

    /** Stop what listens on $port and the window/process group started with $title. */
    public static function stop(int $port, ?string $title): void
    {
        if (self::isWindows()) {
            foreach (self::pidsOnPort($port) as $pid) {
                shell_exec('taskkill /PID '.$pid.' /T /F 2>nul');
            }
            if ($title) {
                self::stopTitled($title);
            }

            return;
        }
        foreach (self::pidsOnPort($port) as $pid) {
            // the artisan "serve" parent is the parent of the php -S child that listens
            $ppid = (int) trim((string) shell_exec('ps -o ppid= -p '.$pid));
            posix_kill_safe($pid);
            if ($ppid > 1 && str_contains((string) shell_exec('ps -o args= -p '.$ppid), 'artisan')) {
                posix_kill_safe($ppid);
            }
        }
        if ($title) {
            self::stopTitled($title);
        }
        // the port is free again only when the process is gone: wait a little so the next start can reuse it
        for ($i = 0; $i < 20 && self::isListening($port); $i++) {
            usleep(100000);
        }
    }

    /** Workers without a port (schedule:work, queue:work) are found by the marker in their command line. */
    public static function stopTitled(string $title): void
    {
        if (trim($title) === '' || trim($title) === 'DevHub') {
            return; // never "taskkill WINDOWTITLE eq *"
        }
        if (self::isWindows()) {
            shell_exec('taskkill /FI '.self::q('WINDOWTITLE eq '.$title.'*').' /T /F 2>nul');

            return;
        }
        $marker = Config::storage('run').'/'.preg_replace('/\W+/', '_', $title).'.marker';
        if (is_file($marker)) {
            foreach (array_filter(array_map('intval', explode("\n", (string) file_get_contents($marker)))) as $pid) {
                posix_kill_safe($pid);
            }
            @unlink($marker);
        }
    }

    /** @var list<string>|null window titles of running processes (one tasklist call per request) */
    private static ?array $titles = null;

    /** @return list<string> */
    public static function windowTitles(): array
    {
        if (self::$titles === null) {
            self::$titles = [];
            $out = (string) shell_exec('tasklist /V /FO CSV /NH /FI "IMAGENAME eq cmd.exe" 2>nul');
            foreach (preg_split('/\R/', $out) as $line) {
                $cols = str_getcsv($line);
                if (count($cols) >= 9) {
                    self::$titles[] = (string) end($cols);
                }
            }
        }

        return self::$titles;
    }

    public static function isTitledRunning(string $title): bool
    {
        if (self::isWindows()) {
            foreach (self::windowTitles() as $t) {
                if (str_starts_with($t, $title)) {
                    return true;
                }
            }

            return false;
        }
        $marker = Config::storage('run').'/'.preg_replace('/\W+/', '_', $title).'.marker';
        if (! is_file($marker)) {
            return false;
        }
        foreach (array_filter(array_map('intval', explode("\n", (string) file_get_contents($marker)))) as $pid) {
            if (is_dir('/proc/'.$pid)) {
                return true;
            }
        }

        return false;
    }

    /** Linux/macOS worker launch that records its PID (Windows uses window titles instead). */
    public static function launchWorker(string $title, string $cwd, string $command, string $log): void
    {
        if (self::isWindows()) {
            self::launch($title, $cwd, $command, $log);

            return;
        }
        $marker = Config::storage('run').'/'.preg_replace('/\W+/', '_', $title).'.marker';
        $sh = 'cd '.self::q($cwd).' && exec '.$command.' > '.self::q($log).' 2>&1';
        $pid = (int) trim((string) shell_exec('nohup sh -c '.escapeshellarg($sh).' > /dev/null 2>&1 & echo $!'));
        file_put_contents($marker, (string) $pid);
    }

    /** Run a short command and capture its output (adb devices, emulator -list-avds…). */
    public static function run(string $command, int $timeout = 20): array
    {
        $proc = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (! is_resource($proc)) {
            return ['code' => -1, 'out' => ''];
        }
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $out = '';
        $start = microtime(true);
        while (true) {
            $out .= stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
            $st = proc_get_status($proc);
            if (! $st['running']) {
                $out .= stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
                break;
            }
            if (microtime(true) - $start > $timeout) {
                proc_terminate($proc);
                break;
            }
            usleep(50000);
        }
        $code = $st['exitcode'] ?? -1;
        proc_close($proc);

        return ['code' => $code, 'out' => $out];
    }
}

function posix_kill_safe(int $pid): void
{
    if ($pid > 1) {
        @shell_exec('kill '.$pid.' 2>/dev/null');
    }
}
