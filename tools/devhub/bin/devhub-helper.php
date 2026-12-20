<?php

/*
 * Small steps used inside DevHub jobs (same on Windows and Linux, run with the PHP that runs DevHub):
 *   devhub-helper.php wait-device <adb> [timeout-seconds]   wait until a device/emulator is fully booted
 *   devhub-helper.php mark <file> <text>                     write a marker file (the API address an APK was built with)
 */

$cmd = $argv[1] ?? '';

if ($cmd === 'mark') {
    @mkdir(dirname($argv[2]), 0777, true);
    file_put_contents($argv[2], (string) ($argv[3] ?? ''));
    exit(0);
}

if ($cmd === 'copy-web') {
    // copy-web <fresh flutter project>/web <app>/web — an app without the web platform gets only that folder
    [$from, $to] = [$argv[2], $argv[3]];
    if (! is_file($from.'/index.html')) {
        echo "لم يُنشأ مجلد web\n";
        exit(1);
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    @mkdir($to, 0777, true);
    foreach ($it as $f) {
        $t = $to.DIRECTORY_SEPARATOR.$it->getSubPathname();
        $f->isDir() ? @mkdir($t, 0777, true) : (is_file($t) || copy($f->getPathname(), $t));
    }
    exit(0);
}

if ($cmd === 'post-update') {
    require_once dirname(__DIR__).'/src/Platform.php';
    require_once dirname(__DIR__).'/src/Scanner.php';
    require_once dirname(__DIR__).'/src/Config.php';
    require_once dirname(__DIR__).'/src/Jobs.php';
    require_once dirname(__DIR__).'/src/Android.php';
    require_once dirname(__DIR__).'/src/Hub.php';
    $plan = json_decode((string) @file_get_contents($argv[2] ?? ''), true);
    if (! $plan) {
        echo "لا توجد خطة تحديث\n";
        exit(1);
    }
    $dir = $plan['dir'];
    chdir($dir);
    $after = DevHub\Hub::laravelFingerprint($dir);
    $run = function (string $label, string $command) {
        echo "-> {$label}\n";
        passthru($command, $code);
        if ($code !== 0) {
            echo "!! فشل: {$label}\n";
            exit($code);
        }
    };
    $did = [];
    if ($after['lock'] !== $plan['before']['lock'] || ! is_dir($dir.DIRECTORY_SEPARATOR.'vendor')) {
        $run('composer install', $plan['composer'].' install --no-interaction --no-progress');
        $did[] = 'composer install';
    }
    if (! $plan['has_env']) {
        echo "المشروع غير مجهّز (.env غير موجود): اضغط «تجهيز» — تخطّيت الترحيل.\n";
    } elseif ($after['migrations'] !== $plan['before']['migrations']) {
        $run('php artisan migrate', $plan['php'].' artisan migrate --force');
        $did[] = 'migrate';
    }
    if (is_dir($dir.DIRECTORY_SEPARATOR.'vendor') && $plan['has_env']) {
        passthru($plan['php'].' artisan optimize:clear');
    }
    @unlink($argv[2]);
    echo $did ? 'تم: '.implode(' + ', $did)."\n" : "لا تغيير في المتطلبات ولا ترحيلات جديدة — لا شيء آخر لازم.\n";
    exit(0);
}

if ($cmd === 'wait-device') {
    $adb = $argv[2] ?? 'adb';
    $q = PHP_OS_FAMILY === 'Windows' ? '"'.$adb.'"' : escapeshellarg($adb);
    $timeout = (int) ($argv[3] ?? 300);
    $start = time();
    $said = '';
    $say = function (string $m) use (&$said) {
        if ($m !== $said) {
            echo $m, "\n";
            $said = $m;
        }
    };
    while (time() - $start < $timeout) {
        $devices = (string) shell_exec($q.' devices 2>&1');
        if (preg_match('/^\S+\s+device\s*$/m', $devices)) {
            $boot = trim((string) shell_exec($q.' shell getprop sys.boot_completed 2>&1'));
            $pm = (string) shell_exec($q.' shell pm path android 2>&1');
            if ($boot === '1' && str_contains($pm, 'package:')) {
                echo 'الجهاز جاهز بعد '.(time() - $start)." ثانية\n";
                exit(0);
            }
            $say('الجهاز متصل، ينتظر اكتمال الإقلاع…');
        } else {
            $say('ينتظر ظهور المحاكي في adb…');
        }
        sleep(2);
    }
    echo "انتهت المهلة ({$timeout} ثانية) والجهاز لم يجهز. افتح المحاكي من Android Studio وأعد المحاولة.\n";
    exit(1);
}

fwrite(STDERR, "usage: devhub-helper.php wait-device <adb> [timeout] | mark <file> <text>\n");
exit(2);
