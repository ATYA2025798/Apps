<?php

namespace DevHub;

/** The actions behind every button. */
final class Hub
{
    private array $config;

    private array $scan;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? Config::load();
        $this->scan = Scanner::scan($this->config);
    }

    public function config(): array
    {
        return $this->config;
    }

    // ------------------------------------------------------------------ lookups

    public function laravel(string $id): array
    {
        foreach ($this->scan['laravel'] as $l) {
            if ($l['id'] === $id) {
                return $l + ['port' => $this->livePort($id), 'app_port' => Config::portFor($id, $this->config), 'title' => $this->titleFor($l)];
            }
        }
        throw new \RuntimeException('مشروع Laravel غير موجود (أعد الفحص).');
    }

    public function flutter(string $id): array
    {
        foreach ($this->scan['flutter'] as $f) {
            if ($f['id'] === $id) {
                return $f;
            }
        }
        throw new \RuntimeException('تطبيق Flutter غير موجود (أعد الفحص).');
    }

    /** Window title of this project's processes (short id: two copies of Takaful must not share a title). */
    private function titleFor(array $l): string
    {
        return 'DevHub '.preg_replace('/[^\w\-]+/u', '_', $this->nameOf($l)).' '.substr($l['id'], 0, 4);
    }

    private function nameOf(array $l): string
    {
        return Scanner::prettyName(Scanner::groupKey($l['path'], ['backend', 'server', 'api', 'laravel', 'dashboard', 'admin', 'web']));
    }

    // ------------------------------------------------------------------ web-pool slots

    /** Seconds a freshly started server may take before its port opens (first request after composer…). */
    private const STARTING_GRACE = 90;

    private ?array $servers = null;

    /**
     * Servers started by DevHub that hold a web-pool slot: id => [port, at, listening].
     * A slot whose port is closed (window closed, crash) is freed once the start grace period is over.
     */
    public function servers(bool $refresh = false): array
    {
        if ($this->servers !== null && ! $refresh) {
            return $this->servers;
        }
        $out = [];
        foreach (Config::running() as $id => $r) {
            $port = (int) ($r['port'] ?? 0);
            $listening = $port > 0 && Platform::isListening($port);
            if ($listening && empty($r['ok'])) {
                Config::markListening((string) $id);
            }
            if (! $listening && time() - (int) ($r['at'] ?? 0) > self::STARTING_GRACE) {
                Config::clearRunning((string) $id);
                if (empty($r['ok'])) {
                    Config::markFailed((string) $id); // never came up
                }

                continue;
            }
            $out[(string) $id] = ['port' => $port, 'at' => (int) ($r['at'] ?? 0), 'listening' => $listening];
        }

        return $this->servers = $out;
    }

    public function livePort(string $id): ?int
    {
        return $this->servers()[$id]['port'] ?? null;
    }

    /** First pool port that no DevHub server holds and nothing else listens on. */
    private function freePort(array $servers): ?int
    {
        $taken = array_column($servers, 'port');
        foreach ((array) $this->config['web_ports'] as $p) {
            $p = (int) $p;
            if (! in_array($p, $taken, true) && ! Platform::isListening($p)) {
                return $p;
            }
        }

        return null;
    }

    /** Stop a server (and its scheduler/queue) and free its slot. */
    private function kill(string $id, ?int $port): void
    {
        $l = null;
        foreach ($this->scan['laravel'] as $x) {
            if ($x['id'] === $id) {
                $l = $x;
            }
        }
        $title = $l ? $this->titleFor($l) : null;
        if ($port) {
            Platform::stop($port, $title ? $title.' serve' : null);
        } elseif ($title) {
            Platform::stopTitled($title.' serve');
        }
        if ($title) {
            Platform::stopTitled($title.' schedule');
            Platform::stopTitled($title.' queue');
            Platform::stopTitled($title.' webapp');
        }
        Config::clearRunning($id);
        $this->servers = null;
    }

    private function nameById(string $id): string
    {
        foreach ($this->scan['projects'] as $p) {
            foreach ($p['laravel'] as $l) {
                if ($l['id'] === $id) {
                    return (string) $p['name'];
                }
            }
        }

        return $id;
    }

    /** The logo file of a project card (found by Scanner), or null. */
    public function logoFile(string $projectId): ?string
    {
        foreach ($this->scan['projects'] as $p) {
            if ($p['id'] === $projectId) {
                return $p['logo_file'] ?? null;
            }
        }

        return null;
    }

    /** The backend a mobile app talks to: manual link, else the Laravel project in the same folder. */
    public function backendFor(array $f): ?array
    {
        $flutters = [];
        foreach ($this->scan['projects'] as $p) {
            foreach ($p['flutter'] as $x) {
                $flutters[$x['id']] = $x;
            }
        }
        $id = Config::linkFor($f['id']) ?? ($flutters[$f['id']]['auto_backend'] ?? null);
        if (! $id) {
            return null;
        }
        try {
            return $this->laravel($id);
        } catch (\RuntimeException) {
            return null;
        }
    }

    /** What the mobile app is built with: the backend's stable app port (adb reverse maps it to the live port). */
    public function apiBase(array $f): ?string
    {
        $b = $this->backendFor($f);

        return $b ? 'http://localhost:'.$b['app_port'].rtrim($this->appSetting($f, 'api_path'), '/') : null;
    }

    /**
     * Per-app override (config.json "app_overrides": {"<flutter id>": {"dart_define": "API_BASE", "api_path": ""}})
     * for apps whose server address variable differs from the default API_BASE_URL + /api/v1.
     */
    private function appSetting(array $f, string $key): string
    {
        $o = (array) (($this->config['app_overrides'] ?? [])[$f['id']] ?? []);

        return (string) (array_key_exists($key, $o) ? $o[$key] : $this->config[$key]);
    }

    /** "php" not on PATH (XAMPP/Laragon): use the PHP that runs DevHub itself (devhub.bat found it). */
    private function php(): string
    {
        $exe = (string) $this->config['php'];
        if ($exe === '' || ($exe === 'php' && ! self::onPath('php'))) {
            return Platform::q(PHP_BINARY);
        }

        return $this->cmd($exe);
    }

    private static function onPath(string $exe): bool
    {
        static $seen = [];

        return $seen[$exe] ??= Platform::isWindows()
            ? trim((string) shell_exec('where '.$exe.' 2>nul')) !== ''
            : trim((string) shell_exec('command -v '.escapeshellarg($exe).' 2>/dev/null')) !== '';
    }

    private function composer(): string
    {
        return $this->cmd($this->config['composer']);
    }

    /** One app may need another Flutter version: app_overrides "flutter". */
    private function flutterBin(?array $f = null): string
    {
        return $this->cmd($f ? $this->appSetting($f, 'flutter') : $this->config['flutter']);
    }

    /** A configured executable: quote it when it is a path. */
    private function cmd(string $exe): string
    {
        return preg_match('/[\\\\\/ ]/', $exe) ? Platform::q($exe) : $exe;
    }

    private function log(string $name): string
    {
        return Config::storage('logs').DIRECTORY_SEPARATOR.$name.'.log';
    }

    // ------------------------------------------------------------------ status

    public function status(): array
    {
        $devices = Android::devices($this->config);
        $online = array_values(array_filter($devices, fn ($d) => $d['state'] === 'device'));
        $packages = $online ? Android::packages($this->config) : [];
        $projects = [];
        foreach ($this->scan['projects'] as $p) {
            foreach ($p['laravel'] as &$l) {
                $srv = $this->servers()[$l['id']] ?? null;
                $l['port'] = $srv['port'] ?? null;
                $l['app_port'] = Config::portFor($l['id'], $this->config);
                $l['running'] = $srv && $srv['listening'];
                $l['starting'] = $srv && ! $srv['listening'];
                $l['started_at'] = $srv['at'] ?? null;
                $l['failed'] = $srv ? null : Config::failedAt($l['id']);
                $l['url'] = $srv ? 'http://localhost:'.$srv['port'] : null;
                $l['title'] = $this->titleFor($l);
                $l['scheduler'] = Platform::isTitledRunning($l['title'].' schedule');
                $l['queue'] = Platform::isTitledRunning($l['title'].' queue');
                $l['job'] = Jobs::runningTagged('laravel:'.$l['id']);
            }
            unset($l);
            foreach ($p['flutter'] as &$f) {
                $b = $this->backendFor($f);
                $f['backend_id'] = $b['id'] ?? null;
                $f['api_base'] = $this->apiBase($f);
                $f['installed'] = $f['application_id'] && in_array($f['application_id'], $packages, true);
                $f['job'] = Jobs::runningTagged('flutter:'.$f['id']);
            }
            unset($f);
            $projects[] = $p;
        }

        $servers = [];
        foreach ($this->servers() as $id => $srv) {
            $servers[] = ['id' => $id, 'name' => $this->nameById($id), 'port' => $srv['port'], 'listening' => $srv['listening'], 'at' => $srv['at']];
        }
        usort($servers, fn ($a, $b) => $a['at'] <=> $b['at']);

        return [
            'projects' => $projects,
            'servers' => $servers,
            'web_ports' => array_map('intval', (array) $this->config['web_ports']),
            'busy_ports' => array_values(array_filter(array_map('intval', (array) $this->config['web_ports']), fn ($p) => ! in_array($p, array_column($servers, 'port'), true) && Platform::isListening($p))),
            'max_running' => (int) $this->config['max_running'],
            'backends' => array_map(fn ($l) => ['id' => $l['id'], 'name' => Scanner::prettyName(Scanner::groupKey($l['path'], ['backend', 'server', 'api', 'laravel', 'dashboard', 'admin', 'web'])), 'path' => $l['path']], $this->scan['laravel']),
            'devices' => $devices,
            'device_online' => (bool) $online,
            'avds' => Android::avds($this->config),
            'emulator_starting' => Platform::isTitledRunning('DevHub emulator'),
            'jobs' => Jobs::recent(12),
            'os' => PHP_OS_FAMILY,
        ];
    }

    /** Is every tool reachable? (settings screen) */
    public function doctor(): array
    {
        $check = function (string $cmd, string $re) {
            $r = Platform::run($cmd, 25);

            return ['ok' => $r['code'] === 0 || (bool) preg_match($re, $r['out']), 'out' => trim(mb_substr(preg_replace('/\s+/', ' ', $r['out']), 0, 160))];
        };

        return [
            'php' => $check($this->php().' -v', '/PHP \d/'),
            'composer' => $check($this->composer().' --version', '/Composer/'),
            'flutter' => $check($this->flutterBin().' --version', '/Flutter \d/'),
            'adb' => $check(Android::adb($this->config).' version', '/Android Debug Bridge/'),
            'emulator' => $check(Android::emulator($this->config).' -version', '/emulator/i'),
            'android_sdk' => ['ok' => Android::sdk($this->config) !== null, 'out' => (string) Android::sdk($this->config)],
            'roots' => array_map(fn ($r) => ['path' => $r, 'ok' => is_dir($r)], $this->config['roots']),
        ];
    }

    // ------------------------------------------------------------------ Laravel

    /**
     * Run the project on a free web-pool port. When max_running servers are already up, the one started first
     * is stopped to make room ("stop one, start the other").
     *
     * @return array{message: string, url: string, port: int, stopped: list<string>}
     */
    public function start(string $id): array
    {
        $l = $this->laravel($id);
        $servers = $this->servers(true);
        if (isset($servers[$id])) {
            $url = 'http://localhost:'.$servers[$id]['port'];

            return ['message' => 'يعمل مسبقاً على '.$url, 'url' => $url, 'port' => $servers[$id]['port'], 'stopped' => []];
        }
        if (! $l['has_vendor'] || ! $l['has_env']) {
            throw new \RuntimeException('المشروع غير مجهّز بعد: اضغط «تجهيز» أولاً.');
        }
        $max = max(1, (int) $this->config['max_running']);
        $stopped = [];
        while (count($servers) >= $max) {
            uasort($servers, fn ($a, $b) => $a['at'] <=> $b['at']);
            $oldest = (string) array_key_first($servers);
            $stopped[] = $this->nameById($oldest);
            $this->kill($oldest, $servers[$oldest]['port']);
            unset($servers[$oldest]);
        }
        $port = $this->freePort($servers);
        if (! $port) {
            throw new \RuntimeException('كل منافذ الويب ('.implode('، ', (array) $this->config['web_ports']).') مشغولة ببرامج خارج DevHub. أغلقها أو غيّر المنافذ من الإعدادات.');
        }
        Config::clearFailed($id);
        $this->prepareEnv($l, $port);
        Platform::launch($l['title'].' serve', $l['path'], $this->php().' artisan serve --host=127.0.0.1 --port='.$port, $this->log('serve-'.$id));
        Config::setRunning($id, $port);
        $this->servers = null;
        $url = 'http://localhost:'.$port;
        $msg = 'جارٍ التشغيل على '.$url;
        if ($stopped) {
            $msg .= ' — وأُوقف «'.implode('»، «', $stopped).'» (الحد '.$max.' '.($max === 1 ? 'خادم' : 'خوادم').' معاً)';
        }

        return ['message' => $msg, 'url' => $url, 'port' => $port, 'stopped' => $stopped];
    }

    /** The «ويب» button: first-time setup when needed, otherwise start (or just report the running URL). */
    public function web(string $id): array
    {
        $l = $this->laravel($id);
        if (! $l['has_vendor'] || ! $l['has_env']) {
            return ['job' => $this->setup($id), 'message' => 'أول مرة: بدأ تجهيز المشروع. اضغط «ويب» مرة أخرى بعد أن ينتهي.'];
        }
        $r = $this->start($id);

        return $r + ['open' => rtrim($r['url'], '/').$l['admin_path']];
    }

    /**
     * Each start may get a different port: keep APP_URL in step (links, images, Filament) and give the project
     * its own session cookie (all projects share the "localhost" cookie jar; ports do not separate cookies).
     */
    private function prepareEnv(array $l, int $port): void
    {
        $file = $l['path'].DIRECTORY_SEPARATOR.'.env';
        if (! is_file($file)) {
            return;
        }
        $text = (string) file_get_contents($file);
        $env = Scanner::readEnv($file);
        $set = ['APP_URL' => 'http://localhost:'.$port];
        if (empty($env['SESSION_COOKIE'])) {
            $set['SESSION_COOKIE'] = 'devhub_'.substr($l['id'], 0, 6).'_session';
        }
        $new = self::patchEnv($text, $set);
        if ($new !== $text) {
            file_put_contents($file, $new);
        }
    }

    public function stop(string $id): string
    {
        $this->laravel($id);
        $this->kill($id, $this->livePort($id));

        return 'أُوقف';
    }

    public function worker(string $id, string $kind, bool $on): string
    {
        $l = $this->laravel($id);
        $title = $l['title'].' '.$kind;
        if (! $on) {
            Platform::stopTitled($title);

            return 'أُوقف';
        }
        if (Platform::isTitledRunning($title)) {
            return 'يعمل مسبقاً';
        }
        $cmd = $kind === 'schedule' ? 'schedule:work' : 'queue:work --tries=2 --timeout=300';
        Platform::launchWorker($title, $l['path'], $this->php().' artisan '.$cmd, $this->log($kind.'-'.$id));

        return 'بدأ';
    }

    /**
     * First-time setup: composer install, .env from .env.example (SQLite or MySQL, APP_URL=http://localhost:PORT),
     * key, migrations + demo data, storage link, Filament assets.
     */
    public function setup(string $id, bool $fresh = false): array
    {
        $l = $this->laravel($id);
        $php = $this->php();
        $steps = [];
        if (! $l['has_vendor']) {
            $steps[] = ['composer install', $l['path'], $this->composer().' install --no-interaction --no-progress'];
        }
        $newEnv = false;
        if (! $l['has_env']) {
            $this->writeEnv($l);
            $newEnv = true;
        }
        if ($this->config['database'] === 'mysql' && $newEnv) {
            $db = $this->config['mysql'];
            $name = $this->dbName($l);
            $script = Config::storage('run').DIRECTORY_SEPARATOR.'mkdb-'.$id.'.php';
            file_put_contents($script, '<?php $p = new PDO('.var_export('mysql:host='.$db['host'].';port='.(int) $db['port'], true).', '.var_export((string) $db['username'], true).', '.var_export((string) $db['password'], true).');'
                .' $p->exec('.var_export('CREATE DATABASE IF NOT EXISTS `'.$name.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci', true).'); echo "ok\n";');
            $steps[] = ['إنشاء قاعدة MySQL '.$name, $l['path'], $php.' '.Platform::q($script)];
        }
        $env = Scanner::readEnv($l['path'].DIRECTORY_SEPARATOR.'.env');
        if (empty($env['APP_KEY'])) {
            $steps[] = ['مفتاح التطبيق', $l['path'], $php.' artisan key:generate --force'];
        }
        $steps[] = ($newEnv || $fresh)
            ? ['قاعدة البيانات + بيانات تجريبية', $l['path'], $php.' artisan migrate:fresh --seed --force']
            : ['ترحيل قاعدة البيانات', $l['path'], $php.' artisan migrate --force'];
        $steps[] = ['رابط التخزين', $l['path'], $php.' artisan storage:link --force', true];
        if ($l['filament']) {
            $steps[] = ['ملفات Filament', $l['path'], $php.' artisan filament:assets', true];
        }
        $steps[] = ['مسح الكاش', $l['path'], $php.' artisan optimize:clear', true];

        return Jobs::start(($fresh ? 'بيانات تجريبية: ' : 'تجهيز: ').basename(dirname($l['path'])).'/'.basename($l['path']), $steps, ['laravel:'.$id]);
    }

    public function fresh(string $id): array
    {
        $l = $this->laravel($id);

        return Jobs::start('بيانات تجريبية: '.basename(dirname($l['path'])), [
            ['migrate:fresh --seed', $l['path'], $this->php().' artisan migrate:fresh --seed --force'],
        ], ['laravel:'.$id]);
    }

    private function dbName(array $l): string
    {
        return 'devhub_'.trim(preg_replace('/\W+/', '_', strtolower(basename(Scanner::groupKey($l['path'], ['backend', 'server', 'api', 'laravel'])))), '_');
    }

    /** .env from .env.example with local-friendly values (never touches an existing .env). */
    public function writeEnv(array $l): void
    {
        $dir = $l['path'];
        $sep = DIRECTORY_SEPARATOR;
        $text = is_file($dir.$sep.'.env.example') ? (string) file_get_contents($dir.$sep.'.env.example') : "APP_NAME=Laravel\nAPP_ENV=local\nAPP_KEY=\nAPP_DEBUG=true\n";
        $set = [
            'APP_ENV' => 'local',
            'APP_DEBUG' => 'true',
            'APP_URL' => 'http://localhost:'.($l['port'] ?? (int) $this->config['web_ports'][0]),
            'BROADCAST_CONNECTION' => 'log',
            'QUEUE_CONNECTION' => 'sync',
            'SESSION_DRIVER' => 'file',
            'CACHE_STORE' => 'file',
        ];
        if ($this->config['database'] === 'mysql') {
            $db = $this->config['mysql'];
            $set += ['DB_CONNECTION' => 'mysql', 'DB_HOST' => $db['host'], 'DB_PORT' => (string) $db['port'], 'DB_DATABASE' => $this->dbName($l), 'DB_USERNAME' => $db['username'], 'DB_PASSWORD' => $db['password']];
        } else {
            $file = $dir.$sep.'database'.$sep.'devhub.sqlite';
            if (! is_file($file)) {
                @touch($file);
            }
            // forward slashes: dotenv treats "\n" inside quoted values as an escape (C:\Projects\new…)
            $set += ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => str_replace('\\', '/', $file)];
        }
        file_put_contents($dir.$sep.'.env', self::patchEnv($text, $set));
    }

    /** Set KEY=value lines (replace or append); values with spaces/# are quoted. */
    public static function patchEnv(string $text, array $set): string
    {
        foreach ($set as $k => $v) {
            $v = (string) $v;
            $val = preg_match('/[\s#"\']/', $v) ? '"'.str_replace('"', '\"', $v).'"' : $v;
            $line = $k.'='.$val;
            $re = '/^#?\s*'.preg_quote($k, '/').'=.*$/m';
            $text = preg_match($re, $text) ? preg_replace($re, str_replace(['\\', '$'], ['\\\\', '\\$'], $line), $text, 1) : rtrim($text)."\n".$line."\n";
        }

        return $text;
    }

    /** The stable port the mobile app uses (the server itself runs on any free web-pool port). */
    public function setPort(string $id, int $port): string
    {
        $this->laravel($id);
        if ($port < 1024 || $port > 65000 || in_array($port, array_map('intval', (array) $this->config['web_ports']), true)) {
            throw new \RuntimeException('منفذ غير صالح (ولا يكون من منافذ الويب)');
        }
        Config::setPort($id, $port);

        return 'منفذ التطبيق الآن '.$port.' (أعد بناء تطبيق الموبايل المرتبط)';
    }

    // ------------------------------------------------------------------ Android / Flutter

    public function startEmulator(string $avd): string
    {
        if (! preg_match('/^[\w.\-]+$/', $avd)) {
            throw new \RuntimeException('اسم محاكي غير صالح');
        }
        Platform::launchWorker('DevHub emulator', Config::dir(), Android::emulator($this->config).' -avd '.$avd, $this->log('emulator'));

        return 'جارٍ تشغيل المحاكي '.$avd.' (قد يأخذ دقيقة)';
    }

    /**
     * adb reverse for one backend: the app's fixed port → the live web-pool port, and the live port to itself
     * (APP_URL links such as uploaded images point at the live port).
     *
     * @return list<string> commands
     */
    private function reverseCommands(array $b): array
    {
        if (! $b['port']) {
            return [];
        }
        $cmds = [Android::reverseCommand($this->config, $b['app_port'], $b['port'])];
        if ($b['app_port'] !== $b['port']) {
            $cmds[] = Android::reverseCommand($this->config, $b['port'], $b['port']);
        }

        return $cmds;
    }

    /** Make every running backend reachable from the device. */
    public function reverseAll(): string
    {
        $done = [];
        foreach ($this->servers(true) as $id => $srv) {
            $b = $this->laravel($id);
            foreach ($this->reverseCommands($b) as $c) {
                Platform::run($c, 8);
            }
            $done[] = $b['app_port'].'→'.$b['port'];
        }

        return $done ? 'رُبطت المنافذ: '.implode('، ', $done) : 'لا يوجد خادم يعمل لربطه.';
    }

    /** Newest modification time of the app's sources (decides whether the APK must be rebuilt). */
    public static function sourcesMtime(string $dir): int
    {
        $sep = DIRECTORY_SEPARATOR;
        $max = 0;
        foreach (['pubspec.yaml', 'pubspec.lock', 'android'.$sep.'app'.$sep.'build.gradle', 'android'.$sep.'app'.$sep.'build.gradle.kts', 'android'.$sep.'app'.$sep.'src'.$sep.'main'.$sep.'AndroidManifest.xml'] as $f) {
            $max = max($max, (int) @filemtime($dir.$sep.$f));
        }
        $l10n = is_file($dir.$sep.'l10n.yaml');
        foreach (['lib', 'assets', 'l10n'] as $d) {
            if (! is_dir($dir.$sep.$d)) {
                continue;
            }
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir.$sep.$d, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if ($l10n && preg_match('/^app_localizations\w*\.dart$/', $file->getFilename())) {
                    continue; // generated again by every build; its .arb sources count instead
                }
                $max = max($max, (int) $file->getMTime());
            }
        }

        return $max;
    }

    /** Is the APK on disk built from the current sources and for this API address? */
    public function apkFresh(array $f, string $api): bool
    {
        $marker = dirname($f['apk']).DIRECTORY_SEPARATOR.'devhub-api.txt';

        return is_file($f['apk']) && trim((string) @file_get_contents($marker)) === $api
            && (int) filemtime($f['apk']) >= self::sourcesMtime($f['path']);
    }

    public function helper(string $args): string
    {
        return Platform::q(PHP_BINARY).' '.Platform::q(Config::dir().DIRECTORY_SEPARATOR.'bin'.DIRECTORY_SEPARATOR.'devhub-helper.php').' '.$args;
    }

    private function buildSteps(array $f, string $api, bool $soft = false): array
    {
        $fl = $this->flutterBin($f);
        $marker = dirname($f['apk']).DIRECTORY_SEPARATOR.'devhub-api.txt';

        return [
            [$f['package'].': flutter pub get', $f['path'], $fl.' pub get', $soft],
            [$f['package'].': بناء APK (debug) ← '.$api, $f['path'], $fl.' build apk --debug --dart-define='.$this->appSetting($f, 'dart_define').'='.$api, $soft],
            [$f['package'].': تعليم النسخة المبنية', $f['path'], $this->helper('mark '.Platform::q($marker).' '.Platform::q($api)), true],
        ];
    }

    private function flutterSteps(array $f, bool $launch = true, bool $soft = false): array
    {
        $api = $this->apiBase($f);
        if (! $api) {
            throw new \RuntimeException('اختر الخادم (مشروع Laravel) الذي يتصل به تطبيق '.$f['package'].' أولاً.');
        }
        $b = $this->backendFor($f);
        $steps = $this->buildSteps($f, $api, $soft);
        $steps[] = [$f['package'].': تثبيت على الجهاز', $f['path'], Android::adb($this->config).' install -r '.Platform::q($f['apk']), $soft];
        foreach ($this->reverseCommands($b) as $c) {
            $steps[] = [$f['package'].': ربط المنفذ', $f['path'], $c, true];
        }
        if ($launch && $f['application_id']) {
            $steps[] = [$f['package'].': فتح التطبيق', $f['path'], Android::launchCommand($this->config, $f['application_id']), true];
        }

        return $steps;
    }

    /**
     * The «أندرويد» button, all in one job: start the backend (web-pool rules apply), boot the emulator if no
     * device is connected, rebuild only when the code or API address changed, install, map ports, open the app.
     */
    public function android(string $id, string $avd = ''): array
    {
        $f = $this->flutter($id);
        $api = $this->apiBase($f);
        if (! $api) {
            throw new \RuntimeException('اختر الخادم (مشروع Laravel) الذي يتصل به التطبيق من قائمة «الخادم» أولاً.');
        }
        if (! $f['application_id']) {
            throw new \RuntimeException('لم أجد applicationId في android/app/build.gradle');
        }
        $notes = [];
        $b = $this->backendFor($f);
        if (! $b['port']) {
            if ($b['has_vendor'] && $b['has_env']) {
                $notes[] = $this->start($b['id'])['message'];
                $b = $this->laravel($b['id']);
            } else {
                $notes[] = 'الخادم غير مجهّز بعد — التطبيق سيفتح بدون بيانات (اضغط «تجهيز» في بطاقته).';
            }
        }

        $steps = [];
        $online = array_filter(Android::devices($this->config), fn ($d) => $d['state'] === 'device');
        if (! $online) {
            if (! Platform::isTitledRunning('DevHub emulator')) {
                $avds = Android::avds($this->config);
                $avd = $avd !== '' ? $avd : ((string) $this->config['avd'] !== '' ? (string) $this->config['avd'] : ($avds[0] ?? ''));
                if ($avd === '') {
                    throw new \RuntimeException('لا يوجد محاكي: أنشئ واحداً من Android Studio (Device Manager) أو صِل جوالاً بـUSB.');
                }
                $notes[] = $this->startEmulator($avd);
            }
            $steps[] = ['انتظار إقلاع المحاكي', $f['path'], $this->helper('wait-device '.Android::adb($this->config).' 300')];
        }

        $fresh = $this->apkFresh($f, $api);
        $installed = $online && $f['application_id'] && in_array($f['application_id'], Android::packages($this->config), true);
        if (! $fresh) {
            array_push($steps, ...$this->buildSteps($f, $api));
        }
        if (! $fresh || ! $installed) {
            $steps[] = [$f['package'].': تثبيت على الجهاز', $f['path'], Android::adb($this->config).' install -r '.Platform::q($f['apk'])];
        }
        foreach ($this->reverseCommands($b) as $c) {
            $steps[] = ['ربط المنفذ بالجهاز', $f['path'], $c, true];
        }
        $steps[] = ['فتح التطبيق', $f['path'], Android::launchCommand($this->config, $f['application_id'])];

        $job = Jobs::start('أندرويد: '.($f['label'] ?? $f['package']).($fresh ? '' : ' (بناء)'), $steps, ['flutter:'.$id]);

        return ['job' => $job, 'message' => implode(' · ', array_merge($notes, [$fresh ? 'النسخة المبنية محدّثة — تثبيت وفتح مباشرة' : 'يلزم بناء (أول مرة أو تغيّر الكود): 1–8 دقائق']))];
    }

    public function buildInstall(string $id): array
    {
        $f = $this->flutter($id);

        return Jobs::start('بناء وتثبيت: '.($f['label'] ?? $f['package']), $this->flutterSteps($f), ['flutter:'.$id]);
    }

    public function buildInstallAll(): array
    {
        $steps = [];
        $tags = [];
        foreach ($this->scan['flutter'] as $f) {
            if ($this->apiBase($f)) {
                array_push($steps, ...$this->flutterSteps($f, false, true));
                $tags[] = 'flutter:'.$f['id'];
            }
        }
        if (! $steps) {
            throw new \RuntimeException('لا توجد تطبيقات مرتبطة بخادم.');
        }

        return Jobs::start('بناء وتثبيت كل التطبيقات ('.count($tags).')', $steps, $tags);
    }

    /** Make sure the app's backend is up (web-pool rules apply) and map its ports on the device. */
    private function ensureBackend(array $f): ?array
    {
        $b = $this->backendFor($f);
        if (! $b) {
            return null;
        }
        if (! $b['port'] && $b['has_vendor'] && $b['has_env']) {
            $this->start($b['id']);
            $b = $this->laravel($b['id']);
        }
        foreach ($this->reverseCommands($b) as $c) {
            Platform::run($c, 8);
        }

        return $b;
    }

    public function launchApp(string $id): string
    {
        $f = $this->flutter($id);
        if (! $f['application_id']) {
            throw new \RuntimeException('لم أجد applicationId في android/app/build.gradle');
        }
        $this->ensureBackend($f);
        $r = Platform::run(Android::launchCommand($this->config, $f['application_id']), 15);
        if (str_contains($r['out'], 'No activities found') || str_contains($r['out'], 'error')) {
            throw new \RuntimeException('التطبيق غير مثبت على الجهاز — اضغط «أندرويد».');
        }

        return 'فُتح على الجهاز';
    }

    /** The browser build on disk: built from the current sources and for this API address? */
    public function webFresh(array $f, string $api): bool
    {
        $web = $f['path'].DIRECTORY_SEPARATOR.'build'.DIRECTORY_SEPARATOR.'web'.DIRECTORY_SEPARATOR;

        return is_file($web.'main.dart.js') && trim((string) @file_get_contents($web.'devhub-api.txt')) === $api
            && (int) filemtime($web.'devhub-api.txt') >= self::sourcesMtime($f['path']);
    }

    /**
     * The «تطبيق ويب» button: the Flutter app in the browser. Builds it when the code or API address changed (returns
     * a job; the UI calls again when it is done), then serves it on the project's app port (bin/webapp-router.php).
     */
    public function webApp(string $id): array
    {
        $f = $this->flutter($id);
        $api = $this->apiBase($f);
        if (! $api) {
            throw new \RuntimeException('اختر الخادم (مشروع Laravel) الذي يتصل به التطبيق من قائمة «الخادم» أولاً.');
        }
        $sep = DIRECTORY_SEPARATOR;
        $web = $f['path'].$sep.'build'.$sep.'web';
        if (! $this->webFresh($f, $api)) {
            $fl = $this->flutterBin($f);
            $steps = [];
            if (! is_file($f['path'].$sep.'web'.$sep.'index.html')) {
                $tmp = Config::storage('run').$sep.'web-'.$id;
                $steps[] = [$f['package'].': إنشاء منصة الويب', $f['path'], $fl.' create --no-pub --platforms=web --project-name '.$f['package'].' '.Platform::q($tmp)];
                $steps[] = [$f['package'].': نسخ مجلد web', $f['path'], $this->helper('copy-web '.Platform::q($tmp.$sep.'web').' '.Platform::q($f['path'].$sep.'web'))];
            }
            $steps[] = [$f['package'].': flutter pub get', $f['path'], $fl.' pub get'];
            $steps[] = [$f['package'].': بناء الويب ← '.$api, $f['path'], $fl.' build web --no-web-resources-cdn --dart-define='.$this->appSetting($f, 'dart_define').'='.$api];
            $steps[] = [$f['package'].': تعليم النسخة المبنية', $f['path'], $this->helper('mark '.Platform::q($web.$sep.'devhub-api.txt').' '.Platform::q($api))];

            return ['job' => Jobs::start('تطبيق ويب: '.($f['label'] ?? $f['package']).' (بناء)', $steps, ['flutter:'.$id]), 'message' => 'يلزم بناء نسخة الويب (أول مرة أو تغيّر الكود)'];
        }

        $b = $this->backendFor($f);
        $message = '';
        if (! $b['port']) {
            $message = $this->start($b['id'])['message'];
            $b = $this->laravel($b['id']);
        }
        $port = $b['app_port'];
        $title = $b['title'].' webapp';
        if (! Platform::isTitledRunning($title)) {
            if (Platform::isListening($port)) {
                throw new \RuntimeException('المنفذ '.$port.' مشغول ببرنامج آخر — غيّر منفذ التطبيق ثم أعد المحاولة.');
            }
            $router = Config::storage('run').$sep.'webapp-'.$id.'.php';
            file_put_contents($router, '<?php $root = '.var_export($web, true).'; $backend = '.var_export($b['id'], true).'; $state = '.var_export(Config::storage('state.json'), true).';'
                .' return require '.var_export(Config::dir().$sep.'bin'.$sep.'webapp-router.php', true).";\n");
            Platform::launchWorker($title, $f['path'], $this->php().' -S 127.0.0.1:'.$port.' '.Platform::q($router), $this->log('webapp-'.$id));
        }

        return ['message' => trim($message.' · التطبيق على http://localhost:'.$port, ' ·'), 'port' => $port, 'backend_port' => $b['port'], 'open' => 'http://localhost:'.$port.'/'];
    }

    /** flutter run in its own window (hot reload with "r"). */
    public function runLive(string $id): array
    {
        $f = $this->flutter($id);
        $api = $this->apiBase($f);
        if (! $api) {
            throw new \RuntimeException('اختر الخادم المرتبط أولاً.');
        }
        $this->ensureBackend($f);
        $cmd = $this->flutterBin($f).' run --dart-define='.$this->appSetting($f, 'dart_define').'='.$api;
        $opened = Platform::openTerminal('DevHub flutter '.$f['package'], $f['path'], $cmd);

        return ['message' => $opened ? 'فُتحت نافذة flutter run (اضغط r لإعادة التحميل)' : 'شغّل هذا الأمر في الطرفية', 'command' => 'cd '.$f['path'].' && '.$cmd];
    }

    public function link(string $mobileId, ?string $backendId): string
    {
        $this->flutter($mobileId);
        if ($backendId) {
            $this->laravel($backendId);
        }
        Config::setLink($mobileId, $backendId ?: null);

        return 'حُفظ الربط (أعد البناء ليأخذ التطبيق العنوان الجديد)';
    }

    /** What decides whether composer install / migrate are needed after a pull. */
    public static function laravelFingerprint(string $dir): array
    {
        $sep = DIRECTORY_SEPARATOR;
        $mig = [];
        foreach (glob($dir.$sep.'database'.$sep.'migrations'.$sep.'*.php') ?: [] as $f) {
            $mig[] = basename($f).':'.filesize($f);
        }
        sort($mig);

        return [
            'lock' => is_file($dir.$sep.'composer.lock') ? sha1_file($dir.$sep.'composer.lock') : null,
            'migrations' => sha1(implode('|', $mig)),
        ];
    }

    /**
     * «تحديث»: git pull (fast-forward only: never merges over your local work), then — only if needed —
     * composer install and migrate. The mobile app needs nothing here: «أندرويد» rebuilds when sources change.
     */
    public function update(string $projectId): array
    {
        $project = null;
        foreach ($this->scan['projects'] as $p) {
            if ($p['id'] === $projectId) {
                $project = $p;
            }
        }
        if (! $project) {
            throw new \RuntimeException('المشروع غير موجود (أعد الفحص).');
        }
        $root = Scanner::gitRoot($project['path']);
        if (! $root) {
            throw new \RuntimeException('هذا المشروع ليس مستودع git، فلا يوجد ما يُسحب.');
        }
        $steps = [['git pull', $root, 'git -C '.Platform::q($root).' pull --ff-only']];
        foreach ($project['laravel'] as $l) {
            $plan = Config::storage('run').DIRECTORY_SEPARATOR.'update-'.$l['id'].'.json';
            file_put_contents($plan, json_encode([
                'dir' => $l['path'],
                'php' => $this->php(),
                'composer' => $this->composer(),
                'before' => self::laravelFingerprint($l['path']),
                'had_vendor' => $l['has_vendor'],
                'has_env' => $l['has_env'],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $steps[] = ['المتطلبات والترحيل (عند الحاجة)', $l['path'], $this->helper('post-update '.Platform::q($plan))];
        }

        return Jobs::start('تحديث: '.$project['name'], $steps, array_merge(
            array_map(fn ($l) => 'laravel:'.$l['id'], $project['laravel']),
            array_map(fn ($f) => 'flutter:'.$f['id'], $project['flutter'])
        ));
    }

    /** Open a project's folder in Explorer, or in VS Code. */
    public function openFolder(string $projectId, bool $code = false): string
    {
        $path = null;
        foreach ($this->scan['projects'] as $p) {
            if ($p['id'] === $projectId) {
                $path = $p['path'];
            }
        }
        if (! $path || ! is_dir($path)) {
            throw new \RuntimeException('المجلد غير موجود (أعد الفحص).');
        }
        if ($code) {
            if (Platform::isWindows() ? trim((string) shell_exec('where code 2>nul')) === '' : trim((string) shell_exec('command -v code')) === '') {
                throw new \RuntimeException('VS Code غير موجود في PATH (ثبّته مع خيار «Add to PATH»).');
            }
            Platform::detach(Platform::isWindows() ? 'code '.Platform::q($path) : 'code '.Platform::q($path));

            return 'فُتح في VS Code';
        }
        Platform::detach(Platform::isWindows() ? 'explorer '.Platform::q($path) : (PHP_OS_FAMILY === 'Darwin' ? 'open ' : 'xdg-open ').Platform::q($path));

        return 'فُتح المجلد';
    }

    public function stopAll(): string
    {
        foreach ($this->servers(true) as $id => $srv) {
            $this->kill($id, $srv['port']);
        }
        foreach ($this->scan['laravel'] as $l) {
            Platform::stopTitled($this->titleFor($l).' serve');
            Platform::stopTitled($this->titleFor($l).' schedule');
            Platform::stopTitled($this->titleFor($l).' queue');
            Platform::stopTitled($this->titleFor($l).' webapp');
        }

        return 'أُوقفت كل الخوادم';
    }

    public function serveLog(string $id, string $kind): string
    {
        $kind = in_array($kind, ['serve', 'schedule', 'queue'], true) ? $kind : 'serve';
        $lines = @file($this->log($kind.'-'.$id), FILE_IGNORE_NEW_LINES) ?: [];

        return implode("\n", array_slice($lines, -150));
    }
}
