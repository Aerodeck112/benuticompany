<?php
declare(strict_types=1);

/*
 * Benuti Company — punct unic de intrare.
 * Aplicația (cod, configurare, documente private) stă în afara directorului public.
 * Ordinea de căutare: app-path.php (opțional) → ../benuti-app → directorul părinte (dezvoltare).
 */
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
        Benuti\App::run();
        exit;
    }
}

http_response_code(503);
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex');
echo '<!doctype html><meta charset="utf-8"><title>Configurare incompletă</title>'
   . '<body style="font:16px/1.5 system-ui,sans-serif;max-width:40rem;margin:4rem auto;padding:0 1rem">'
   . '<h1>Aplicația nu a fost găsită</h1>'
   . '<p>Directorul <code>benuti-app</code> trebuie să se afle lângă directorul public (de exemplu lângă <code>public_html</code>). '
   . 'Dacă l-ați pus în altă parte, creați în directorul public fișierul <code>app-path.php</code> cu conținutul:</p>'
   . '<pre>&lt;?php return \'/home/UTILIZATOR/benuti-app\';</pre></body>';
