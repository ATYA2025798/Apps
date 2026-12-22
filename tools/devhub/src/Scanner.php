<?php

namespace DevHub;

/**
 * Finds every Laravel project (a folder with `artisan` + `composer.json`) and every Flutter Android app
 * (`pubspec.yaml` + `android/app`) under the configured roots, and pairs them into projects:
 * `<name>/backend` + `<name>/mobile` (or server/api + app/flutter) share the card `<name>`.
 */
final class Scanner
{
    private const SKIP = ['vendor', 'node_modules', '.git', 'build', '.dart_tool', '.idea', '.vscode', '$recycle.bin', 'system volume information'];

    private const BACKEND_DIRS = ['backend', 'server', 'api', 'laravel', 'dashboard', 'admin', 'web'];

    private const MOBILE_DIRS = ['mobile', 'app', 'flutter', 'flutter_app', 'android_app', 'client'];

    /** @return array{projects: list<array<string, mixed>>, laravel: list<array<string, mixed>>, flutter: list<array<string, mixed>>} */
    public static function scan(array $config): array
    {
        $laravel = $flutter = [];
        foreach ($config['roots'] as $root) {
            $root = rtrim((string) $root, '/\\');
            if ($root !== '' && is_dir($root)) {
                self::walk($root, 0, (int) $config['scan_depth'], $laravel, $flutter);
            }
        }

        $projects = [];
        foreach ($laravel as $l) {
            $key = self::groupKey($l['path'], self::BACKEND_DIRS);
            $projects[$key] ??= ['id' => self::id($key), 'name' => self::prettyName($key), 'path' => $key, 'laravel' => [], 'flutter' => []];
            $projects[$key]['laravel'][] = $l;
        }
        foreach ($flutter as $f) {
            $key = self::groupKey($f['path'], self::MOBILE_DIRS);
            $projects[$key] ??= ['id' => self::id($key), 'name' => self::prettyName($key), 'path' => $key, 'laravel' => [], 'flutter' => []];
            $projects[$key]['flutter'][] = $f;
        }
        // Default backend for each mobile app: the Laravel project in the same group (if exactly one).
        foreach ($projects as &$p) {
            foreach ($p['flutter'] as &$f) {
                $f['auto_backend'] = count($p['laravel']) === 1 ? $p['laravel'][0]['id'] : null;
            }
            unset($f);
            if ($p['laravel'] && ($n = $p['laravel'][0]['app_name'] ?? null) && ! in_array(strtolower($n), ['laravel', ''], true)) {
                $p['name'] = $n;
            } elseif ($p['flutter'] && ($label = $p['flutter'][0]['label'] ?? null)) {
                $p['name'] = $label;
            }
        }
        unset($p);
        foreach ($projects as &$p) {
            $p['branch'] = self::gitBranch($p['path']);
            $p['logo_file'] = self::logoFile($p);
            $p['logo'] = $p['logo_file'] ? (int) @filemtime($p['logo_file']) : null; // version for the image URL
        }
        unset($p);
        $list = array_values($projects);
        usort($list, fn ($a, $b) => strnatcasecmp($a['path'], $b['path']));

        return ['projects' => $list, 'laravel' => $laravel, 'flutter' => $flutter];
    }

    private static function walk(string $dir, int $depth, int $max, array &$laravel, array &$flutter): void
    {
        $sep = DIRECTORY_SEPARATOR;
        if (is_file($dir.$sep.'artisan') && is_file($dir.$sep.'composer.json')) {
            $laravel[] = self::laravelInfo($dir);

            return; // never look inside a Laravel project
        }
        if (is_file($dir.$sep.'pubspec.yaml') && is_dir($dir.$sep.'android'.$sep.'app')) {
            $flutter[] = self::flutterInfo($dir);

            return;
        }
        if ($depth >= $max) {
            return;
        }
        $items = @scandir($dir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..' || in_array(strtolower($item), self::SKIP, true) || str_starts_with($item, '.')) {
                continue;
            }
            $path = $dir.$sep.$item;
            if (is_dir($path) && ! is_link($path)) {
                self::walk($path, $depth + 1, $max, $laravel, $flutter);
            }
        }
    }

    /** @return array<string, mixed> */
    public static function laravelInfo(string $dir): array
    {
        $sep = DIRECTORY_SEPARATOR;
        $env = self::readEnv($dir.$sep.'.env');
        $example = self::readEnv($dir.$sep.'.env.example');
        $composer = json_decode((string) @file_get_contents($dir.$sep.'composer.json'), true) ?: [];
        $require = array_keys(($composer['require'] ?? []) + ($composer['require-dev'] ?? []));

        return [
            'id' => self::id($dir),
            'path' => $dir,
            'app_name' => $env['APP_NAME'] ?? $example['APP_NAME'] ?? null,
            'has_env' => is_file($dir.$sep.'.env'),
            'has_vendor' => is_dir($dir.$sep.'vendor'),
            'has_key' => ! empty($env['APP_KEY']),
            'db' => $env['DB_CONNECTION'] ?? null,
            'filament' => in_array('filament/filament', $require, true),
            'reverb' => in_array('laravel/reverb', $require, true),
            'admin_path' => self::adminPath($dir),
        ];
    }

    /** @return array<string, mixed> */
    public static function flutterInfo(string $dir): array
    {
        $sep = DIRECTORY_SEPARATOR;
        $pubspec = (string) @file_get_contents($dir.$sep.'pubspec.yaml');
        preg_match('/^name:\s*([\w_]+)/m', $pubspec, $m);
        $gradle = '';
        foreach (['build.gradle.kts', 'build.gradle'] as $g) {
            if (is_file($p = $dir.$sep.'android'.$sep.'app'.$sep.$g)) {
                $gradle = (string) file_get_contents($p);
                break;
            }
        }
        $manifest = (string) @file_get_contents($dir.$sep.'android'.$sep.'app'.$sep.'src'.$sep.'main'.$sep.'AndroidManifest.xml');
        preg_match('/android:label="([^"]+)"/', $manifest, $label);

        return [
            'id' => self::id($dir),
            'path' => $dir,
            'package' => $m[1] ?? basename($dir),
            'application_id' => self::applicationId($gradle),
            'label' => isset($label[1]) && ! str_starts_with($label[1], '@') ? $label[1] : null,
            'apk' => $dir.$sep.'build'.$sep.'app'.$sep.'outputs'.$sep.'flutter-apk'.$sep.'app-debug.apk',
            'apk_built' => is_file($dir.$sep.'build'.$sep.'app'.$sep.'outputs'.$sep.'flutter-apk'.$sep.'app-debug.apk'),
        ];
    }

    public static function applicationId(string $gradle): ?string
    {
        if (preg_match('/applicationId\s*=?\s*["\']([\w.]+)["\']/', $gradle, $m)) {
            return $m[1];
        }
        if (preg_match('/namespace\s*=?\s*["\']([\w.]+)["\']/', $gradle, $m)) {
            return $m[1];
        }

        return null;
    }

    /** Filament panel path (default "admin"); "" when the project has no Filament panel. */
    public static function adminPath(string $dir): string
    {
        $providers = glob($dir.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'Providers'.DIRECTORY_SEPARATOR.'Filament'.DIRECTORY_SEPARATOR.'*.php') ?: [];
        foreach ($providers as $p) {
            if (preg_match("/->path\(\s*['\"]([^'\"]*)['\"]\s*\)/", (string) file_get_contents($p), $m)) {
                return '/'.ltrim($m[1], '/');
            }
        }

        return '/';
    }

    /** @return array<string, string> */
    public static function readEnv(string $file): array
    {
        $out = [];
        foreach (@file($file, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            if (preg_match('/^\s*([A-Z0-9_]+)\s*=\s*(.*)$/', $line, $m)) {
                $out[$m[1]] = trim($m[2], " \t\"'");
            }
        }

        return $out;
    }

    /** "…/projects/01-kafala/backend" → group "…/projects/01-kafala". */
    public static function groupKey(string $path, array $names): string
    {
        $base = strtolower(basename($path));

        return in_array($base, $names, true) ? dirname($path) : $path;
    }

    public static function prettyName(string $path): string
    {
        $b = basename($path);
        $b = preg_replace('/^\d+[-_]/', '', $b) ?? $b;

        return ucwords(str_replace(['-', '_'], ' ', $b));
    }

    /**
     * Current git branch of a project, read straight from .git/HEAD (no git process: cheap on every refresh).
     * Looks in the folder and up to 3 parents; supports worktrees (.git is a "gitdir:" file). Detached → short hash.
     */
    public static function gitBranch(string $dir): ?string
    {
        $sep = DIRECTORY_SEPARATOR;
        for ($i = 0, $d = $dir; $i < 4 && $d !== '' && $d !== dirname($d); $i++, $d = dirname($d)) {
            $git = $d.$sep.'.git';
            if (is_file($git) && preg_match('/^gitdir:\s*(.+)$/m', (string) @file_get_contents($git), $m)) {
                $gd = trim($m[1]);
                // Absolute: "/…", "\…" or "C:\…" / "C:/…". In a single-quoted string '\\\\' is the regex \\ (one backslash).
                $git = preg_match('#^([A-Za-z]:)?[\\\\/]#', $gd) ? $gd : $d.$sep.$gd;
            } elseif (! is_dir($git)) {
                continue;
            }
            $head = trim((string) @file_get_contents($git.$sep.'HEAD'));
            if (preg_match('#^ref:\s*refs/heads/(.+)$#', $head, $m)) {
                return $m[1];
            }

            return $head !== '' ? substr($head, 0, 7) : null;
        }

        return null;
    }

    public const LOGO_TYPES = ['png' => 'image/png', 'svg' => 'image/svg+xml', 'webp' => 'image/webp', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'];

    /**
     * The project's own logo for its card, or null (the card then shows the first letter).
     * Looks first at the app icon (flutter_launcher_icons image_path in pubspec.yaml, then usual asset names),
     * then at the Laravel side's logo/favicon, then at the project folder. Only files inside the project are used.
     */
    public static function logoFile(array $p): ?string
    {
        $tries = [];
        foreach ($p['flutter'] as $f) {
            $pubspec = (string) @file_get_contents($f['path'].DIRECTORY_SEPARATOR.'pubspec.yaml');
            if (preg_match('/^\s+image_path(?:_android)?:\s*["\']?([^"\'\s#]+)/m', $pubspec, $m)) {
                $tries[] = [$f['path'], $m[1]];
            }
            foreach (['assets/brand/app-icon-1024.png', 'assets/icon/icon.png', 'assets/icon/app_icon.png', 'assets/icons/icon.png', 'assets/images/logo.png', 'assets/logo.png', 'android/app/src/main/res/mipmap-xxxhdpi/ic_launcher.png'] as $rel) {
                $tries[] = [$f['path'], $rel];
            }
        }
        foreach ($p['laravel'] as $l) {
            foreach (['public/brand/logo-mark.svg', 'public/favicon.svg', 'public/logo.svg', 'public/logo.png', 'public/images/logo.svg', 'public/images/logo.png', 'public/apple-touch-icon.png', 'public/favicon.png'] as $rel) {
                $tries[] = [$l['path'], $rel];
            }
            // Other names: app-icon-512.png, Logo-x.png, images/site/logo.svg … (public/ and two folders below it)
            $found = [];
            foreach (['', '*/', '*/*/'] as $depth) {
                foreach (glob($l['path'].'/public/'.$depth.'*.{svg,png,webp,SVG,PNG,WEBP}', GLOB_BRACE) ?: [] as $file) {
                    $rel = substr($file, strlen($l['path']) + 1);
                    $name = strtolower(basename($file));
                    if (preg_match('#(^|/)(vendor|build|css|js|fonts|storage|filament|livewire)/#i', str_replace('\\', '/', $rel))) {
                        continue;
                    }
                    $rank = match (true) {
                        str_starts_with($name, 'app-icon') => 0,
                        str_starts_with($name, 'logo') && ! str_contains($name, 'dark') && ! str_contains($name, 'white') => 1,
                        str_starts_with($name, 'logo') || str_starts_with($name, 'icon') => 2,
                        default => null,
                    };
                    if ($rank !== null) {
                        $found[] = [$rank, -(int) @filesize($file), $rel];
                    }
                }
            }
            sort($found); // best name first, then the biggest file (largest icon size)
            foreach ($found as [, , $rel]) {
                $tries[] = [$l['path'], $rel];
            }
        }
        foreach (['logo.svg', 'logo.png'] as $rel) {
            $tries[] = [$p['path'], $rel];
        }
        foreach ($tries as [$base, $rel]) {
            $file = realpath($base.DIRECTORY_SEPARATOR.str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $rel));
            $root = realpath($base);
            if ($file && $root && str_starts_with($file, $root.DIRECTORY_SEPARATOR) && is_file($file)
                && isset(self::LOGO_TYPES[strtolower(pathinfo($file, PATHINFO_EXTENSION))])
                && ($size = filesize($file)) > 0 && $size <= 2_000_000) {
                return $file;
            }
        }

        return null;
    }

    /** The folder that holds .git (repo root or worktree), searching the folder and up to 3 parents. */
    public static function gitRoot(string $dir): ?string
    {
        for ($i = 0, $d = $dir; $i < 4 && $d !== '' && $d !== dirname($d); $i++, $d = dirname($d)) {
            if (file_exists($d.DIRECTORY_SEPARATOR.'.git')) {
                return $d;
            }
        }

        return null;
    }

    public static function id(string $path): string
    {
        return substr(sha1(strtolower(str_replace('\\', '/', $path))), 0, 10);
    }
}
