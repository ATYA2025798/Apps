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
                return $l + ['port' => Config::portFor($id, $this->config), 'title' => $this->titleFor($l)];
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

    private function titleFor(array $l): string
    {
        return 'DevHub '.preg_replace('/[^\w\-]+/u', '_', Scanner::prettyName(Scanner::groupKey($l['path'], ['backend', 'server', 'api', 'laravel', 'dashboard', 'admin', 'web'])));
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

    public function apiBase(array $f): ?string
    {
        $b = $this->backendFor($f);

        return $b ? 'http://localhost:'.$b['port'].rtrim((string) $this->config['api_path'], '/') : null;
    }

    private function php(): string
    {
        return $this->cmd($this->config['php']);
    }

    private function composer(): string
    {
        return $this->cmd($this->config['composer']);
    }

    private function flutterBin(): string
    {
        return $this->cmd($this->config['flutter']);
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
                $l['port'] = Config::portFor($l['id'], $this->config);
                $l['running'] = Platform::isListening($l['port']);
                $l['url'] = 'http://localhost:'.$l['port'];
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

        return [
            'projects' => $projects,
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

    public function start(string $id): string
    {
        $l = $this->laravel($id);
        if (Platform::isListening($l['port'])) {
            return 'يعمل مسبقاً على المنفذ '.$l['port'];
        }
        if (! $l['has_vendor'] || ! $l['has_env']) {
            throw new \RuntimeException('المشروع غير مجهّز بعد: اضغط «تجهيز» أولاً.');
        }
        Platform::launch($l['title'].' serve', $l['path'], $this->php().' artisan serve --host=0.0.0.0 --port='.$l['port'], $this->log('serve-'.$id));

        return 'جارٍ التشغيل على http://localhost:'.$l['port'];
    }

    public function stop(string $id): string
    {
        $l = $this->laravel($id);
        Platform::stop($l['port'], $l['title'].' serve');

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
            'APP_URL' => 'http://localhost:'.$l['port'],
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

    public function setPort(string $id, int $port): string
    {
        $l = $this->laravel($id);
        if ($port < 1024 || $port > 65000) {
            throw new \RuntimeException('منفذ غير صالح');
        }
        Config::setPort($id, $port);
        $env = $l['path'].DIRECTORY_SEPARATOR.'.env';
        if (is_file($env)) {
            file_put_contents($env, self::patchEnv((string) file_get_contents($env), ['APP_URL' => 'http://localhost:'.$port]));
        }

        return 'المنفذ الآن '.$port.' (أعد التشغيل وأعد بناء تطبيق الموبايل المرتبط)';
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

    /** Make every running backend reachable from the device as http://localhost:PORT. */
    public function reverseAll(): string
    {
        $done = [];
        foreach ($this->scan['laravel'] as $l) {
            $port = Config::portFor($l['id'], $this->config);
            Platform::run(Android::reverseCommand($this->config, $port), 8);
            $done[] = $port;
        }

        return 'رُبطت المنافذ: '.implode('، ', $done);
    }

    private function flutterSteps(array $f, bool $launch = true, bool $soft = false): array
    {
        $api = $this->apiBase($f);
        if (! $api) {
            throw new \RuntimeException('اختر الخادم (مشروع Laravel) الذي يتصل به تطبيق '.$f['package'].' أولاً.');
        }
        $b = $this->backendFor($f);
        $fl = $this->flutterBin();
        $adb = Android::adb($this->config);
        $steps = [
            [$f['package'].': flutter pub get', $f['path'], $fl.' pub get', $soft],
            [$f['package'].': بناء APK (debug) ← '.$api, $f['path'], $fl.' build apk --debug --dart-define='.$this->config['dart_define'].'='.$api, $soft],
            [$f['package'].': تثبيت على الجهاز', $f['path'], $adb.' install -r '.Platform::q($f['apk']), $soft],
            [$f['package'].': ربط المنفذ '.$b['port'], $f['path'], Android::reverseCommand($this->config, $b['port']), true],
        ];
        if ($launch && $f['application_id']) {
            $steps[] = [$f['package'].': فتح التطبيق', $f['path'], Android::launchCommand($this->config, $f['application_id']), true];
        }

        return $steps;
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

    public function launchApp(string $id): string
    {
        $f = $this->flutter($id);
        if (! $f['application_id']) {
            throw new \RuntimeException('لم أجد applicationId في android/app/build.gradle');
        }
        if ($b = $this->backendFor($f)) {
            Platform::run(Android::reverseCommand($this->config, $b['port']), 8);
            if (! Platform::isListening($b['port'])) {
                $this->start($b['id']);
            }
        }
        $r = Platform::run(Android::launchCommand($this->config, $f['application_id']), 15);
        if (str_contains($r['out'], 'No activities found') || str_contains($r['out'], 'error')) {
            throw new \RuntimeException('التطبيق غير مثبت على الجهاز — اضغط «بناء وتثبيت».');
        }

        return 'فُتح على الجهاز';
    }

    /** flutter run in its own window (hot reload with "r"). */
    public function runLive(string $id): array
    {
        $f = $this->flutter($id);
        $api = $this->apiBase($f);
        if (! $api) {
            throw new \RuntimeException('اختر الخادم المرتبط أولاً.');
        }
        $b = $this->backendFor($f);
        Platform::run(Android::reverseCommand($this->config, $b['port']), 8);
        $cmd = $this->flutterBin().' run --dart-define='.$this->config['dart_define'].'='.$api;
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

    public function startAll(): string
    {
        $n = 0;
        foreach ($this->scan['laravel'] as $l) {
            $port = Config::portFor($l['id'], $this->config);
            if (! Platform::isListening($port) && $l['has_vendor'] && $l['has_env']) {
                $this->start($l['id']);
                $n++;
            }
        }

        return 'شُغّل '.$n.' خادم';
    }

    public function stopAll(): string
    {
        foreach ($this->scan['laravel'] as $l) {
            $this->stop($l['id']);
            Platform::stopTitled($this->titleFor($l).' schedule');
            Platform::stopTitled($this->titleFor($l).' queue');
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
