<?php

// Self-tests for the parts that do not need Windows: php tests/run.php
spl_autoload_register(fn ($c) => str_starts_with($c, 'DevHub\\') ? require __DIR__.'/../src/'.substr($c, 7).'.php' : null);
require_once __DIR__.'/../src/Platform.php';

use DevHub\Hub;
use DevHub\Scanner;

$fails = 0;
function check(string $name, bool $ok): void
{
    global $fails;
    echo ($ok ? "  ✔ " : "  ✘ ").$name."\n";
    $fails += $ok ? 0 : 1;
}

echo "Scanner\n";
check('applicationId (kts)', Scanner::applicationId('defaultConfig { applicationId = "com.atya.wassel" }') === 'com.atya.wassel');
check('applicationId (groovy)', Scanner::applicationId("defaultConfig {\n applicationId 'ps.sanad.app'\n}") === 'ps.sanad.app');
check('namespace fallback', Scanner::applicationId('android { namespace = "com.x.y" }') === 'com.x.y');
check('group backend', Scanner::groupKey('/p/01-kafala/backend', ['backend']) === '/p/01-kafala');
check('group other', Scanner::groupKey('/p/takaful', ['backend']) === '/p/takaful');
check('pretty name', Scanner::prettyName('/p/01-kafala') === 'Kafala');

echo "Env\n";
$env = Hub::patchEnv("APP_NAME=Laravel\nDB_CONNECTION=mysql\n# DB_DATABASE=laravel\n", ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => 'C:\\Projects\\a b\\db.sqlite', 'APP_URL' => 'http://localhost:8001']);
check('replace value', str_contains($env, "DB_CONNECTION=sqlite\n"));
check('uncomment + quote path with space and backslashes', str_contains($env, 'DB_DATABASE="C:\\Projects\\a b\\db.sqlite"'));
check('append missing', str_contains($env, 'APP_URL=http://localhost:8001'));
check('keep others', str_contains($env, 'APP_NAME=Laravel'));

echo "Scan a temp tree\n";
$root = sys_get_temp_dir().'/devhub-test-'.getmypid();
@mkdir("$root/Apps/projects/01-kafala/backend/vendor", 0777, true);
@mkdir("$root/Apps/projects/01-kafala/mobile/android/app", 0777, true);
@mkdir("$root/Takaful/node_modules/x", 0777, true);
@mkdir("$root/Takaful/app/Providers/Filament", 0777, true);
touch("$root/Apps/projects/01-kafala/backend/artisan");
file_put_contents("$root/Apps/projects/01-kafala/backend/composer.json", '{"require":{"filament/filament":"^5"}}');
file_put_contents("$root/Apps/projects/01-kafala/mobile/pubspec.yaml", "name: kafala\n");
file_put_contents("$root/Apps/projects/01-kafala/mobile/android/app/build.gradle.kts", 'applicationId = "com.atya.kafala"');
touch("$root/Takaful/artisan");
file_put_contents("$root/Takaful/composer.json", '{}');
file_put_contents("$root/Takaful/app/Providers/Filament/AdminPanelProvider.php", "->path('dashboard')");
$r = Scanner::scan(['roots' => [$root], 'scan_depth' => 5]);
check('2 projects', count($r['projects']) === 2);
$k = array_values(array_filter($r['projects'], fn ($p) => str_ends_with($p['path'], '01-kafala')))[0] ?? null;
check('kafala paired backend+mobile', $k && count($k['laravel']) === 1 && count($k['flutter']) === 1);
check('mobile auto-linked to its backend', $k && $k['flutter'][0]['auto_backend'] === $k['laravel'][0]['id']);
check('filament detected', $k && $k['laravel'][0]['filament'] === true);
$t = array_values(array_filter($r['projects'], fn ($p) => str_ends_with($p['path'], 'Takaful')))[0] ?? null;
check('custom panel path', $t && $t['laravel'][0]['admin_path'] === '/dashboard');
exec('rm -rf '.escapeshellarg($root));

echo $fails ? "\n$fails failed\n" : "\nall passed\n";
exit($fails ? 1 : 0);
