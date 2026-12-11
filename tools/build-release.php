<?php
/*
 * Construiește arhivele de distribuție:
 *   dist/benuti-company-X.Y.Z-install.zip  – instalare nouă (se extrage în directorul home al contului cPanel)
 *   dist/benuti-company-X.Y.Z-update.zip   – pachet de actualizare semnat (se încarcă din Panou → Sistem)
 * Utilizare: php tools/build-release.php [--key=cale/cheie-privata.pem] [--min-from=1.0.0] [--notes="text"]
 * Cheia privată poate fi dată și prin variabila de mediu BENUTI_SIGNING_KEY.
 */
$root = dirname(__DIR__);
$opt = getopt('', ['key::', 'min-from::', 'notes::', 'out::']);
$keyFile = $opt['key'] ?? (getenv('BENUTI_SIGNING_KEY') ?: $root . '/release-keys/benuti-release-private.pem');
$version = require $root . '/app/version.php';
$dist = $opt['out'] ?? $root . '/dist';
if (!is_file($keyFile)) {
    fwrite(STDERR, "Lipsește cheia privată de semnare ($keyFile). Rulați: php tools/keygen.php\n");
    exit(1);
}
$private = openssl_pkey_get_private(file_get_contents($keyFile));
$public = openssl_pkey_get_details($private)['key'];
if (trim((string) @file_get_contents($root . '/app/update-public-key.pem')) !== trim($public)) {
    fwrite(STDERR, "app/update-public-key.pem nu corespunde cheii private. Pachetele semnate cu această cheie ar fi respinse de instalările existente.\n");
    exit(1);
}
if (!is_file($root . '/vendor/autoload.php')) {
    fwrite(STDERR, "Lipsește vendor/. Rulați: composer install --no-dev --optimize-autoloader\n");
    exit(1);
}
foreach (['public/assets/js/hero-scene.js', 'public/assets/img/hero-truck-desktop.avif', 'public/assets/css/site.css'] as $need) {
    if (!is_file("$root/$need")) {
        fwrite(STDERR, "Lipsește $need. Rulați: npm run build\n");
        exit(1);
    }
}

$skip = static fn (string $rel) => (bool) preg_match('#(^|/)(\.git|\.DS_Store|node_modules)(/|$)|\.map$#', $rel);
$collect = static function (string $dir) use ($skip): array {
    $out = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($dir) + 1));
        if ($f->isFile() && !$skip($rel)) {
            $out[$rel] = $f->getPathname();
        }
    }
    ksort($out);
    return $out;
};

$files = []; // cale în arhivă => fișier sursă (sau ['string' => conținut])
foreach ($collect("$root/app") as $rel => $src) {
    $files["benuti-app/app/$rel"] = $src;
}
foreach ($collect("$root/vendor") as $rel => $src) {
    if (!preg_match('#/(tests?|docs?|examples?)/#i', "/$rel")) {
        $files["benuti-app/vendor/$rel"] = $src;
    }
}
$publicList = [];
foreach ($collect("$root/public") as $rel => $src) {
    if (str_starts_with($rel, 'uploads/') || $rel === 'app-path.php') {
        continue;
    }
    $files["public_html/$rel"] = $src;
    $publicList[] = $rel;
}
$files['benuti-app/app/release-files.json'] = ['string' => json_encode($publicList, JSON_UNESCAPED_SLASHES)];
ksort($files);

$hashes = [];
foreach ($files as $path => $src) {
    $hashes[$path] = is_array($src) ? hash('sha256', $src['string']) : hash_file('sha256', $src);
}
$manifest = json_encode([
    'product' => 'benuti-company-site',
    'version' => $version,
    'min_from' => $opt['min-from'] ?? '1.0.0',
    'php_min' => '8.2.0',
    'extensions' => ['pdo_mysql', 'openssl', 'mbstring', 'zip', 'fileinfo'],
    'built_at' => date('c'),
    'notes' => (string) ($opt['notes'] ?? ''),
    'files' => $hashes,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
openssl_sign($manifest, $signature, $private, OPENSSL_ALGO_SHA256);
$sig = base64_encode($signature);

@mkdir($dist, 0755, true);
$write = static function (string $zipFile, array $extra) use ($files, $manifest, $sig): void {
    @unlink($zipFile);
    $zip = new ZipArchive();
    $zip->open($zipFile, ZipArchive::CREATE);
    $all = $files + $extra;
    if (!$extra) {
        // Manifestul semnat este necesar numai în pachetul de actualizare.
        $all = ['manifest.json' => ['string' => $manifest], 'manifest.sig' => ['string' => $sig]] + $all;
    }
    foreach ($all as $path => $src) {
        is_array($src) ? $zip->addFromString($path, $src['string']) : $zip->addFile($src, $path);
        $zip->setExternalAttributesName($path, ZipArchive::OPSYS_UNIX, 0100644 << 16);
    }
    $zip->close();
};
$deny = "# Acces interzis prin HTTP. Acest director nu trebuie să fie public.\nRequire all denied\n";
$installExtra = [
    'benuti-app/.htaccess' => ['string' => $deny],
    'benuti-app/storage/.htaccess' => ['string' => $deny],
    'public_html/uploads/.htaccess' => "$root/public/uploads/.htaccess",
    'CITESTE-INSTALARE.txt' => ['string' => is_file("$root/docs/INSTALARE.md") ? file_get_contents("$root/docs/INSTALARE.md") : ''],
];
foreach (['logs', 'backups', 'private', 'sessions', 'cache', 'updates'] as $d) {
    $installExtra["benuti-app/storage/$d/.htaccess"] = ['string' => $deny];
}
$write("$dist/benuti-company-$version-update.zip", []);
$write("$dist/benuti-company-$version-install.zip", $installExtra);
printf("Versiunea %s: %d fișiere\n  %s (%.2f MB)\n  %s (%.2f MB)\n", $version, count($files),
    "dist/benuti-company-$version-install.zip", filesize("$dist/benuti-company-$version-install.zip") / 1048576,
    "dist/benuti-company-$version-update.zip", filesize("$dist/benuti-company-$version-update.zip") / 1048576);
