<?php

/*
 * Serves a Flutter app built for the browser (build/web) on the project's fixed app port, and passes every other
 * path (/api, /storage…) to the project's Laravel server on whatever web-pool port it has right now. One origin for
 * both, so the Laravel projects need no CORS setup. $root, $backend (id) and $state (state.json) come from the caller.
 */

$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$base = realpath($root);
$file = $base ? realpath($base.'/'.ltrim($path === '/' ? '/index.html' : $path, '/')) : false;
if ($file && str_starts_with($file, $base.DIRECTORY_SEPARATOR) && is_file($file)) {
    $types = ['html' => 'text/html; charset=utf-8', 'js' => 'text/javascript', 'mjs' => 'text/javascript', 'wasm' => 'application/wasm', 'json' => 'application/json',
        'css' => 'text/css', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif', 'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon', 'ttf' => 'font/ttf', 'otf' => 'font/otf', 'woff2' => 'font/woff2'];
    header('Content-Type: '.($types[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? 'application/octet-stream'));
    header('Content-Length: '.filesize($file));
    header('Cache-Control: no-cache');
    readfile($file);

    return true;
}

$port = (int) (json_decode((string) @file_get_contents($state), true)['running'][$backend]['port'] ?? 0);
$fail = function (int $code, string $message): bool {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['message' => $message], JSON_UNESCAPED_UNICODE);

    return true;
};
if (! $port) {
    return $fail(503, 'خادم المشروع متوقف: شغّله من DevHub.');
}

$self = 'http://'.$_SERVER['HTTP_HOST'];
$live = 'http://localhost:'.$port;
$send = [];
foreach (getallheaders() as $k => $v) {
    if (! in_array(strtolower($k), ['host', 'connection', 'content-length', 'content-type', 'accept-encoding', 'expect'], true)) {
        $send[] = $k.': '.str_replace($self, $live, $v);
    }
}
$body = file_get_contents('php://input');
$type = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
if ($body === '' && ($_POST || $_FILES)) {
    // PHP has already consumed a multipart body: rebuild it, keeping nested names such as photos[0]
    $body = [];
    $flat = function (array $a, string $p) use (&$flat, &$body) {
        foreach ($a as $k => $v) {
            $n = $p === '' ? (string) $k : $p.'['.$k.']';
            is_array($v) ? $flat($v, $n) : $body[$n] = (string) $v;
        }
    };
    $flat($_POST, '');
    $files = function ($tmp, $name, $mime, $err, string $n) use (&$files, &$body) {
        if (is_array($tmp)) {
            foreach ($tmp as $k => $t) {
                $files($t, $name[$k], $mime[$k], $err[$k], $n.'['.$k.']');
            }
        } elseif ($err === UPLOAD_ERR_OK) {
            $body[$n] = new CURLFile($tmp, $mime ?: null, $name);
        }
    };
    foreach ($_FILES as $n => $f) {
        $files($f['tmp_name'], $f['name'], $f['type'], $f['error'], (string) $n);
    }
} elseif ($type !== '') {
    $send[] = 'Content-Type: '.$type;
}
$send[] = 'Expect:';

$out = [];
$c = curl_init('http://127.0.0.1:'.$port.$_SERVER['REQUEST_URI']);
curl_setopt_array($c, [
    CURLOPT_CUSTOMREQUEST => $_SERVER['REQUEST_METHOD'],
    CURLOPT_NOBODY => $_SERVER['REQUEST_METHOD'] === 'HEAD',
    CURLOPT_HTTPHEADER => [...$send, 'Host: localhost:'.$port],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 120,
    CURLOPT_HEADERFUNCTION => function ($c, string $h) use (&$out) {
        $out[] = trim($h);

        return strlen($h);
    },
]);
if ($body !== '' && $body !== []) {
    curl_setopt($c, CURLOPT_POSTFIELDS, $body);
}
$res = curl_exec($c);
if ($res === false) {
    return $fail(502, 'تعذّر الاتصال بخادم المشروع على المنفذ '.$port.'.');
}
http_response_code((int) curl_getinfo($c, CURLINFO_RESPONSE_CODE));
foreach ($out as $h) {
    if (str_contains($h, ':') && ! preg_match('/^(transfer-encoding|connection|content-length|host|date)\s*:/i', $h)) {
        header(str_replace($live, $self, $h), false);
    }
}
// image/file links in the API answers point at the live port: send them through this origin too
if (str_contains((string) curl_getinfo($c, CURLINFO_CONTENT_TYPE), 'json')) {
    $res = str_replace([$live, str_replace('/', '\/', $live)], [$self, str_replace('/', '\/', $self)], $res);
}
echo $res;

return true;