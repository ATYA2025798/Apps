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

/** Deletes a test folder (rm -rf is not on Windows). */
function rmTree(string $dir): void
{
    if (! is_dir($dir) || is_link($dir)) {
        @unlink($dir);

        return;
    }
    foreach (scandir($dir) as $f) {
        if ($f !== '.' && $f !== '..') {
            rmTree($dir.DIRECTORY_SEPARATOR.$f);
        }
    }
    @rmdir($dir);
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
rmTree($root);

echo "Ports\n";
$cfgDir = DevHub\Config::dir();
$hadCfg = is_file($cfgDir.'/config.json') ? file_get_contents($cfgDir.'/config.json') : null;
$c = DevHub\Config::save(['roots' => ['x'], 'web_ports' => '8001, 8002،8003 80', 'max_running' => 9]);
check('web ports parsed (Arabic comma, junk dropped)', $c['web_ports'] === [8001, 8002, 8003]);
check('max_running capped by pool size', $c['max_running'] === 3);
$c = DevHub\Config::save(['roots' => ['x'], 'web_ports' => [8101, 8102], 'max_running' => 0]);
check('max_running at least 1', $c['max_running'] === 1 && DevHub\Config::load()['web_ports'] === [8101, 8102]);
$hadCfg === null ? @unlink($cfgDir.'/config.json') : file_put_contents($cfgDir.'/config.json', $hadCfg);
$tmp = sys_get_temp_dir().'/devhub-src-'.getmypid();
@mkdir("$tmp/lib/src", 0777, true);
touch("$tmp/pubspec.yaml", 1000);
touch("$tmp/lib/src/a.dart", 5000);
check('newest source mtime (nested lib)', Hub::sourcesMtime($tmp) === 5000);
rmTree($tmp);

echo "Git branch\n";
$g = sys_get_temp_dir().'/devhub-git-'.getmypid();
@mkdir("$g/repo/.git/worktrees/b2", 0777, true);
@mkdir("$g/repo/backend", 0777, true);
@mkdir("$g/copy2", 0777, true);
file_put_contents("$g/repo/.git/HEAD", "ref: refs/heads/main\n");
file_put_contents("$g/repo/.git/worktrees/b2/HEAD", "ref: refs/heads/feature/x\n");
file_put_contents("$g/copy2/.git", "gitdir: $g/repo/.git/worktrees/b2\n");
check('branch from .git/HEAD', Scanner::gitBranch("$g/repo") === 'main');
check('branch of a sub-folder (backend)', Scanner::gitBranch("$g/repo/backend") === 'main');
check('worktree branch', Scanner::gitBranch("$g/copy2") === 'feature/x');
@mkdir("$g/copy3", 0777, true);
file_put_contents("$g/copy3/.git", 'gitdir: '.str_replace('/', '\\', "$g/repo/.git/worktrees/b2")."\n");
check('worktree branch (backslash path)', Scanner::gitBranch("$g/copy3") === 'feature/x');
check('no repo → null', Scanner::gitBranch(sys_get_temp_dir().'/nope-'.getmypid()) === null);
rmTree($g);

echo "Card logo\n";
$lg = sys_get_temp_dir().'/devhub-logo-'.getmypid();
@mkdir("$lg/app/mobile/assets/brand", 0777, true);
@mkdir("$lg/app/backend/public/images/site", 0777, true);
file_put_contents("$lg/secret.png", 'x');
file_put_contents("$lg/app/mobile/assets/brand/app-icon-1024.png", 'png');
file_put_contents("$lg/app/backend/public/images/site/logo.svg", '<svg/>');
$proj = fn (string $pub) => ['path' => "$lg/app", 'flutter' => [['path' => "$lg/app/mobile"]], 'laravel' => [['path' => "$lg/app/backend"]]];
file_put_contents("$lg/app/mobile/pubspec.yaml", "flutter_launcher_icons:\n  image_path: \"../../secret.png\"\n");
check('app icon (outside path in pubspec ignored)', str_ends_with(str_replace('\\', '/', (string) Scanner::logoFile($proj(''))), 'mobile/assets/brand/app-icon-1024.png'));
unlink("$lg/app/mobile/assets/brand/app-icon-1024.png");
check('Laravel logo under public/', str_ends_with(str_replace('\\', '/', (string) Scanner::logoFile($proj(''))), 'public/images/site/logo.svg'));
unlink("$lg/app/backend/public/images/site/logo.svg");
check('no logo → null', Scanner::logoFile($proj('')) === null);
rmTree($lg);

echo "Sites (encrypted passwords)\n";
$sf = DevHub\Config::storage('sites.json'); $kf = DevHub\Config::storage('secret.key');
$hadS = is_file($sf) ? file_get_contents($sf) : null; $hadK = is_file($kf) ? file_get_contents($kf) : null;
@unlink($sf);
$r = DevHub\Sites::save(['name' => 'تجربة', 'url' => 'example.com', 'username' => 'u', 'password' => 'p@ss كلمة']);
check('url gets https://', DevHub\Sites::all()[0]['url'] === 'https://example.com');
check('list never contains the password', ! array_key_exists('password', DevHub\Sites::all()[0]) && DevHub\Sites::all()[0]['has_password']);
check('not stored in clear text', ! str_contains((string) file_get_contents($sf), 'p@ss'));
check('decrypts back', DevHub\Sites::secret($r['id']) === 'p@ss كلمة');
DevHub\Sites::save(['id' => $r['id'], 'name' => 'تجربة', 'url' => 'https://example.com', 'password' => '']);
check('empty password on edit keeps the saved one', DevHub\Sites::secret($r['id']) === 'p@ss كلمة');
$bad = false; try { DevHub\Sites::save(['name' => 'x', 'url' => 'javascript:alert(1)']); } catch (RuntimeException) { $bad = true; }
check('rejects non-http urls', $bad);
DevHub\Sites::delete($r['id']);
check('delete', DevHub\Sites::all() === []);
$hadS === null ? @unlink($sf) : file_put_contents($sf, $hadS);
$hadK === null ? @unlink($kf) : file_put_contents($kf, $hadK);

echo $fails ? "\n$fails failed\n" : "\nall passed\n";
exit($fails ? 1 : 0);
