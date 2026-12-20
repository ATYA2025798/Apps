<?php

namespace DevHub;

/**
 * «المواقع على السيرفر»: links to the live sites + their sign-in details.
 *
 * Stored in storage/sites.json (never in Git: storage/ is ignored). Passwords are encrypted with AES-256-GCM
 * using a random key kept in storage/secret.key, and the page never receives them in lists: only when the
 * user presses «إظهار» or «نسخ» for one site. Honest limit: someone who can read this laptop's DevHub folder
 * can read both files — keep the laptop account locked.
 */
final class Sites
{
    private const FIELDS = ['name', 'url', 'admin_url', 'username', 'notes', 'project', 'server'];

    private static function file(): string
    {
        return Config::storage('sites.json');
    }

    /** @return list<array<string, mixed>> raw records (with encrypted passwords) */
    private static function load(): array
    {
        $data = json_decode((string) @file_get_contents(self::file()), true);

        return is_array($data) ? array_values($data) : [];
    }

    private static function store(array $sites): void
    {
        file_put_contents(self::file(), json_encode(array_values($sites), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }

    /** Sites for the page: no password, only whether one is saved. */
    public static function all(): array
    {
        return array_map(function ($s) {
            $out = array_intersect_key($s, array_flip(array_merge(['id', 'created_at', 'updated_at'], self::FIELDS)));
            $out['has_password'] = ! empty($s['password']);

            return $out;
        }, self::load());
    }

    public static function save(array $in): array
    {
        $name = trim((string) ($in['name'] ?? ''));
        $url = self::cleanUrl((string) ($in['url'] ?? ''));
        if ($name === '' || ! $url) {
            throw new \RuntimeException('الاسم ورابط الموقع (يبدأ بـ http:// أو https://) مطلوبان.');
        }
        $admin = trim((string) ($in['admin_url'] ?? ''));
        if ($admin !== '' && ! ($admin = self::cleanUrl($admin))) {
            throw new \RuntimeException('رابط لوحة التحكم غير صالح.');
        }
        $sites = self::load();
        $id = (string) ($in['id'] ?? '');
        $idx = null;
        foreach ($sites as $i => $s) {
            if ($s['id'] === $id) {
                $idx = $i;
            }
        }
        $rec = $idx !== null ? $sites[$idx] : ['id' => bin2hex(random_bytes(6)), 'created_at' => date('c')];
        $rec['name'] = mb_substr($name, 0, 80);
        $rec['url'] = $url;
        $rec['admin_url'] = $admin ?: '';
        $rec['username'] = mb_substr(trim((string) ($in['username'] ?? '')), 0, 200);
        $rec['notes'] = mb_substr(trim((string) ($in['notes'] ?? '')), 0, 2000);
        $rec['project'] = preg_match('/^[a-f0-9]{10}$/', (string) ($in['project'] ?? '')) ? $in['project'] : '';
        $rec['server'] = mb_substr(trim((string) ($in['server'] ?? '')), 0, 120);
        $pw = (string) ($in['password'] ?? '');
        if ($pw !== '') {
            $rec['password'] = self::encrypt($pw); // empty field on edit = keep the saved one
        } elseif (! empty($in['clear_password'])) {
            unset($rec['password']);
        }
        $rec['updated_at'] = date('c');
        if ($idx !== null) {
            $sites[$idx] = $rec;
        } else {
            $sites[] = $rec;
        }
        self::store($sites);

        return ['id' => $rec['id']];
    }

    public static function delete(string $id): void
    {
        self::store(array_filter(self::load(), fn ($s) => $s['id'] !== $id));
    }

    public static function secret(string $id): string
    {
        foreach (self::load() as $s) {
            if ($s['id'] === $id) {
                if (empty($s['password'])) {
                    throw new \RuntimeException('لا توجد كلمة سر محفوظة لهذا الموقع.');
                }

                return self::decrypt($s['password']);
            }
        }
        throw new \RuntimeException('الموقع غير موجود.');
    }

    private static function cleanUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url !== '' && ! preg_match('#^https?://#i', $url)) {
            $url = 'https://'.$url;
        }

        return filter_var($url, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $url) ? $url : null;
    }

    // ------------------------------------------------------------------ encryption

    private static function key(): string
    {
        $f = Config::storage('secret.key');
        if (! is_file($f)) {
            file_put_contents($f, base64_encode(random_bytes(32)));
            @chmod($f, 0600);
        }
        $k = base64_decode(trim((string) file_get_contents($f)), true);
        if (! $k || strlen($k) !== 32) {
            throw new \RuntimeException('ملف المفتاح storage/secret.key تالف — لا يمكن قراءة كلمات السر.');
        }

        return $k;
    }

    public static function encrypt(string $plain): string
    {
        if (! function_exists('openssl_encrypt')) {
            throw new \RuntimeException('امتداد openssl غير مفعّل في PHP (فعّله في php.ini).');
        }
        $iv = random_bytes(12);
        $ct = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);

        return 'v1:'.base64_encode($iv.$tag.$ct);
    }

    public static function decrypt(string $blob): string
    {
        $raw = base64_decode(substr($blob, 3), true);
        if (! str_starts_with($blob, 'v1:') || ! $raw || strlen($raw) < 28) {
            throw new \RuntimeException('كلمة السر المحفوظة تالفة.');
        }
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        if ($plain === false) {
            throw new \RuntimeException('تعذّر فك كلمة السر (تغيّر ملف المفتاح؟).');
        }

        return $plain;
    }
}
