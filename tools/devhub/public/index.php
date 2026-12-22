<?php

/*
 * DevHub — لوحة المطوّر المحلية. Run with devhub.bat (Windows) or devhub.sh: php -S 127.0.0.1:7777 -t public
 * Only answers on 127.0.0.1/localhost; every action needs the per-install token embedded in the page.
 */

declare(strict_types=1);

spl_autoload_register(function (string $class) {
    if (str_starts_with($class, 'DevHub\\')) {
        require dirname(__DIR__).'/src/'.substr($class, 7).'.php';
    }
});
require_once dirname(__DIR__).'/src/Platform.php';

use DevHub\Config;
use DevHub\Hub;
use DevHub\Jobs;

$host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
if (! in_array($host, ['127.0.0.1', 'localhost'], true)) {
    http_response_code(403);
    exit('DevHub answers on localhost only.');
}

$tokenFile = Config::storage('token.txt');
if (! is_file($tokenFile)) {
    file_put_contents($tokenFile, bin2hex(random_bytes(16)));
}
$token = trim((string) file_get_contents($tokenFile));

$api = $_GET['api'] ?? null;
if ($api === null) {
    header('Content-Type: text/html; charset=utf-8');
    require dirname(__DIR__).'/src/ui.php';
    exit;
}

if ($api === 'logo') {
    // A project's logo for its card: only the file Scanner picked inside that project, served as an inert image.
    $file = (new Hub)->logoFile((string) ($_GET['id'] ?? ''));
    $type = $file ? (DevHub\Scanner::LOGO_TYPES[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? null) : null;
    if (! $type) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: '.$type);
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox");
    header('Cache-Control: private, max-age=604800'); // the URL carries the file's mtime
    readfile($file);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
set_time_limit(120);

function out(array $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$body = json_decode((string) file_get_contents('php://input'), true) ?: [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ! hash_equals($token, (string) ($_SERVER['HTTP_X_DEVHUB_TOKEN'] ?? ''))) {
    out(['error' => 'token'], 403);
}

try {
    switch ($api) {
        case 'state':
            if (! Config::exists()) {
                out(['configured' => false, 'config' => Config::load(), 'os' => PHP_OS_FAMILY]);
            }
            $hub = new Hub;
            out(['configured' => true, 'config' => $hub->config()] + $hub->status());

        case 'port':
            out(['listening' => DevHub\Platform::isListening((int) ($_GET['port'] ?? 0))]);

        case 'doctor':
            out((new Hub)->doctor());

        case 'config':
            out(['config' => Config::save($body)]);

        case 'job':
            $job = Jobs::get((string) ($_GET['id'] ?? ''), 400);
            $job ? out($job) : out(['error' => 'not found'], 404);

        case 'cancel':
            Jobs::cancel((string) ($body['id'] ?? ''));
            out(['message' => 'أُلغيت المهمة']);

        case 'log':
            out(['log' => (new Hub)->serveLog((string) ($_GET['id'] ?? ''), (string) ($_GET['kind'] ?? 'serve'))]);

        case 'sites':
            // POST + token only: usernames/notes never answer a plain GET
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                out(['error' => 'POST only'], 405);
            }
            $op = (string) ($body['op'] ?? 'list');
            match ($op) {
                'list' => out(['sites' => DevHub\Sites::all()]),
                'save' => out(DevHub\Sites::save((array) ($body['site'] ?? [])) + ['message' => 'حُفظ']),
                'delete' => (function () use ($body) { DevHub\Sites::delete((string) ($body['id'] ?? '')); out(['message' => 'حُذف']); })(),
                'secret' => (function () use ($body) { header('Cache-Control: no-store'); out(['password' => DevHub\Sites::secret((string) ($body['id'] ?? ''))]); })(),
                default => out(['error' => 'unknown op'], 404),
            };

        case 'action':
            $hub = new Hub;
            $id = (string) ($body['id'] ?? '');
            $res = match ($body['action'] ?? '') {
                'start' => $hub->start($id),
                'web' => $hub->web($id),
                'android' => $hub->android($id, (string) ($body['avd'] ?? '')),
                'stop' => ['message' => $hub->stop($id)],
                'setup' => ['job' => $hub->setup($id)],
                'fresh' => ['job' => $hub->fresh($id)],
                'schedule' => ['message' => $hub->worker($id, 'schedule', (bool) ($body['on'] ?? true))],
                'queue' => ['message' => $hub->worker($id, 'queue', (bool) ($body['on'] ?? true))],
                'port' => ['message' => $hub->setPort($id, (int) ($body['port'] ?? 0))],
                'build' => ['job' => $hub->buildInstall($id)],
                'build_all' => ['job' => $hub->buildInstallAll()],
                'launch' => ['message' => $hub->launchApp($id)],
                'web_app' => $hub->webApp($id),
                'run_live' => $hub->runLive($id),
                'link' => ['message' => $hub->link($id, $body['backend'] ?? null)],
                'stop_all' => ['message' => $hub->stopAll()],
                'emulator' => ['message' => $hub->startEmulator((string) ($body['avd'] ?? ''))],
                'reverse' => ['message' => $hub->reverseAll()],
                'folder' => ['message' => $hub->openFolder($id)],
                'update' => ['job' => $hub->update($id), 'message' => 'جارٍ التحديث (git pull)…'],
                'code' => ['message' => $hub->openFolder($id, true)],
                default => throw new RuntimeException('إجراء غير معروف'),
            };
            out($res);

        default:
            out(['error' => 'unknown api'], 404);
    }
} catch (Throwable $e) {
    out(['error' => $e->getMessage()], 422);
}
