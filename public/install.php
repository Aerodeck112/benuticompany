<?php
declare(strict_types=1);

/* Benuti Company — instalator web. Se blochează singur după instalare. */
$candidates = [];
if (is_file(__DIR__ . '/app-path.php')) {
    $candidates[] = (string) require __DIR__ . '/app-path.php';
}
$candidates[] = dirname(__DIR__) . '/benuti-app';
$candidates[] = dirname(__DIR__);
foreach ($candidates as $root) {
    if ($root !== '' && is_file($root . '/app/bootstrap.php')) {
        define('BENUTI_ROOT', rtrim($root, '/\\'));
        define('BENUTI_PUBLIC', __DIR__);
        require BENUTI_ROOT . '/app/bootstrap.php';
        Benuti\Installer::run();
        exit;
    }
}
http_response_code(503);
header('Content-Type: text/html; charset=utf-8');
echo '<!doctype html><meta charset="utf-8"><title>Instalare</title><body style="font:16px/1.5 system-ui,sans-serif;max-width:40rem;margin:4rem auto;padding:0 1rem">'
   . '<h1>Directorul aplicației nu a fost găsit</h1><p>Încărcați directorul <code>benuti-app</code> lângă directorul public (de exemplu lângă <code>public_html</code>) '
   . 'sau creați aici fișierul <code>app-path.php</code> cu conținutul <code>&lt;?php return \'/home/UTILIZATOR/benuti-app\';</code></p></body>';
